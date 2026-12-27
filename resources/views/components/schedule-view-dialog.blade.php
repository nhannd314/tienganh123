{{-- The note and lessons of a timetable slot, read only; filled by resources/js/class-schedule.js from the slot clicked on the public timetable (schedule/week). --}}
<dialog data-schedule-view-dialog aria-labelledby="schedule-view-title" class="m-auto w-full max-w-md rounded-lg bg-surface-card p-0 shadow-card backdrop:bg-ink-900/50">
    <div class="flex flex-col gap-4 p-6">
        <div class="flex flex-col gap-1">
            <h2 id="schedule-view-title" class="type-h3 text-fg-strong" data-schedule-view="classroomName"></h2>
            <p class="type-body-sm text-fg-muted" data-schedule-view="title"></p>
        </div>

        <div data-schedule-view-section="lessons" class="flex flex-col gap-1">
            <h3 class="type-label text-fg-strong">Bài học</h3>
            <ul data-schedule-view-lessons class="flex flex-col gap-1"></ul>
        </div>

        <div data-schedule-view-section="studentNote" class="flex flex-col gap-1">
            <h3 class="type-label text-fg-strong">Ghi chú</h3>
            <p class="type-body break-words whitespace-pre-line text-fg-body" data-schedule-view="studentNote"></p>
        </div>

        <div class="flex justify-end">
            <x-button type="button" variant="outline" data-schedule-view-close>Đóng</x-button>
        </div>
    </div>
</dialog>
