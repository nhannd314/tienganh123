<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Events\PaymentPaid;
use App\Events\PaymentSettled;
use App\Services\MembershipPlan;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Money a user paid through a payment provider, for a course (`payable`) or for the membership, which has no model: its
 * payments have no `payable` and carry the meta `type` "membership" and the `months` bought.
 */
#[Fillable(['user_id', 'payable_type', 'payable_id', 'amount', 'currency', 'provider', 'provider_reference', 'status', 'paid_at', 'meta'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function payable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public const TYPE_MEMBERSHIP = 'membership';

    /**
     * Record that the payment went through and give the user what it bought: the course months, or the membership months.
     *
     * The months it paid for (meta `months`, one by default) start now, or when the current subscription to the same
     * course (or the membership) ends, so renewing early loses nothing. Returns the new course subscription, or null
     * when the payment was already paid, bought the membership or bought nothing subscribable.
     *
     * Once committed, PaymentPaid tells the payment page; a broadcast that fails (Reverb down) is only reported, as the
     * payment itself went through.
     */
    public function markAsPaid(array $meta = []): ?Subscription
    {
        return DB::transaction(function () use ($meta): ?Subscription {
            $payment = static::query()->lockForUpdate()->findOrFail($this->id);

            if ($payment->status === PaymentStatus::Paid) {
                return null;
            }

            $payment->forceFill([
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'meta' => [...($payment->meta ?? []), ...$meta],
            ])->save();

            DB::afterCommit(fn () => rescue(fn () => PaymentSettled::dispatch($payment)));
            DB::afterCommit(fn () => rescue(fn () => PaymentPaid::dispatch($payment)));

            if ($payment->isForMembership()) {
                $payment->user->extendMembership($payment->monthsBought());
                $payment->update(['meta' => [...$payment->meta, 'membership_expires_on' => $payment->user->membership_expires_on?->toDateString()]]);
                $this->refresh();

                return null;
            }

            $subscribable = $payment->payable;

            if (! $subscribable instanceof Course) {
                $this->refresh();

                return null;
            }

            $months = $payment->monthsBought();

            $currentEnd = $payment->user->subscriptions()
                ->active()
                ->where('subscribable_type', $subscribable->getMorphClass())
                ->where('subscribable_id', $subscribable->getKey())
                ->whereNotNull('ends_at')
                ->max('ends_at');
            $startsAt = $currentEnd ? max(now(), Carbon::parse($currentEnd)) : now();

            $subscription = $payment->user->subscriptions()->create([
                'subscribable_type' => $subscribable->getMorphClass(),
                'subscribable_id' => $subscribable->getKey(),
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addMonths($months),
                'price_paid' => $payment->amount,
            ]);

            $payment->update(['meta' => [...$payment->meta, 'subscription_id' => $subscription->id]]);
            $this->refresh();

            return $subscription;
        });
    }

    /**
     * Whether the payment buys the membership rather than a course.
     */
    public function isForMembership(): bool
    {
        return ($this->meta['type'] ?? null) === self::TYPE_MEMBERSHIP;
    }

    /**
     * How many months of the course or the membership the payment buys (meta `months`, one by default).
     */
    public function monthsBought(): int
    {
        return max(1, (int) ($this->meta['months'] ?? 1));
    }

    /**
     * The user's pending bank transfer for the payable at its current price, opened the first time and reused after.
     * `months` is how many months of a course it buys.
     */
    public static function pendingBankTransfer(User $user, Model $payable, int $amount, int $months = 1): static
    {
        return static::firstOrCreate(
            [
                'user_id' => $user->id,
                'payable_type' => $payable->getMorphClass(),
                'payable_id' => $payable->getKey(),
                'provider' => 'bank_transfer',
                'status' => PaymentStatus::Pending,
                'amount' => $amount,
            ],
            ['provider_reference' => static::newTransferReference(), 'meta' => ['months' => $months]],
        );
    }

    /**
     * The user's pending bank transfer for the months of membership at their current price, opened the first time and
     * reused after.
     */
    public static function pendingMembershipBankTransfer(User $user, int $months): static
    {
        $amount = MembershipPlan::priceForMonths($months);

        $payment = static::query()
            ->where('user_id', $user->id)
            ->whereNull('payable_type')
            ->where('provider', 'bank_transfer')
            ->where('status', PaymentStatus::Pending)
            ->where('amount', $amount)
            ->where('meta->type', self::TYPE_MEMBERSHIP)
            ->where('meta->months', $months)
            ->first();

        return $payment ?? static::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'provider' => 'bank_transfer',
            'provider_reference' => static::newTransferReference(),
            'status' => PaymentStatus::Pending,
            'meta' => ['type' => self::TYPE_MEMBERSHIP, 'months' => $months],
        ]);
    }

    /**
     * A transfer code nobody has used: the prefix and eight letters and digits, e.g. FE7K3QX9AB.
     */
    public static function newTransferReference(): string
    {
        do {
            $reference = config('payment.transfer_prefix').Str::upper(Str::random(8));
        } while (static::where('provider', 'bank_transfer')->where('provider_reference', $reference)->exists());

        return $reference;
    }

    /**
     * The VietQR image that fills in the account, amount and transfer content, or null while the bank is not configured.
     *
     * @param  array<string, string|null>  $bank
     */
    public function qrUrl(array $bank): ?string
    {
        if (blank($bank['bin']) || blank($bank['account_number'])) {
            return null;
        }

        return "https://img.vietqr.io/image/{$bank['bin']}-{$bank['account_number']}-compact2.png?".http_build_query(array_filter([
            'amount' => $this->amount,
            'addInfo' => $this->provider_reference,
            'accountName' => $bank['account_name'],
        ]));
    }

    /**
     * Where to take the learner once the payment went through: the course it bought, else the course list.
     */
    public function successUrl(): string
    {
        $payable = $this->payable;

        return $payable instanceof Course && ! $payable->trashed() ? route('courses.show', $payable) : route('courses.index');
    }

    /**
     * Scope a query to only include payments that went through.
     */
    #[Scope]
    protected function paid(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Paid);
    }
}
