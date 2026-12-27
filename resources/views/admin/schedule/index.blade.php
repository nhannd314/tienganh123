@php
    $dayNames = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];
    $periods = collect($shifts)->groupBy(fn (\App\Enums\ClassShift $shift): string => $shift->getPeriodLabel());
@endphp

<x-layouts.app title="Lịch học và bài tập" noindex main-class="flex flex-col gap-6 pt-6 pb-10">
    <x-slot:header>
        <x-site-header />
    </x-slot:header>

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="type-h1 text-fg-strong">Lịch học và bài tập · Tháng {{ $month->format('m/Y') }}</h1>

            <div class="flex items-center gap-2">
                <x-button :href="route('admin.schedule.index', ['month' => $previousMonth])" variant="outline" size="sm">‹ Tháng trước</x-button>
                <x-button :href="route('admin.schedule.index', ['month' => $nextMonth])" variant="outline" size="sm">Tháng sau ›</x-button>
            </div>
        </div>

        @if (session('status'))
            <x-alert tone="success">{{ session('status') }}</x-alert>
        @endif

        @error('date')
            <x-alert tone="danger">{{ $message }}</x-alert>
        @enderror

        <div class="flex flex-col gap-8 rounded-lg bg-surface-card p-6 shadow-card">
        @foreach ($weeks as $weekIndex => $week)
            @php($isCurrentWeek = collect($week)->contains('isToday', true))
            <section
                class="flex scroll-mt-4 flex-col gap-3"
                @if (! session('status') && $isCurrentWeek) data-schedule-current-week @endif
            >
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] table-fixed border-collapse">
                        <colgroup>
                            <col class="w-20">
                            <col class="w-32">
                            <col span="7">
                        </colgroup>
                        <thead>
                            <tr>
                                <th colspan="2" @class([
                                    'border border-line-strong p-2 type-label',
                                    'bg-ink-50 text-fg-strong' => ! $isCurrentWeek,
                                    'bg-primary-bg text-primary-text' => $isCurrentWeek,
                                ])>Tuần {{ $weekIndex + 1 }}</th>
                                @foreach ($week as $dayIndex => $day)
                                    <th @class([
                                        'border border-line-strong p-2 type-label',
                                        'bg-ink-50 text-fg-strong' => ! $day['isToday'],
                                        'bg-primary-bg text-primary-text' => $day['isToday'],
                                    ])>
                                        {{ $dayNames[$dayIndex] }}
                                        <div class="type-body-sm font-normal">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d/m') }}</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        @foreach ($periods as $periodLabel => $periodShifts)
                            <tbody class="border-t-[3px] border-ink-500">
                                @foreach ($periodShifts as $shift)
                                    <tr>
                                        @if ($loop->first)
                                            <th rowspan="{{ $periodShifts->count() }}" class="border border-line-strong bg-ink-50 px-3 py-2 type-label text-fg-strong">{{ $periodLabel }}</th>
                                        @endif
                                        <th class="border border-line-strong bg-ink-50 px-2 py-2 type-body-sm font-medium whitespace-nowrap text-fg-body">
                                        {{ $shift->getLabel() }}
                                        <div class="text-[0.7rem] font-normal text-fg-muted">{{ $shift->getTimeRange() }}</div>
                                    </th>
                                        @foreach ($week as $day)
                                            @php($session = $scheduledSessions->get($day['date'].'|'.$shift->value))
                                            @php($hasDetails = $session && (filled($session->note) || filled($session->student_note) || $session->lessons->isNotEmpty()))
                                            <td class="h-11 border border-line-strong p-0 align-middle" @if ($hasDetails) data-schedule-hover @endif>
                                                @if ($hasDetails)
                                                    <x-schedule-hover-card :session="$session" with-admin-note />
                                                @endif
                                                <button
                                                    type="button"
                                                    @disabled(! $day['inMonth'])
                                                    data-schedule-slot
                                                    data-date="{{ $day['date'] }}"
                                                    data-shift="{{ $shift->value }}"
                                                    data-title="{{ $shift->getLabel() }} · {{ \Illuminate\Support\Carbon::parse($day['date'])->format('d/m/Y') }}"
                                                    data-classroom="{{ $session?->classroom_id }}"
                                                    data-note="{{ $session?->note }}"
                                                    data-student-note="{{ $session?->student_note }}"
                                                    data-lessons="{{ $session?->lessons->pluck('id')->implode(',') }}"
                                                    @class([
                                                        'relative flex h-full min-h-11 w-full flex-col justify-center gap-1 px-1 py-0.5 text-center transition-interactive',
                                                        'cursor-pointer bg-white hover:bg-ink-50' => $day['inMonth'],
                                                        'cursor-not-allowed bg-ink-100' => ! $day['inMonth'],
                                                    ])
                                                    @if (! $day['inMonth']) style="background-image: repeating-linear-gradient(135deg, transparent 0 6px, rgb(90 95 125 / 0.14) 6px 12px);" @endif
                                                    aria-label="Chọn lớp học cho {{ $shift->getLabel() }} ngày {{ \Illuminate\Support\Carbon::parse($day['date'])->format('d/m/Y') }}"
                                                >
                                                    @if ($session)
                                                        <span class="max-w-full min-w-[70px] self-center truncate rounded-sm border px-2 py-0.5 type-body font-medium" style="{{ $session->classroom->badgeStyle() }}">{{ $session->classroom->name }}</span>
                                                        @if ($hasDetails)
                                                            <span class="absolute top-1 right-1 size-2 rounded-full bg-primary" aria-hidden="true"></span>
                                                        @endif
                                                    @endif
                                                </button>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                    </table>
                </div>
            </section>
        @endforeach

            <section class="flex flex-col gap-3">
                <h2 class="type-h3 text-fg-strong">Thống kê tháng {{ $month->format('m/Y') }}</h2>

                <table class="w-full max-w-lg border-collapse">
                    <thead>
                        <tr>
                            <th class="border border-line-strong bg-ink-50 px-3 py-2 text-left type-label text-fg-strong">Lớp học</th>
                            <th class="w-28 border border-line-strong bg-ink-50 px-3 py-2 text-right type-label text-fg-strong">Số ca</th>
                            <th class="w-36 border border-line-strong bg-ink-50 px-3 py-2 text-right type-label text-fg-strong">Số tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($classrooms as $classroom)
                            <tr>
                                <td class="border border-line-strong bg-white px-3 py-2">
                                    <span class="inline-block max-w-full truncate rounded-sm border px-2 py-0.5 type-body-sm font-medium" style="{{ $classroom->badgeStyle() }}">{{ $classroom->name }}</span>
                                </td>
                                <td class="border border-line-strong bg-white px-3 py-2 text-right type-body text-fg-body">{{ $shiftCounts[$classroom->id] ?? 0 }}</td>
                                <td class="border border-line-strong bg-white px-3 py-2 text-right type-body text-fg-body whitespace-nowrap">{{ number_format(($shiftCounts[$classroom->id] ?? 0) * $feePerShift, 0, ',', '.') }}đ</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="border border-line-strong bg-white px-3 py-2 type-body text-fg-muted">Chưa có lớp học nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th class="border border-line-strong bg-ink-50 px-3 py-2 text-left type-label text-fg-strong">Tổng</th>
                            <th class="border border-line-strong bg-ink-50 px-3 py-2 text-right type-label text-fg-strong">{{ array_sum($shiftCounts) }}</th>
                            <th class="border border-line-strong bg-ink-50 px-3 py-2 text-right type-label text-fg-strong whitespace-nowrap">{{ number_format(array_sum($shiftCounts) * $feePerShift, 0, ',', '.') }}đ</th>
                        </tr>
                    </tfoot>
                </table>
            </section>
        </div>
    </div>

    <x-schedule-tooltip />

    <dialog data-schedule-dialog data-courses='@json($homeworkCourses)' class="m-auto w-full max-w-md rounded-lg bg-surface-card p-0 shadow-card backdrop:bg-ink-900/50">
        <form method="POST" action="{{ route('admin.schedule.update') }}" class="flex flex-col gap-4 p-6">
            @csrf
            @method('PUT')

            <input type="hidden" name="date" data-schedule-date>
            <input type="hidden" name="shift" data-schedule-shift>
            <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">

            <h2 class="type-h3 text-fg-strong" data-schedule-dialog-title></h2>

            <label class="grid gap-2">
                <span class="type-label text-fg-body">Lớp học</span>
                <select name="classroom_id" data-schedule-classroom class="type-body rounded-sm border border-line-strong bg-surface-card px-3 py-2 text-fg-body">
                    <option value="">— Không có lớp —</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="grid gap-2">
                <span class="type-label text-fg-body">Ghi chú (chỉ admin thấy)</span>
                <input
                    type="text"
                    name="note"
                    maxlength="500"
                    data-schedule-note
                    class="type-body rounded-sm border border-line-strong bg-surface-card px-3 py-2 text-fg-body disabled:bg-surface-disabled disabled:opacity-50"
                >
            </label>

            <label class="grid gap-2">
                <span class="type-label text-fg-body">Ghi chú cho học sinh</span>
                <textarea name="student_note" rows="3" maxlength="2000" data-schedule-student-note class="type-body min-w-0 rounded-sm border border-line-strong bg-surface-card px-3 py-2 text-fg-body disabled:bg-surface-disabled disabled:opacity-50"></textarea>
            </label>

            <fieldset class="grid gap-2">
                <legend class="mb-2 type-label text-fg-body">Bài học cần làm</legend>
                <select data-schedule-course aria-label="Khóa học" class="type-body min-w-0 rounded-sm border border-line-strong bg-surface-card px-3 py-2 text-fg-body disabled:bg-surface-disabled disabled:opacity-50">
                    <option value="">— Chọn khóa học —</option>
                </select>
                <select data-schedule-unit aria-label="Unit" class="type-body min-w-0 rounded-sm border border-line-strong bg-surface-card px-3 py-2 text-fg-body disabled:bg-surface-disabled disabled:opacity-50">
                    <option value="">— Chọn unit —</option>
                </select>
                <div data-schedule-lessons role="group" aria-label="Bài học" class="flex max-h-48 flex-col gap-2 overflow-y-auto rounded-sm border border-line-strong bg-surface-card px-3 py-2 has-disabled:bg-surface-disabled has-disabled:opacity-50" hidden></div>
                <template data-schedule-lesson-option>
                    <label class="flex items-start gap-2 type-body text-fg-body">
                        <input type="checkbox" class="mt-1 shrink-0">
                        <span class="min-w-0 break-words"></span>
                    </label>
                </template>
                {{-- Every lesson picked, whatever course and unit is shown above; these are what the form posts. --}}
                <div data-schedule-selected class="flex flex-col gap-2" hidden>
                    <span class="type-label text-fg-body">Đã chọn</span>
                    <ul data-schedule-selected-list class="flex max-h-40 flex-col gap-1 overflow-y-auto"></ul>
                </div>
                <template data-schedule-selected-item>
                    <li class="flex items-start gap-2 type-body-sm text-fg-body">
                        <input type="hidden" name="lesson_ids[]">
                        <span class="min-w-0 flex-1 break-words"></span>
                        <button type="button" class="shrink-0 cursor-pointer px-1 text-fg-muted hover:text-danger disabled:cursor-not-allowed disabled:opacity-50">✕</button>
                    </li>
                </template>
            </fieldset>

            <div class="flex justify-end gap-3">
                <x-button type="button" variant="outline" data-schedule-cancel>Hủy</x-button>
                <x-button type="submit">Lưu</x-button>
            </div>
        </form>
    </dialog>

    @vite('resources/js/class-schedule.js')
</x-layouts.app>
