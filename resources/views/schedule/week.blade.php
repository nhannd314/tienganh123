@php
    $dayNames = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];
    $periods = collect($shifts)->groupBy(fn (\App\Enums\ClassShift $shift): string => $shift->getPeriodLabel());
@endphp

<x-layouts.app title="Lịch học và bài tập" main-class="flex flex-col gap-6 pt-6 pb-10">
    <x-slot:header>
        <x-site-header />
    </x-slot:header>

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <h1 class="type-h1 text-fg-strong">Lịch học và bài tập của {{ auth()->user()->name }}</h1>

        @unless ($hasClassroom)
            <x-alert tone="info">Bạn chưa được xếp lớp nên chưa có lịch học.</x-alert>
        @endunless

        @foreach ($weeks as $weekLabel => $days)
        <section class="flex flex-col gap-4 rounded-lg bg-surface-card p-6 shadow-card">
            <h2 class="type-h3 text-fg-strong">{{ $weekLabel }} · {{ $days[0]->format('d/m') }} - {{ $days[6]->format('d/m/Y') }}</h2>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[48rem] table-fixed border-collapse">
                    <colgroup>
                        <col class="w-20">
                        <col class="w-32">
                        <col span="7">
                    </colgroup>
                    <thead>
                        <tr>
                            <th colspan="2" class="border border-line-strong bg-ink-50 p-2"></th>
                            @foreach ($days as $dayIndex => $day)
                                <th @class([
                                    'border border-line-strong p-2 type-label',
                                    'bg-ink-50 text-fg-strong' => ! $day->isToday(),
                                    'bg-primary-bg text-primary-text' => $day->isToday(),
                                ])>
                                    {{ $dayNames[$dayIndex] }}
                                    <div class="type-body-sm font-normal">{{ $day->format('d/m') }}</div>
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
                                    @foreach ($days as $day)
                                        @php $session = $scheduledSessions->get($day->toDateString().'|'.$shift->value); @endphp
                                        <td class="h-11 border border-line-strong bg-white p-0 text-center align-middle" @if ($session && (filled($session->student_note) || $session->lessons->isNotEmpty())) data-schedule-hover @endif>
                                            @if ($session)
                                                @php
                                                    // The note is for the admin only.
                                                    $hasDetails = filled($session->student_note) || $session->lessons->isNotEmpty();
                                                    $lessons = $session->lessons->map(fn (\App\Models\Lesson $lesson): array => [
                                                        'title' => implode(' · ', array_filter([$lesson->unit?->course?->title, $lesson->unit?->title, $lesson->title])),
                                                        'url' => $lesson->is_published && $lesson->unit?->course?->is_published ? route('lessons.show', [$lesson->unit->course, $lesson->unit, $lesson]) : null,
                                                    ]);
                                                    $slotTitle = $shift->getLabel().' · '.$day->format('d/m/Y');
                                                @endphp
                                                @if ($hasDetails)
                                                    <x-schedule-hover-card :session="$session" />
                                                    {{-- Opens x-schedule-view-dialog (see resources/js/class-schedule.js); a lesson links to its page only once it is published. --}}
                                                    <button
                                                        type="button"
                                                        data-schedule-view-button
                                                        data-title="{{ $slotTitle }}"
                                                        data-classroom-name="{{ $session->classroom->name }}"
                                                        data-student-note="{{ $session->student_note }}"
                                                        data-lessons="{{ $lessons->isEmpty() ? '' : $lessons->toJson(JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"
                                                        aria-label="Xem bài học và ghi chú: {{ $session->classroom->name }}, {{ $slotTitle }}"
                                                        class="relative flex h-full min-h-11 w-full cursor-pointer items-center justify-center px-1 py-0.5 transition-interactive hover:bg-ink-50"
                                                    >
                                                        <span class="max-w-full min-w-[70px] truncate rounded-sm border px-2 py-0.5 type-body font-medium" style="{{ $session->classroom->badgeStyle() }}">{{ $session->classroom->name }}</span>
                                                        <span class="absolute top-1 right-1 size-2 rounded-full bg-primary" aria-hidden="true"></span>
                                                    </button>
                                                @else
                                                    <span class="inline-block max-w-full min-w-[70px] truncate rounded-sm border px-2 py-0.5 align-middle type-body font-medium" style="{{ $session->classroom->badgeStyle() }}">{{ $session->classroom->name }}</span>
                                                @endif
                                            @endif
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
    </div>

    <x-schedule-view-dialog />
    <x-schedule-tooltip />

    @vite('resources/js/class-schedule.js')

    <x-slot:footer>
        <x-site-footer />
    </x-slot:footer>
</x-layouts.app>
