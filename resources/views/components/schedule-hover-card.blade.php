@props(['session', 'withAdminNote' => false])

{{-- What a timetable cell shows on hover; resources/js/class-schedule.js copies it into x-schedule-tooltip. The admin note is left out for learners. --}}
<template data-schedule-hover-card>
    @if ($withAdminNote && filled($session->note))
        <div>
            <p class="type-label text-fg-strong">Ghi chú (chỉ admin thấy)</p>
            <p class="break-words whitespace-pre-line">{{ $session->note }}</p>
        </div>
    @endif
    @if (filled($session->student_note))
        <div>
            <p class="type-label text-fg-strong">{{ $withAdminNote ? 'Ghi chú cho học sinh' : 'Ghi chú' }}</p>
            <p class="break-words whitespace-pre-line">{{ $session->student_note }}</p>
        </div>
    @endif
    @if ($session->lessons->isNotEmpty())
        <div>
            <p class="type-label text-fg-strong">Bài học</p>
            <ul class="list-disc pl-4">
                @foreach ($session->lessons as $lesson)
                    <li class="break-words">{{ implode(' · ', array_filter([$lesson->unit?->course?->title, $lesson->unit?->title, $lesson->title])) }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</template>
