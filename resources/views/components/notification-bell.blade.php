{{--
    The bell of the site header with the number of unread notifications, opening the latest 20, the read ones greyed out. They are all about the
    timetable: opening one marks it read, taking one off the number, and shows its details in x-notification-dialog (see NotificationController). `id` names the
    dropdown, which the header has twice (desktop and mobile); `panelClass` places it.
--}}
@props([
    'id',
    'notifications',
    'unreadCount' => 0,
    'panelClass' => 'absolute top-full right-0 mt-2 w-80',
])

<div {{ $attributes->class(['relative']) }} data-notification-bell="{{ $unreadCount }}">
    <x-badge :count="$unreadCount" inset>
        <x-icon-button
            icon="bell"
            :label="'Thông báo'.($unreadCount ? ' ('.$unreadCount.' mới)' : '')"
            variant="ghost"
            shape="circle"
            aria-expanded="false"
            :aria-controls="$id"
            :data-toggle="$id"
        />
    </x-badge>

    <div id="{{ $id }}" hidden data-toggle-outside class="{{ $panelClass }} z-30 flex max-h-96 flex-col gap-1 overflow-y-auto rounded-lg border border-line-subtle bg-surface-card p-2 shadow-raised">
        <b class="px-3 py-2 type-label-lg text-fg-strong">Thông báo</b>

        @forelse ($notifications as $notification)
            <a href="{{ route('notifications.show', $notification->id) }}" @if ($notification->unread()) data-unread @endif @class(['flex flex-col rounded-md px-3 py-2 no-underline transition-interactive hover:bg-surface-hover hover:no-underline', 'data-unread:bg-primary-bg'])>
                <span @class(['type-label', 'text-fg-strong' => $notification->unread(), 'text-fg-muted' => $notification->read()])>{{ $notification->data['title'] }}</span>
                <span @class(['type-body-sm', 'text-fg-body' => $notification->unread(), 'text-fg-muted' => $notification->read()])>{{ $notification->data['body'] }}</span>
                <span class="type-caption text-fg-muted">{{ $notification->created_at->format('d/m H:i') }}</span>
            </a>
        @empty
            <p class="px-3 py-2 type-body-sm text-fg-muted">Chưa có thông báo nào.</p>
        @endforelse
    </div>
</div>
