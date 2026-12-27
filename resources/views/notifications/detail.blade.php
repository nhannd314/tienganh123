{{-- The body of x-notification-dialog: what one notification is about, with the slot as it is now. --}}
<div class="flex flex-col gap-1">
    <h2 id="notification-dialog-title" class="type-h3 text-fg-strong">{{ $notification->data['title'] }}</h2>
    <p class="type-body-sm text-fg-muted">{{ $notification->data['body'] }}</p>
</div>

@if ($session)
    @if (filled($session->student_note))
        <div class="flex flex-col gap-1">
            <h3 class="type-label text-fg-strong">Ghi chú</h3>
            <p class="type-body break-words whitespace-pre-line text-fg-body">{{ $session->student_note }}</p>
        </div>
    @endif

    @foreach ($session->lessons as $lesson)
        @php($canOpen = $lesson->is_published && $lesson->unit?->course?->is_published)
        <section class="flex flex-col gap-3 rounded-md border border-line-default p-4">
            <div class="flex flex-col">
                <span class="type-caption text-fg-muted">{{ implode(' · ', array_filter([$lesson->unit?->course?->title, $lesson->unit?->title])) }}</span>
                @if ($canOpen)
                    <a href="{{ route('lessons.show', [$lesson->unit->course, $lesson->unit, $lesson]) }}" class="type-label-lg break-words">{{ $lesson->title }}</a>
                @else
                    <span class="type-label-lg break-words text-fg-strong">{{ $lesson->title }}</span>
                @endif
            </div>

            {{-- The homework is part of the lesson, so only who may learn the lesson reads it. --}}
            @if ($canOpen && filled($lesson->homework_html))
                @can('learn', $lesson)
                    <div class="flex flex-col gap-2">
                        <h3 class="type-label text-fg-strong">Bài tập về nhà</h3>
                        <x-rich-text class="[&_table]:w-full [&_table]:border-collapse [&_td]:border [&_td]:border-line-default [&_td]:p-2 [&_th]:border [&_th]:border-line-default [&_th]:p-2">{!! $lesson->homework_html !!}</x-rich-text>
                    </div>
                @else
                    <p class="type-body-sm text-fg-muted">Bạn cần đăng ký khóa học để xem bài tập của bài này.</p>
                @endcan
            @endif
        </section>
    @endforeach
@endif

<a href="{{ route('admin.schedule.index') }}" class="type-label">Xem lịch học</a>
