@php
    $statStyles = [
        'primary' => 'text-primary',
        'success' => 'text-success',
        'danger' => 'text-danger',
        'secondary' => 'text-secondary',
    ];
@endphp

<x-layouts.app :title="$lesson->title" main-class="flex flex-col gap-10 pt-6 pb-10">
    <x-slot:header>
        <x-site-header active="courses" />
    </x-slot:header>

    <x-breadcrumbs :items="[
        ['label' => 'Trang chủ', 'href' => route('home')],
        ['label' => 'Khóa học', 'href' => route('courses.index')],
        ['label' => $course->title, 'href' => route('courses.show', $course)],
        ['label' => $lesson->title],
    ]" class="-mb-4" />

    {{-- Lesson header --}}
    <section class="flex flex-col items-start gap-4">
        <div class="flex flex-col gap-2">
            <p class="type-label-lg text-fg-muted">{{ $unit->title }}</p>
            <h1 class="type-page-title tracking-tight text-balance text-fg-strong">{{ $lesson->title }}</h1>
        </div>
        @if (filled(trim(strip_tags($descriptionHtml))))
            <div class="max-w-200 type-body-lg text-pretty text-fg-body [&_a]:underline [&_ol]:list-decimal [&_ol]:pl-5 [&_p+p]:mt-2 [&_strong]:text-fg-strong [&_ul]:list-disc [&_ul]:pl-5">{!! $descriptionHtml !!}</div>
        @endif
        @if (auth()->user()?->isAdmin())
            <x-button variant="outline" size="sm" icon-left="pencil" :href="route('filament.admin.resources.lessons.edit', $lesson)">Sửa bài học</x-button>
        @endif
    </section>

    {{-- Pictures of the lesson with audio pinned on them: a book as wide as the content, right under the description --}}
    @if ($lessonImages->isNotEmpty())
        <x-lesson-images
            :images="$lessonImages"
            :title="$lesson->title"
            :previous-url="$previousLesson ? route('lessons.show', [$course, $previousLesson->unit, $previousLesson]) : null"
            :next-url="$nextLesson ? route('lessons.show', [$course, $nextLesson->unit, $nextLesson]) : null"
        />
    @endif

    <div data-sidebar-layout class="group/layout flex flex-wrap items-start gap-10">
        <div data-lesson-main class="flex min-w-0 flex-[999_1_560px] flex-col gap-10">
            {{-- Passage --}}
            @if (filled($passageHtml) || $lesson->passage_audio_url)
                <section class="flex flex-col gap-5 rounded-lg bg-surface-card p-7 shadow-card sm:p-10">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="type-h2 text-fg-strong">Listen</h2>

                        <div class="flex items-center gap-2">
                            @if ($lesson->passage_audio_url)
                                <x-icon-button icon="play" label="Phát audio" size="sm" aria-pressed="false" data-passage-play />
                            @endif
                            @if (filled($passageHtml))
                                <x-icon-button icon="eye-off" label="Ẩn từ" size="sm" aria-pressed="false" data-passage-labels-toggle />
                                <x-icon-button icon="file-text" label="Xuất PDF" size="sm" :href="route('lessons.passage.export', [$course, $unit, $lesson, 'pdf'])" />
                                <x-icon-button icon="file-down" label="Xuất Word" size="sm" :href="route('lessons.passage.export', [$course, $unit, $lesson, 'word'])" />
                            @endif
                        </div>
                    </div>

                    @if ($lesson->passage_audio_url)
                        <div data-passage-player hidden class="fixed inset-x-0 bottom-0 z-40 border-t border-line-default bg-surface-card py-3 shadow-raised">
                            <div data-passage-player-inner class="flex items-center gap-3">
                                <span class="hidden min-w-0 shrink truncate type-label text-fg-strong sm:block">{{ $lesson->title }}</span>
                                <audio data-passage-audio controls preload="none" src="{{ $lesson->passage_audio_url }}" class="h-10 min-w-0 flex-1"></audio>
                                <x-icon-button icon="x" size="sm" variant="ghost" label="Đóng trình phát" data-passage-player-close />
                            </div>
                        </div>
                    @endif

                    <div data-passage class="group/passage flex flex-col gap-4 type-body-lg text-pretty text-fg-body [&_a]:underline [&_li+li]:mt-2 [&_li>ol]:mt-2 [&_li>ul]:mt-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_strong]:text-fg-strong [&_ul]:list-disc [&_ul]:pl-5 [&_table]:w-full [&_table]:border-collapse [&_td]:border [&_td]:border-line-default [&_td]:p-3 [&_th]:border [&_th]:border-line-default [&_th]:bg-surface-hover [&_th]:p-3 [&_th]:text-left">
                        {!! $passageHtml !!}
                    </div>
                </section>
            @endif

            {{-- Vocabulary --}}
            <x-vocabulary-table :words="$words" empty-message="Bài học này chưa có từ vựng." />

            {{-- Flashcards --}}
            @foreach ($flashcardSets as $flashcardSet)
            @php($cards = $flashcardSet->flashcards->filter(fn ($card): bool => filled($card->display_title)))
            @if ($cards->isNotEmpty())
                <x-flashcard-set-card :title="$flashcardSet->title" :cards="$cards" />
            @endif
            @endforeach

            {{-- Word scenes: pictures whose objects play their word when clicked --}}
            @foreach ($wordScenes as $wordScene)
                <x-word-scene-card :scene="$wordScene" />
            @endforeach

            {{-- Example sentences of the lesson; a word in backticks that matches a stored word gets its popover --}}
            @if ($exampleSentences->isNotEmpty())
                <x-example-sentences :examples="$exampleSentences" />
            @endif

            {{-- Content --}}
            <section class="flex flex-col gap-5 rounded-lg bg-surface-card p-7 shadow-card sm:p-10">
                <h2 class="type-h2 text-fg-strong">Nội dung bài học</h2>

                @if (filled($contentHtml))
                    <div class="flex flex-col gap-4 type-body-lg text-pretty text-fg-body [&_a]:underline [&_h2]:type-h2 [&_h2]:text-fg-strong [&_h3]:type-h3 [&_h3]:text-fg-strong [&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-md [&_li+li]:mt-2 [&_li>ol]:mt-2 [&_li>ul]:mt-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_strong]:text-fg-strong [&_ul]:list-disc [&_ul]:pl-5 [&_table]:w-full [&_table]:border-collapse [&_td]:border [&_td]:border-line-default [&_td]:p-3 [&_th]:border [&_th]:border-line-default [&_th]:bg-surface-hover [&_th]:p-3 [&_th]:text-left">
                        {!! $contentHtml !!}
                    </div>
                @endif
            </section>

            {{-- Homework --}}
            @if (filled($homeworkHtml))
                <section id="homework" class="flex scroll-mt-4 flex-col gap-5 rounded-lg bg-surface-card p-7 shadow-card sm:p-10">
                    <h2 class="type-h2 text-fg-strong">Bài tập về nhà</h2>

                    <div class="flex flex-col gap-4 type-body-lg text-pretty text-fg-body [&_a]:underline [&_h2]:type-h2 [&_h2]:text-fg-strong [&_h3]:type-h3 [&_h3]:text-fg-strong [&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-md [&_li+li]:mt-2 [&_li>ol]:mt-2 [&_li>ul]:mt-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_strong]:text-fg-strong [&_ul]:list-disc [&_ul]:pl-5 [&_table]:w-full [&_table]:border-collapse [&_td]:border [&_td]:border-line-default [&_td]:p-3 [&_th]:border [&_th]:border-line-default [&_th]:bg-surface-hover [&_th]:p-3 [&_th]:text-left">
                        {!! $homeworkHtml !!}
                    </div>

                    @auth
                        {{-- Hand the homework in: record it or send photos of it --}}
                        <div data-homework data-store-url="{{ route('lessons.homework.submissions.store', [$course, $unit, $lesson]) }}" data-csrf="{{ csrf_token() }}" class="flex flex-col gap-4 border-t border-line-subtle pt-5">
                            <div data-homework-list class="flex flex-col gap-4">
                                @include('lessons.homework-submissions', ['submissions' => $homeworkSubmissions, 'isDone' => $isHomeworkDone])
                            </div>
                            <p data-homework-status role="status" hidden class="type-body"></p>
                        </div>
                    @endauth
                </section>
            @endif

            {{-- Attachments --}}
            @if (count($attachments) > 0)
                <section class="flex flex-col gap-5 rounded-lg bg-surface-card p-7 shadow-card">
                    <h2 class="type-h2 text-fg-strong">Tài liệu đính kèm</h2>

                    <ul class="flex flex-col gap-3">
                        @foreach ($attachments as $attachment)
                            <li class="flex flex-col gap-3 rounded-md border border-line-default p-4">
                                <div class="flex items-center gap-3">
                                    <x-icon :name="$attachment['isAudio'] ? 'music' : 'file-text'" class="text-primary" />
                                    <span class="min-w-0 flex-1 truncate type-label text-fg-strong">{{ $attachment['name'] }}</span>
                                    <a href="{{ $attachment['url'] }}" download aria-label="Tải {{ $attachment['name'] }}" class="inline-flex size-10 shrink-0 items-center justify-center rounded-md text-primary hover:bg-primary-bg">
                                        <x-icon name="download" />
                                    </a>
                                </div>

                                @if ($attachment['isAudio'])
                                    <audio controls preload="none" src="{{ $attachment['url'] }}" class="w-full"></audio>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Review --}}
            <x-tip-card title="Cách ôn tập hiệu quả, nhớ bài" title-class="type-h2" class="gap-4">
                <div class="flex flex-col items-start gap-4 type-body-lg text-fg-body">
                    <ol class="flex list-decimal flex-col gap-2 pl-5">
                        <li>Đọc qua từ mới 1 lượt và cố gắng nhớ từ, nhớ phát âm.</li>
                        <li>Bấm nghe cả audio giọng Anh-Anh và Anh-Mỹ (không khác nhau nhiều).</li>
                        <li>
                            Bấm vào nút tai nghe
                            {{-- A picture of the "Nghe và đọc theo" button of the vocabulary table. --}}
                            <span role="img" aria-label="Nghe và đọc theo" class="mx-1 inline-flex size-8 items-center justify-center rounded-md border border-primary-border bg-surface-card align-middle text-primary shadow-[0_2px_0_var(--color-primary-border)]">
                                <x-icon name="headphones" />
                            </span>
                            ở bảng từ vựng, nghe và đọc theo. Nhớ đọc to, rõ ràng.
                        </li>
                        <li>Xem lại sách, nghe và đọc lại các từ mới, các câu chuyện trong sách.</li>
                    </ol>

                    <h3 class="type-h3 text-fg-strong">Lưu ý khi ôn tập</h3>
                    <ol class="flex list-decimal flex-col gap-2 pl-5">
                        <li>Hoàn thành Ôn tập bài đã học trên lớp trước khi học bài khác.</li>
                        <li>Làm các phần theo đúng thứ tự.</li>
                        <li>Hoàn thành ít nhất 90% tiến độ bài học.</li>
                        <li>Không giở sách vở chép, tự làm. Sai làm lại, cho đến khi đúng ít nhất là 80%.</li>
                        <li>Điểm phát âm ít nhất là 7/10.</li>
                        <li>Luôn xem lại sách, nghe lại các từ mới, các câu chuyện và đọc theo.</li>
                        <li>Học tập theo hình ảnh, theo các câu chuyện giúp con nhớ bài tốt hơn.</li>
                    </ol>

                    <x-button size="lg" icon-left="book-open" :href="route('lessons.review.show', [$course, $unit, $lesson, 1])">Ôn tập ngay</x-button>
                </div>
            </x-tip-card>

            {{-- Previous / next lesson --}}
            @if ($previousLesson || $nextLesson)
                <nav aria-label="Điều hướng bài học" class="grid gap-4 sm:grid-cols-2">
                    @if ($previousLesson)
                        <a href="{{ route('lessons.show', [$course, $previousLesson->unit, $previousLesson]) }}" class="flex min-w-0 items-center gap-3 rounded-lg border border-line-subtle bg-surface-card p-4 text-inherit no-underline shadow-xs transition-interactive hover:border-line-hover hover:text-inherit hover:no-underline hover:shadow-card">
                            <x-icon name="arrow-left" class="shrink-0 text-primary" />
                            <span class="flex min-w-0 flex-col">
                                <span class="type-label text-fg-muted">Bài trước</span>
                                <span class="truncate type-label-lg text-fg-strong">{{ $previousLesson->title }}</span>
                            </span>
                        </a>
                    @else
                        <span class="hidden sm:block"></span>
                    @endif

                    @if ($nextLesson)
                        <a href="{{ route('lessons.show', [$course, $nextLesson->unit, $nextLesson]) }}" class="flex min-w-0 items-center justify-end gap-3 rounded-lg border border-line-subtle bg-surface-card p-4 text-right text-inherit no-underline shadow-xs transition-interactive hover:border-line-hover hover:text-inherit hover:no-underline hover:shadow-card">
                            <span class="flex min-w-0 flex-col">
                                <span class="type-label text-fg-muted">Bài sau</span>
                                <span class="truncate type-label-lg text-fg-strong">{{ $nextLesson->title }}</span>
                            </span>
                            <x-icon name="arrow-right" class="shrink-0 text-primary" />
                        </a>
                    @endif
                </nav>
            @endif
        </div>

        {{-- Sidebar --}}
        <x-lesson-sidebar class="group-data-[sidebar-hidden]/layout:hidden" :enroll-course="$enrollCourse" :progress="$progress" :top-learners="$topLearners" :shame-learners="$shameLearners" :learners-url="route('lessons.learners', [$course, $unit, $lesson])" :score="$standing['score'] ?? 0" :rank="$standing['rank'] ?? '—'">
            <x-button size="lg" icon-left="book-open" full-width :href="route('lessons.review.show', [$course, $unit, $lesson, 1])">Ôn tập ngay</x-button>

            <x-slot:after-progress>
                <x-game-promo :href="route('lessons.games', [$course, $unit, $lesson])" />
            </x-slot:after-progress>
        </x-lesson-sidebar>
    </div>

    <x-slot:footer>
        <x-site-footer />
    </x-slot:footer>
</x-layouts.app>
