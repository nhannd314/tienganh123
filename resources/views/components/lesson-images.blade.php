{{--
    The pictures of a lesson (the lesson page, under the description) as a book as wide as the content of the page: two pictures
    side by side, each half of the width (one across the whole width on a narrow screen), in a rounded card like the other
    sections, with a shaded spine between the two pages and previous / next buttons on both sides to turn the pages. A spread
    holding a single picture (an odd count) leaves a blank right page. Past the last pictures the next button opens `nextUrl` (the next lesson) when there is one, and before the first ones the previous button opens `previousUrl` (the previous lesson). See the
    lesson book in resources/js/app.js.

    Every audio pinned on a picture is a round button at its point (fractions of the picture size); clicking it opens a player
    fixed to the bottom of the page, like the passage one, and plays the audio.

    The - / + buttons beside the page label (over the bottom of the book) shrink and enlarge the pictures; the last one enlarges the book to fill the screen (`data-expanded`), and shrinks it back.
--}}
@props([
    'images',
    'title',
    'previousUrl' => null,
    'nextUrl' => null,
])

<section
    data-lesson-book
    data-flip-sound="{{ asset('audio/flipsound.ogg') }}"
    @if ($previousUrl) data-previous-url="{{ $previousUrl }}" @endif
    @if ($nextUrl) data-next-url="{{ $nextUrl }}" @endif
    aria-label="Hình ảnh bài học"
    {{ $attributes->class(['flex flex-col gap-3 data-expanded:fixed data-expanded:inset-0 data-expanded:z-50 data-expanded:items-center data-expanded:justify-center data-expanded:overflow-hidden data-expanded:bg-surface-page data-expanded:p-4 data-expanded:has-[[data-lesson-image-player]:not([hidden])]:pb-20']) }}
