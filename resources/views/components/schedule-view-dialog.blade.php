{{-- The note, homework and lesson of a timetable slot, read only; filled by resources/js/class-schedule.js from the slot clicked on the public timetable (schedule/week). --}}
<dialog data-schedule-view-dialog aria-labelledby="schedule-view-title" class="m-auto w-full max-w-md rounded-lg bg-surface-card p-0 shadow-card backdrop:bg-ink-900/50">
    <div class="flex flex-col gap-4 p-6">
        <div class="flex flex-col gap-1">
            <h2 id="schedule-view-title" class="type-h3 text-fg-strong" data-schedule-view="classroomName"></h2>
            <p class="type-body-sm text-fg-muted" data-schedule-view="title"></p>
        </div>

        @foreach (['note' => 'Ghi chú', 'homework' => 'Bài tập về nhà'] as $field => $label)
            <div data-schedule-view-section="{{ $field }}" class="flex flex-col gap-1">
                <h3 class="type-label text-fg-strong">{{ $label }}</h3>
                <p class="type-body break-words whitespace-pre-line text-fg-body" data-schedule-view="{{ $field }}"></p>
            </div>
        @endforeach

        <div data-schedule-view-section="lessonTitle" class="flex flex-col gap-1">
            <h3 class="type-label text-fg-strong">Bài học</h3>
            <a data-schedule-view-lesson class="type-body break-words"></a>
        </div>

        <div class="flex justify-end">
            <x-button type="button" variant="outline" data-schedule-view-close>Đóng</x-button>
        </div>
    </div>
</dialog>
