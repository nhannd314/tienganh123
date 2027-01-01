@php
    $money = fn (int $amount): string => number_format($amount, 0, ',', '.').'đ';
    $inputClasses = 'type-body rounded-sm border border-line-strong bg-surface-card px-3 py-2 text-fg-body';
    $headClasses = 'border border-line-strong bg-ink-50 px-3 py-2 text-left type-label text-fg-strong';
    $cellClasses = 'border border-line-strong bg-white';
    // The cell just saved ("user|month"): its status shows above the table of its class, and the page scrolls to it.
    $savedCell = session('saved_cell');
    $savedClassroom = $savedCell ? $classrooms->first(fn ($classroom) => $classroom->users->contains('id', (int) $savedCell)) : null;
@endphp

<x-layouts.app title="Học phí" noindex main-class="flex flex-col gap-6 pt-6 pb-10">
    <x-slot:header>
        <x-site-header />
    </x-slot:header>

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <h1 class="type-h1 text-fg-strong">Học phí</h1>

        @if (session('status') && ! $savedClassroom)
            <x-alert tone="success">{{ session('status') }}</x-alert>
        @endif

        @if (session('error'))
            <x-alert tone="danger">{{ session('error') }}</x-alert>
        @endif

        @if ($errors->any())
            <x-alert tone="danger">{{ $errors->first() }}</x-alert>
        @endif

        @if ($pendingTransactions->isNotEmpty())
            <section class="flex flex-col gap-4 rounded-lg bg-surface-card p-6 shadow-card">
                <h2 class="type-h3 text-fg-strong">Giao dịch chờ duyệt ({{ $pendingTransactions->count() }})</h2>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] table-fixed border-collapse">
                        <thead>
                            <tr>
                                <th class="{{ $headClasses }}">Học sinh</th>
                                <th class="{{ $headClasses }}">Số tiền</th>
                                <th class="{{ $headClasses }}">Thời gian</th>
                                <th class="{{ $headClasses }} w-2/5">Nội dung chuyển khoản</th>
                                <th class="{{ $headClasses }}">Trạng thái</th>
                                <th class="{{ $headClasses }}"><span class="sr-only">Thao tác</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingTransactions as $transaction)
                                <tr>
                                    <td class="{{ $cellClasses }} px-3 py-2 type-body break-words text-fg-body">{{ $transaction->user?->name }}</td>
                                    <td class="{{ $cellClasses }} px-3 py-2 type-label font-bold! tabular-nums text-primary">{{ $money($transaction->amount) }}</td>
                                    <td class="{{ $cellClasses }} px-3 py-2 type-body-sm text-fg-muted">{{ $transaction->transaction_date->timezone(config('app.timezone'))->format('H:i d/m/Y') }}</td>
                                    <td class="{{ $cellClasses }} px-3 py-2 type-body-sm break-words text-fg-muted">{{ $transaction->content }}</td>
                                    <td class="{{ $cellClasses }} px-3 py-2 type-label text-warning-text">Chờ duyệt</td>
                                    <td class="{{ $cellClasses }} px-3 py-2">
                                        <x-button
                                            type="button"
                                            size="sm"
                                            data-approve-open
                                            data-action="{{ route('admin.tuition.approve', $transaction) }}"
                                            data-title="{{ $money($transaction->amount) }} · {{ $transaction->transaction_date->timezone(config('app.timezone'))->format('d/m/Y') }}"
                                            data-user="{{ $transaction->user_id }}"
                                            data-month="{{ \App\Models\TuitionPayment::defaultMonthFor($transaction->transaction_date->timezone(config('app.timezone')))->format('Y-m') }}"
                                        >Duyệt</x-button>
                                        <form method="POST" action="{{ route('admin.tuition.dismiss', $transaction) }}" class="mt-2">
                                            @csrf
                                            <x-button type="submit" variant="outline" size="sm">Bỏ qua</x-button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @forelse ($classrooms as $classroom)
            <section class="flex flex-col gap-4 rounded-lg bg-surface-card p-6 shadow-card">
                <h2 class="type-h3">
                    <span class="inline-block max-w-full truncate rounded-sm border px-2 py-0.5" style="{{ $classroom->badgeStyle() }}">{{ $classroom->name }}</span>
                </h2>

                @if ($classroom->users->isEmpty())
                    <p class="type-body text-fg-muted">Lớp chưa có học sinh.</p>
                @else
                    @if ($savedClassroom?->is($classroom))
                        <x-alert tone="success">{{ session('status') }}</x-alert>
                    @endif

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[48rem] table-fixed border-collapse">
                            <thead>
                                <tr>
                                    <th class="{{ $headClasses }}">Học sinh</th>
                                    @foreach ($months as $label => $month)
                                        <th class="{{ $headClasses }}">{{ $label }} ({{ $month->format('m/Y') }})</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($classroom->users as $student)
                                    <tr>
                                        <td class="{{ $cellClasses }} px-3 py-2 type-body break-words text-fg-body">{{ $student->name }}</td>
                                        @foreach ($months as $label => $month)
                                            @php $payment = $payments->get($student->id.'|'.$month->format('Y-m')); @endphp
                                            <td class="{{ $cellClasses }} h-14 p-0">
                                                <button
                                                    type="button"
                                                    data-tuition-cell
                                                    @if ($savedCell === $student->id.'|'.$month->format('Y-m')) data-tuition-saved @endif
                                                    data-user="{{ $student->id }}"
                                                    data-month="{{ $month->format('Y-m') }}"
                                                    data-title="{{ $student->name }} · Tháng {{ $month->format('m/Y') }}"
                                                    data-amount="{{ $payment?->amount }}"
                                                    data-note="{{ $payment?->note }}"
                                                    data-paid-on="{{ $payment?->paidDate()->format('Y-m-d') ?? now()->format('Y-m-d') }}"
                                                    class="flex h-full min-h-14 w-full cursor-pointer flex-col justify-center px-3 py-1 text-left transition-interactive hover:bg-ink-50"
                                                >
                                                    @if ($payment?->amount > 0)
                                                        <span class="type-label font-bold! text-primary tabular-nums">✓ {{ $money($payment->amount) }}</span>
                                                        <span class="type-body-sm text-fg-muted">Ngày đóng: {{ $payment->paidDate()->format('d/m/Y') }}</span>
                                                    @else
                                                        <span class="type-body-sm text-danger-text">Chưa đóng</span>
                                                    @endif
                                                    @if (filled($payment?->note))
                                                        <span class="type-body-sm break-words text-fg-muted">{{ $payment->note }}</span>
                                                    @endif
                                                </button>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th class="{{ $headClasses }}">Tổng</th>
                                    @foreach ($months as $month)
                                        @php
                                            $paid = $classroom->users->map(fn ($student) => $payments->get($student->id.'|'.$month->format('Y-m')))->filter(fn ($payment) => $payment?->amount > 0);
                                        @endphp
                                        <th class="{{ $headClasses }} tabular-nums">{{ $money($paid->sum('amount')) }} · {{ $paid->count() }}/{{ $classroom->users->count() }} bạn</th>
                                    @endforeach
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </section>
        @empty
            <x-alert tone="info">Chưa có lớp học nào.</x-alert>
        @endforelse
    </div>

    <dialog data-tuition-dialog aria-labelledby="tuition-title" class="m-auto w-full max-w-md rounded-lg bg-surface-card p-0 shadow-card backdrop:bg-ink-900/50">
        <form method="POST" action="{{ route('admin.tuition.update') }}" class="flex flex-col gap-4 p-6">
            @csrf
            @method('PUT')

            <input type="hidden" name="user_id" data-tuition-user>
            <input type="hidden" name="month" data-tuition-month>

            <h2 id="tuition-title" class="type-h3 text-fg-strong" data-tuition-title></h2>

            <label class="grid gap-2">
                <span class="type-label text-fg-body">Số tiền (đồng), nhập 0 nếu chưa đóng</span>
                <input type="number" name="amount" min="0" step="1000" inputmode="numeric" required data-tuition-amount class="{{ $inputClasses }}">
            </label>

            <label class="grid gap-2">
                <span class="type-label text-fg-body">Ngày đóng</span>
                <input type="date" name="paid_on" data-tuition-paid-on class="{{ $inputClasses }}">
            </label>

            <label class="grid gap-2">
                <span class="type-label text-fg-body">Ghi chú</span>
                <input type="text" name="note" maxlength="500" data-tuition-note class="{{ $inputClasses }}">
            </label>

            <div class="flex flex-wrap justify-end gap-3">
                <x-button type="button" variant="outline" data-tuition-cancel>Hủy</x-button>
                <x-button type="submit">Lưu</x-button>
            </div>
        </form>
    </dialog>

    <dialog data-approve-dialog aria-labelledby="approve-title" class="m-auto w-full max-w-md rounded-lg bg-surface-card p-0 shadow-card backdrop:bg-ink-900/50">
        <form method="POST" data-approve-form class="flex flex-col gap-4 p-6">
            @csrf

            <h2 id="approve-title" class="type-h3 text-fg-strong">Duyệt giao dịch <span data-approve-title></span></h2>

            <label class="grid gap-2">
                <span class="type-label text-fg-body">Học sinh</span>
                <select name="user_id" required data-approve-user class="{{ $inputClasses }}">
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="grid gap-2">
                <span class="type-label text-fg-body">Học phí của tháng</span>
                <select name="month" required data-approve-month class="{{ $inputClasses }}">
                    @foreach ($months as $label => $month)
                        <option value="{{ $month->format('Y-m') }}">{{ $label }} ({{ $month->format('m/Y') }})</option>
                    @endforeach
                </select>
            </label>

            <div class="flex flex-wrap justify-end gap-3">
                <x-button type="button" variant="outline" data-approve-cancel>Hủy</x-button>
                <x-button type="submit">Duyệt</x-button>
            </div>
        </form>
    </dialog>

    @vite('resources/js/tuition.js')
</x-layouts.app>
