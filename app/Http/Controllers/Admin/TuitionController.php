<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BankTransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveTuitionTransactionRequest;
use App\Http\Requests\Admin\UpdateTuitionPaymentRequest;
use App\Models\BankTransaction;
use App\Models\Classroom;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * The tuition page (/hoc-phi, admins only): the learners of each class with what they paid this month and the two before it. Clicking
 * a month of a learner opens a dialog to enter the amount and a note by hand (see resources/js/tuition.js).
 */
class TuitionController extends Controller
{
    public function index(): View
    {
        $months = TuitionPayment::shownMonths();
        $classrooms = Classroom::query()->with(['users' => fn ($query) => $query->orderBy('name')])->orderBy('name')->get();

        $pendingTransactions = BankTransaction::query()
            ->with('user')
            ->where('status', BankTransactionStatus::TuitionPending)
            ->orderByDesc('transaction_date')
            ->get();

        return view('admin.tuition.index', [
            'months' => $months,
            'pendingTransactions' => $pendingTransactions,
            // Who a transfer can be approved for: the learners listed, and the user it was matched to.
            'students' => User::query()
                ->whereIn('id', $classrooms->flatMap->users->pluck('id')->merge($pendingTransactions->pluck('user_id')->filter()))
                ->orderBy('name')
                ->get(['id', 'name']),
            'classrooms' => $classrooms,
            // Only the learners listed, so the totals add up to the rows.
            'payments' => TuitionPayment::query()
                ->whereIn('user_id', $classrooms->flatMap->users->pluck('id'))
                ->whereDate('month', '>=', reset($months)->toDateString())
                ->whereDate('month', '<=', end($months)->toDateString())
                ->get()
                ->keyBy(fn (TuitionPayment $payment): string => $payment->user_id.'|'.$payment->month->format('Y-m')),
        ]);
    }

    /**
     * Save what a learner paid for a month. An amount of 0 means not paid: without a note there is then nothing to keep.
     */
    public function update(UpdateTuitionPaymentRequest $request): RedirectResponse
    {
        $userId = (int) $request->validated('user_id');
        $month = $request->validated('month').'-01';
        $amount = (int) $request->validated('amount');
        $note = filled($request->validated('note')) ? trim($request->validated('note')) : null;
        $payment = TuitionPayment::query()->where('user_id', $userId)->whereDate('month', $month);

        if ($amount === 0 && $note === null) {
            $payment->delete();
        } else {
            $record = $payment->first() ?? new TuitionPayment(['user_id' => $userId, 'month' => $month]);

            // Left empty, the day paid is the day the record was created (today for a new one).
            $paidOn = $request->validated('paid_on') ?? ($record->created_at ?? now())->toDateString();

            $record->fill(['amount' => $amount, 'paid_on' => $paidOn, 'note' => $note])->save();
        }

        return redirect()->route('admin.tuition.index')
            ->with('status', 'Đã lưu học phí.')
            ->with('saved_cell', $userId.'|'.$request->validated('month'));
    }

    /**
     * Approve a pending tuition transfer: its amount is added to what the learner paid for the month (a month may be paid in
     * parts), dated the day of the transfer.
     */
    public function approve(ApproveTuitionTransactionRequest $request, BankTransaction $bankTransaction): RedirectResponse
    {
        $month = $request->validated('month').'-01';

        $approved = DB::transaction(function () use ($request, $bankTransaction, $month): bool {
            $transaction = BankTransaction::query()->lockForUpdate()->find($bankTransaction->id);

            if ($transaction?->status !== BankTransactionStatus::TuitionPending) {
                return false;
            }

            $userId = (int) $request->validated('user_id');
            $record = TuitionPayment::query()->where('user_id', $userId)->whereDate('month', $month)->first()
                ?? new TuitionPayment(['user_id' => $userId, 'month' => $month, 'amount' => 0]);

            $record->fill([
                'amount' => $record->amount + $transaction->amount,
                'paid_on' => $transaction->transaction_date->timezone(config('app.timezone'))->toDateString(),
            ])->save();

            $transaction->update(['status' => BankTransactionStatus::TuitionApproved, 'user_id' => $userId]);

            return true;
        });

        if (! $approved) {
            return redirect()->route('admin.tuition.index')->with('error', 'Giao dịch này đã được xử lý.');
        }

        return redirect()->route('admin.tuition.index')
            ->with('status', 'Đã duyệt giao dịch.')
            ->with('saved_cell', $request->validated('user_id').'|'.$request->validated('month'));
    }

    /**
     * Dismiss a pending tuition transfer that was matched to the wrong learner: it is marked ignored and leaves the list.
     */
    public function dismiss(BankTransaction $bankTransaction): RedirectResponse
    {
        $dismissed = BankTransaction::query()
            ->whereKey($bankTransaction->id)
            ->where('status', BankTransactionStatus::TuitionPending)
            ->update(['status' => BankTransactionStatus::Ignored]) === 1;

        return redirect()->route('admin.tuition.index')->with($dismissed ? 'status' : 'error', $dismissed ? 'Đã bỏ qua giao dịch.' : 'Giao dịch này đã được xử lý.');
    }
}
