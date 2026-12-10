{{--
    Sidebar shared by the lesson page and its review: the learning progress of the user and the top learners.

    `progress` is the review progress of the signed-in user (see Lesson::reviewProgress), or null for a guest, who gets a
    note that results are only saved after signing in. The slot goes under the progress (the review button on the lesson
    page), inside its card; the `afterProgress` slot goes below that card (the game card of the review). The data-* hooks are updated by resources/js/review.js. `score` is the best score of the user in the lesson
    and `rank` their place among the learners who scored, e.g. "3/12" (see Lesson::standingOf).

    `shameLearners` is the shame board of the lesson, open to everyone (see Lesson::shameBoard): shown only when it has someone.

    `enrollCourse` is the course to offer on top when the visitor has not enrolled in it yet (see Course::needsEnrollmentBy).
--}}
@props([
    'enrollCourse' => null,
    'progress' => null,
    'topLearners' => [],
    'shameLearners' => [],
    'learnersUrl' => null,
    'rank' => '—',
    'score' => 0,
])

@php
    $stats = [
        ['key' => 'done', 'icon' => 'list-checks', 'label' => 'Số câu đã làm', 'tone' => 'primary', 'class' => 'text-primary'],
        ['key' => 'correct', 'icon' => 'circle-check', 'label' => 'Số câu trả lời đúng', 'tone' => 'success', 'class' => 'text-success'],
        ['key' => 'wrong', 'icon' => 'circle-x', 'label' => 'Số câu trả lời sai', 'tone' => 'danger', 'class' => 'text-danger'],
    ];
@endphp

<aside {{ $attributes->class(['flex min-w-0 max-w-full flex-[1_1_360px] flex-col gap-6']) }}>
    @if ($enrollCourse)
        <div class="flex flex-col gap-5 rounded-lg bg-surface-card p-6 shadow-card">
            <x-course-enroll :course="$enrollCourse" :with-price="false" />
            <x-course-benefits :course="$enrollCourse" :with-price="false" />
        </div>
    @endif

    <div class="flex flex-col gap-5 rounded-lg bg-surface-card p-6 shadow-card">
        <h2 class="type-h2 text-fg-strong">Tiến độ học tập</h2>

        @if ($progress === null)
            <p class="type-body text-fg-body"><a href="{{ route('login') }}" class="font-semibold">Đăng nhập</a> để lưu kết quả học tập.</p>
        @else
            <div class="flex flex-wrap items-center justify-around gap-5">
                <x-progress-ring :value="$progress['percent']" :size="140" :caption="false" data-ring />

                <div class="flex flex-col items-center gap-4 text-center">
                    <span class="flex flex-col items-center">
                        <span class="type-caption text-fg-muted">Điểm</span>
                        <span data-score class="type-h1 text-accent-text">{{ $score }}</span>
                    </span>
                    <span class="flex flex-col items-center">
                        <span class="type-caption text-fg-muted">Thứ hạng</span>
                        <span data-rank class="type-h2 text-primary-text">{{ $rank }}</span>
                    </span>
                </div>
            </div>

            <div class="flex flex-col gap-4">
                @foreach ($stats as $stat)
                    <div class="grid grid-cols-[40px_minmax(0,1fr)] items-center gap-3">
                        <span class="flex justify-center">
                            <x-icon :name="$stat['icon']" size="lg" :class="$stat['class']" />
                        </span>
                        <div class="grid gap-2">
                            <div class="flex justify-between gap-3 type-body text-fg-strong">
                                <span>{{ $stat['label'] }}</span>
                                <span class="tabular-nums"><span data-stat-text="{{ $stat['key'] }}">{{ $progress[$stat['key']] }}</span>/<span data-stat-total>{{ $progress['total'] }}</span></span>
                            </div>
                            <x-progress-bar :value="$progress[$stat['key']]" :max="$progress['total']" :tone="$stat['tone']" size="md" :label="$stat['label']" data-stat-bar="{{ $stat['key'] }}" />
                        </div>
                    </div>
                @endforeach

                <div class="grid grid-cols-[40px_minmax(0,1fr)] items-center gap-3">
                    <span class="flex justify-center">
                        <x-icon name="mic" size="lg" class="text-accent-text" />
                    </span>
                    <div class="grid gap-2">
                        <div class="flex justify-between gap-3 type-body text-fg-strong">
                            <span>Điểm phát âm</span>
                            <span class="tabular-nums"><span data-pronunciation-text>{{ str_replace('.', ',', (string) $progress['pronunciation']) }}</span>/10</span>
                        </div>
                        <x-progress-bar :value="$progress['pronunciation']" :max="10" tone="accent" size="md" label="Điểm phát âm" data-pronunciation-bar />
                    </div>
                </div>

                <div class="grid grid-cols-[40px_minmax(0,1fr)] items-center gap-3">
                    <span class="flex justify-center"><x-icon name="timer" size="lg" class="text-secondary" /></span>
                    <div class="flex justify-between gap-3 type-body text-fg-strong">
                        <span>Thời gian làm bài</span>
                        <span data-total-time class="tabular-nums">{{ sprintf('%02d:%02d', intdiv($progress['seconds'], 60), $progress['seconds'] % 60) }}</span>
                    </div>
                </div>
            </div>
        @endif

        {{ $slot }}
    </div>

    {{ $afterProgress ?? '' }}

    <x-top-learners title="Top 10 bài học này" :learners="$topLearners" :detail-url="$learnersUrl" />

    @if ($shameLearners !== [])
        <x-top-learners title="BXH xấu hổ" subtitle="Những bạn sau đây chưa ôn bài" shame :learners="$shameLearners" />
    @endif
</aside>
