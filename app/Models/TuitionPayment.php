<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\TuitionPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The tuition a learner paid for a month, entered by hand on the tuition page (TuitionController). A learner has not paid a
 * month without a record for it, or with an amount of 0 (kept only for its note). Not the online payments of courses (Payment).
 */
#[Fillable(['user_id', 'month', 'amount', 'paid_on', 'note'])]
class TuitionPayment extends Model
{
    /** @use HasFactory<TuitionPaymentFactory> */
    use HasFactory;

    /**
     * The months the tuition page shows and lets an admin edit, oldest first: this one and the two before it.
     *
     * @return array<string, CarbonImmutable> label => first day of the month
     */
    public static function shownMonths(): array
    {
        $thisMonth = CarbonImmutable::now()->startOfMonth();

        return [
            '2 tháng trước' => $thisMonth->subMonths(2),
            'Tháng trước' => $thisMonth->subMonth(),
            'Tháng này' => $thisMonth,
        ];
    }

    /**
     * The month a transfer made on a day most likely pays for: the month before it, kept within the shown months.
     */
    public static function defaultMonthFor(CarbonInterface $paidOn): CarbonImmutable
    {
        $months = self::shownMonths();
        $month = CarbonImmutable::parse($paidOn)->startOfMonth()->subMonth();

        return max(reset($months), min(end($months), $month));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => 'date',
            'amount' => 'integer',
            'paid_on' => 'date',
        ];
    }

    /**
     * The day the tuition was paid: the one entered, else the day the record was created.
     */
    public function paidDate(): CarbonInterface
    {
        return $this->paid_on ?? $this->created_at;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
