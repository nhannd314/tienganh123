<?php

namespace App\Http\Controllers;

use App\Enums\BankTransactionStatus;
use App\Enums\PaymentStatus;
use App\Mail\BankTransactionNotice;
use App\Models\BankTransaction;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Receives the bank transactions SePay reports (https://developer.sepay.vn/vi/sepay-webhooks) and activates the course
 * a transfer paid for.
 *
 * SePay retries until it gets a 200 with {"success": true}, so everything it can send answers that way, and a
 * transaction is handled once: its `id` is stored with a unique index. Everything runs in one database transaction, so
 * a failure half way leaves no trace and the retry starts clean.
 */
class SepayWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'id' => ['required', 'integer'],
            'gateway' => ['required', 'string'],
            'transactionDate' => ['required', 'date'],
            'accountNumber' => ['required', 'string'],
            'code' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'transferType' => ['required', 'in:in,out'],
            'transferAmount' => ['required', 'integer', 'min:0'],
            'accumulated' => ['nullable', 'integer'],
            'referenceCode' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
        ])->validate();

        DB::transaction(fn () => $this->handle($data, $request->all()));

        return response()->json(['success' => true]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $payload
     */
    private function handle(array $data, array $payload): void
    {
        $transaction = BankTransaction::query()->createOrFirst(
            ['sepay_id' => $data['id']],
            [
                'gateway' => $data['gateway'],
                'account_number' => $data['accountNumber'],
                'transaction_date' => Carbon::parse($data['transactionDate'], 'Asia/Ho_Chi_Minh')->setTimezone(config('app.timezone')),
                'transfer_type' => $data['transferType'],
                'amount' => $data['transferAmount'],
                'accumulated' => $data['accumulated'] ?? 0,
                'code' => $data['code'] ?? null,
                'content' => $data['content'] ?? '',
                'reference_code' => $data['referenceCode'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => BankTransactionStatus::Unmatched,
                'payload' => $payload,
            ],
        );

        if (! $transaction->wasRecentlyCreated) {
            return;
        }

        if ($data['transferType'] === 'in' && $this->isTuitionAccount($data['accountNumber'])) {
            $this->handleTuition($transaction, $data, true);

            return;
        }

        if ($data['transferType'] !== 'in' || ! $this->isOurAccount($data['accountNumber'])) {
            $transaction->update(['status' => BankTransactionStatus::Ignored]);

            return;
        }

        $reference = $this->transferCode($data);
        $payment = $reference === null ? null : Payment::query()
            ->where('provider', 'bank_transfer')
            ->where('provider_reference', $reference)
            ->where('status', PaymentStatus::Pending)
            ->first();

        if ($payment === null) {
            // Tuition may also be paid into this account: a transfer without a course code that points to a learner.
            $this->handleTuition($transaction, $data, $reference === null);

            return;
        }

        if ($data['transferAmount'] < $payment->amount) {
            $transaction->update(['status' => BankTransactionStatus::Underpaid, 'payment_id' => $payment->id]);
            $this->notify($transaction);

            return;
        }

        $payment->markAsPaid(['bank_transaction_id' => $transaction->id, 'sepay_id' => $data['id']]);

        $transaction->update([
            'status' => BankTransactionStatus::Matched,
            'payment_id' => $payment->id,
        ]);
        $this->notify($transaction);
    }

    /**
     * A transfer that may be tuition: when it points to exactly one user it waits for approval on the tuition page;
     * otherwise it stays unmatched and the owner is mailed. Without `$mayBeTuition` (a code that matched no pending
     * payment, in the account shared with courses) it is not looked up at all.
     *
     * @param  array<string, mixed>  $data
     */
    private function handleTuition(BankTransaction $transaction, array $data, bool $mayBeTuition): void
    {
        $user = $mayBeTuition ? $this->tuitionPayer($data) : null;

        if ($user === null) {
            $this->notify($transaction);

            return;
        }

        $transaction->update(['status' => BankTransactionStatus::TuitionPending, 'user_id' => $user->id]);
    }

    /**
     * The learner a tuition transfer is for, looked up in the content by, in order: phone number (the parent's or the
     * learner's), the learner's name, the parent's name, the parent's bank account number, the parent's bank account name.
     * The first clue that finds exactly one user decides; one that finds several (siblings sharing a parent) only narrows
     * the candidates for the next clue. Without a single user left, none is picked.
     *
     * @param  array<string, mixed>  $data
     */
    private function tuitionPayer(array $data): ?User
    {
        $text = ($data['content'] ?? '').' '.($data['description'] ?? '');
        $words = ' '.$this->normalize($text).' ';
        $digits = preg_replace('/\D/', '', $text);

        $mentionsName = fn (?string $name): bool => str_contains($name = $this->normalize((string) $name), ' ')
            && str_contains($words, ' '.$name.' ');
        $mentionsDigits = fn (?string $number, int $minimum): bool => strlen($number = preg_replace('/\D/', '', (string) $number)) >= $minimum
            && str_contains($digits, $number);
        // 0912345678 and +84912345678 are the same phone: only its last 9 digits are compared.
        $mentionsPhone = fn (?string $phone): bool => $mentionsDigits(substr(preg_replace('/\D/', '', (string) $phone), -9), 9);

        $clues = [
            fn (User $user): bool => $mentionsPhone($user->parent_phone) || $mentionsPhone($user->phone),
            fn (User $user): bool => $mentionsName($user->name),
            fn (User $user): bool => $mentionsName($user->parent_name),
            fn (User $user): bool => $mentionsDigits($user->parent_bank_account_number, 6),
            fn (User $user): bool => $mentionsName($user->parent_bank_account_name),
        ];

        $candidates = User::query()->get();

        foreach ($clues as $clue) {
            $found = $candidates->filter($clue);

            if ($found->count() === 1) {
                return $found->first();
            }

            if ($found->isNotEmpty()) {
                $candidates = $found;
            }
        }

        return null;
    }

    /**
     * Uppercase ASCII words separated by single spaces, so "Nguyễn Văn A" and "NGUYEN VAN A" compare equal.
     */
    private function normalize(string $text): string
    {
        return trim(preg_replace('/[^A-Z0-9]+/', ' ', Str::upper(Str::ascii($text))));
    }

    private function isTuitionAccount(string $accountNumber): bool
    {
        $tuition = config('payment.tuition_bank.account_number');

        return filled($tuition) && $tuition === $accountNumber && $tuition !== config('payment.bank.account_number');
    }

    /**
     * Mail the owner what became of the transfer once the database transaction is committed. A mail that cannot be sent
     * is only reported: SePay must still get its 200, or it would retry a transaction that is already stored.
     */
    private function notify(BankTransaction $transaction): void
    {
        $to = config('payment.notify_email');

        if (blank($to)) {
            return;
        }

        DB::afterCommit(fn () => rescue(fn () => Mail::to($to)->send(new BankTransactionNotice($transaction->fresh()))));
    }

    /**
     * Whether the money went into the account the learners are told to pay. Accepts any account while none is configured.
     */
    private function isOurAccount(string $accountNumber): bool
    {
        $ours = config('payment.bank.account_number');

        return blank($ours) || $ours === $accountNumber;
    }

    /**
     * The transfer code of the payment: SePay's own `code` when it found one, else looked up in the transfer content,
     * whatever its case. Banks may put other words around it.
     *
     * @param  array<string, mixed>  $data
     */
    private function transferCode(array $data): ?string
    {
        $pattern = '/'.preg_quote(config('payment.transfer_prefix'), '/').'[A-Z0-9]{8}/i';

        foreach ([$data['code'] ?? null, $data['content'] ?? null] as $text) {
            if (filled($text) && preg_match($pattern, $text, $match)) {
                return strtoupper($match[0]);
            }
        }

        return null;
    }
}
