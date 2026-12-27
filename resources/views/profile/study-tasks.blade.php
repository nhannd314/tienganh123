{{-- What the learner still has to do for the lessons their class was given (see ProfileController::studyTasks). --}}
@php $homeworkTasks = $tasks->filter(fn (array $task): bool => $task['homeworkHtml'] !== ''); @endphp

<x-card class="flex flex-col gap-4">
    <h2 class="type-h2 text-fg-strong">Bài tập cần làm</h2>

    @if ($homeworkTasks->isEmpty())
        <p class="type-body text-fg-muted">Bạn không có bài tập nào cần làm.</p>
    @else
        <ul class="flex flex-col">
            @foreach ($homeworkTasks as $task)
                <li class="flex min-w-0 flex-col gap-1 border-b border-line-subtle py-4">
                    <a href="{{ $task['url'] }}" class="type-label-xl truncate text-primary-text hover:text-primary-text">{{ $task['lesson']->title }}</a>
                    <span class="type-body-sm text-fg-muted">{{ $task['lesson']->unit->course->title }} · {{ $task['lesson']->unit->title }}</span>
                    <span class="type-body-sm text-fg-muted">Giao ngày {{ $task['assignedOn']->format('d/m/Y') }}</span>
                    @if ($task['isPendingReview'])
                        <x-pill tone="warning" size="sm" icon="hourglass" class="self-start">Đã nộp, chờ thầy cô duyệt</x-pill>
                    @endif

                    <x-rich-text class="mt-2 [&_table]:w-full [&_table]:border-collapse [&_td]:border [&_td]:border-line-default [&_td]:p-2 [&_th]:border [&_th]:border-line-default [&_th]:p-2">{!! $task['homeworkHtml'] !!}</x-rich-text>
                    <x-button variant="secondary" icon-left="clipboard-list" :href="$task['url'].'#homework'" class="mt-3 self-start">Xem bài tập</x-button>
                </li>
            @endforeach
        </ul>
    @endif
</x-card>

<x-card class="flex flex-col gap-4">
    <h2 class="type-h2 text-fg-strong">Bài học cần ôn tập</h2>

    @if ($tasks->isEmpty())
        <p class="type-body text-fg-muted">{{ $user->classroom_id === null ? 'Bạn chưa được xếp lớp nên chưa có nhiệm vụ.' : 'Bạn đã hoàn thành hết các bài cần ôn. Giỏi lắm!' }}</p>
    @else
        <ul class="grid grid-cols-1 gap-x-8 md:grid-cols-2">
            @foreach ($tasks as $task)
                <li class="flex min-w-0 flex-col gap-1 border-b border-line-subtle py-4">
                    <a href="{{ $task['url'] }}" class="type-label-xl truncate text-primary-text hover:text-primary-text">{{ $task['lesson']->title }}</a>
                    <span class="type-body-sm text-fg-muted">{{ $task['lesson']->unit->course->title }} · {{ $task['lesson']->unit->title }}</span>
                    <span class="type-body-sm text-fg-muted">Giao ngày {{ $task['assignedOn']->format('d/m/Y') }}</span>
                    <div class="mt-1 flex items-center gap-3">
                        <x-progress-bar :value="$task['percent']" class="min-w-0 flex-1" :label="'Đã ôn '.$task['percent'].'%'" />
                        <span class="flex-none type-label-sm text-fg-muted">Đã ôn {{ $task['percent'] }}%</span>
                    </div>
                    <x-button variant="secondary" icon-left="book-open" :href="$task['reviewUrl']" class="mt-3 self-start">Ôn tập ngay</x-button>
                </li>
            @endforeach
        </ul>
    @endif
</x-card>