>
    <div class="group/book relative overflow-hidden rounded-lg bg-surface-card shadow-card">
        {{-- Zoomed in, the pages grow wider than the viewport, which then scrolls; the turn buttons stay in place. --}}
        <div data-book-viewport class="overflow-hidden">
            <div data-book-content class="relative mx-auto">
                <div class="flex items-center justify-start">
                    @foreach ($images as $image)
                        <div data-book-page @if ($loop->index > 1) hidden @endif class="relative min-w-0 shrink-0 basis-full md:basis-1/2">
                            <img src="{{ $image->image_url }}" alt="Hình {{ $loop->iteration }}" @if ($loop->index > 1) loading="lazy" @endif class="block h-auto w-full">

                            @foreach ($image->audios as $audio)
                                <button
                                    type="button"
                                    data-lesson-image-play
                                    data-src="{{ $audio->audio_url }}"
                                    aria-label="Nghe audio {{ $loop->iteration }} của hình {{ $loop->parent->iteration }}"
                                    aria-pressed="false"
                                    class="group/pin absolute -mt-4 -ml-4 inline-flex size-8 cursor-pointer items-center justify-center rounded-full border-2 border-white bg-secondary text-white shadow-card transition-interactive hover:scale-110 data-playing:scale-115 data-playing:shadow-halo sm:-mt-5 sm:-ml-5 sm:size-10"
                                    style="left: {{ $audio->x * 100 }}%; top: {{ $audio->y * 100 }}%"
                                >
                                    <span class="contents group-data-playing/pin:hidden"><x-icon name="volume-2" size="sm" class="sm:text-xl" /></span>
                                    <span class="hidden group-data-playing/pin:contents"><x-icon name="pause" size="sm" class="sm:text-xl" /></span>
                                </button>
                            @endforeach
                        </div>
                    @endforeach

                    {{-- The blank right page of a spread holding a single picture (an odd count), on a wide screen. --}}
                    <div data-book-placeholder hidden aria-hidden="true" class="flex min-w-0 shrink-0 basis-1/2 items-center justify-center self-stretch bg-surface-hover">
                        <i class="icon-book-open text-[64px] leading-none text-fg-muted opacity-25"></i>
                    </div>
                </div>

                {{-- The spine of the open book, between the two pages on a wide screen. --}}
                <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-1/2 z-[1] hidden w-20 -translate-x-1/2 bg-[linear-gradient(to_right,transparent,rgb(0_0_0/0.06)_35%,rgb(0_0_0/0.22)_49%,rgb(255_255_255/0.25)_50%,rgb(0_0_0/0.22)_51%,rgb(0_0_0/0.06)_65%,transparent)] md:block"></div>
            </div>
        </div>

        {{-- Centred by their wrapper, not by a transform of the button: the button's own press transform would move it away from the pointer mid-click. --}}
        @php
            // With a mouse the turn buttons show only while it is over the book (or the keyboard is on one of them); touch screens keep them.
            $turnWrapperClasses = 'pointer-events-none absolute inset-y-0 z-10 flex items-center transition-opacity [@media(hover:hover)]:not-group-hover/book:not-has-focus-visible:opacity-0';
            // The toolbar buttons are bare icons: no border or background, disabled ones included.
            $toolButtonClasses = 'disabled:border-transparent! disabled:bg-transparent!';
            $turnButtonClasses = 'pointer-events-auto inline-flex h-32 w-12 cursor-pointer items-center justify-center text-white transition-colors not-disabled:hover:bg-[rgb(0_0_0/0.4)] not-disabled:active:bg-[rgb(0_0_0/0.55)] disabled:cursor-not-allowed disabled:opacity-30 sm:h-44 sm:w-20';
        @endphp
        <div class="{{ $turnWrapperClasses }} left-0">
            <button type="button" data-book-prev aria-label="Trang trước" title="Trang trước" class="{{ $turnButtonClasses }}">
                <i class="icon-chevron-left text-[48px] leading-none sm:text-[72px]" aria-hidden="true"></i>
            </button>
        </div>
        <div class="{{ $turnWrapperClasses }} right-0">
            <button type="button" data-book-next aria-label="Trang sau" title="Trang sau" class="{{ $turnButtonClasses }}">
                <i class="icon-chevron-right text-[48px] leading-none sm:text-[72px]" aria-hidden="true"></i>
            </button>
        </div>

        {{-- The page label and the zoom buttons, over the bottom of the book. --}}
        <div class="pointer-events-none absolute inset-x-0 bottom-2 z-10 flex justify-center px-2">
            <div class="pointer-events-auto flex items-center gap-3 rounded-full bg-surface-card/90 py-1.5 pr-2 pl-4 shadow-raised backdrop-blur-sm">
                <p data-book-counter class="type-label whitespace-nowrap tabular-nums text-fg-strong" aria-live="polite"></p>
                <div class="flex items-center gap-2">
                    <x-icon-button icon="minus" label="Thu nhỏ ảnh" size="sm" variant="ghost" :class="$toolButtonClasses" data-book-zoom-out />
                    <span data-book-zoom-level class="min-w-12 text-center type-label tabular-nums text-fg-muted">100%</span>
                    <x-icon-button icon="plus" label="Phóng to ảnh" size="sm" variant="ghost" :class="$toolButtonClasses" data-book-zoom-in />
                </div>
                <x-icon-button icon="maximize" label="Toàn màn hình" size="sm" variant="ghost" :class="$toolButtonClasses" aria-pressed="false" data-book-fullscreen />
            </div>
        </div>
    </div>

    <div data-lesson-image-player hidden class="fixed inset-x-0 bottom-0 z-40 border-t border-line-default bg-surface-card py-3 shadow-raised">
        <div data-lesson-image-player-inner class="mx-auto flex max-w-layout items-center gap-3 px-4 xl:px-10">
            <span class="hidden min-w-0 shrink truncate type-label text-fg-strong sm:block">{{ $title }}</span>
            <audio data-lesson-image-audio controls preload="none" class="h-10 min-w-0 flex-1"></audio>
            <x-icon-button icon="x" size="sm" variant="ghost" label="Đóng trình phát" data-lesson-image-player-close />
        </div>
    </div>
</section>
