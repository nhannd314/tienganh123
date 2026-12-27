{{-- The popup of a notification of the header bell, filled with notifications/detail by resources/js/app.js. --}}
<dialog data-notification-dialog aria-labelledby="notification-dialog-title" class="m-auto max-h-[85vh] w-full max-w-160 overflow-y-auto rounded-lg bg-surface-card p-0 text-left shadow-card backdrop:bg-ink-900/50">
    <div class="flex flex-col gap-4 p-6">
        <div data-notification-content class="flex flex-col gap-4"></div>

        <div class="flex justify-end">
            <x-button type="button" variant="outline" data-notification-close>Đóng</x-button>
        </div>
    </div>
</dialog>
