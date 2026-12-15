<x-layouts.app :title="'Ảnh & audio: '.$lesson->title" noindex main-class="flex flex-col gap-6 pt-6 pb-10">
    <x-slot:header>
        <x-site-header />
    </x-slot:header>

    <section class="flex flex-col gap-5 rounded-lg bg-surface-card p-6 shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-col gap-1">
                @if ($lesson->unit)
                    <p class="type-body-sm text-fg-muted">{{ $lesson->unit->course?->title }} · {{ $lesson->unit->title }}</p>
                @endif
                <h1 class="type-h1 text-fg-strong">Ảnh & audio: {{ $lesson->title }}</h1>
            </div>
            <x-button :href="route('filament.admin.resources.lessons.edit', $lesson)" variant="outline" size="sm">Quay lại bài học</x-button>
        </div>

        @if (session('status'))
            <x-alert tone="success">{{ session('status') }}</x-alert>
        @endif

        <form method="POST" action="{{ route('admin.lesson-images.store', $lesson) }}" enctype="multipart/form-data" class="flex flex-col gap-4">
            @csrf

            <div class="grid gap-1">
                <label class="flex cursor-pointer flex-col items-center gap-3 rounded-lg border-2 border-dashed border-primary-border bg-primary-bg px-6 py-8 text-center transition-interactive hover:border-primary hover:bg-primary-bg-hover focus-within:border-primary focus-within:shadow-focus">
                    <x-icon name="image-plus" size="xl" class="text-primary" />
                    <span class="type-label-lg text-fg-strong">Chọn ảnh để thêm vào bài học</span>
                    <span class="type-body-sm text-fg-muted">Chọn được nhiều ảnh một lần · JPG, PNG, WebP, GIF · tối đa 5 MB mỗi ảnh</span>
                    <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required class="max-w-full type-body-sm text-fg-body file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-primary file:px-5 file:py-2.5 file:type-label file:text-on-primary hover:file:brightness-92">
                </label>
                @error('images')
                    <p class="type-body-sm text-danger-text">{{ $message }}</p>
                @enderror
                @error('images.*')
                    <p class="type-body-sm text-danger-text">{{ $message }}</p>
                @enderror
            </div>

            <x-button type="submit" size="md" icon-left="upload" class="self-start">Tải ảnh lên</x-button>
        </form>
    </section>

    @if ($images === [])
        <section class="rounded-lg bg-surface-card p-6 shadow-card">
            <p class="type-body text-fg-muted">Bài học chưa có ảnh nào. Tải ảnh lên rồi bấm vào ảnh để gắn file audio.</p>
        </section>
    @else
        <p class="type-body text-fg-muted">
            Bấm vào một điểm trên ảnh để gắn file audio tại đó. Kéo một điểm đã gắn để đổi vị trí, bấm vào nó để nghe thử. Esc để hủy.
        </p>
    @endif

    @foreach ($images as $index => $image)
        <section
            data-lesson-image-editor
            data-csrf="{{ csrf_token() }}"
            data-store-url="{{ $image['storeAudioUrl'] }}"
            data-audios="{{ \Illuminate\Support\Js::encode($image['audios']) }}"
            class="flex w-full max-w-5xl flex-col gap-5 rounded-lg bg-surface-card p-6 shadow-card"
        >
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="type-h2 text-fg-strong">Ảnh {{ $index + 1 }}</h2>

                <form method="POST" action="{{ route('admin.lesson-images.destroy', [$lesson, $image['id']]) }}" onsubmit="return confirm('Xóa ảnh này cùng tất cả audio đã gắn?')">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" size="md" variant="danger">Xóa ảnh</x-button>
                </form>
            </div>

            <div class="grid gap-6 lg:grid-cols-[minmax(0,40rem)_minmax(16rem,1fr)]">
                <div class="relative w-full max-w-160 leading-none">
                    <div data-editor-surface class="relative cursor-crosshair touch-none select-none">
                        <img src="{{ $image['imageUrl'] }}" alt="Ảnh {{ $index + 1 }}" class="pointer-events-none block h-auto w-full rounded-lg">
                        <div data-editor-pins class="absolute inset-0"></div>
                        <div data-editor-draft hidden class="pointer-events-none absolute -mt-3 -ml-3 size-6 rounded-full border-2 border-on-primary bg-danger shadow-card"></div>
                    </div>

                    <form data-editor-prompt hidden class="absolute z-20 flex w-72 flex-col gap-2 rounded-md border border-line-default bg-surface-card p-3 leading-normal shadow-card">
                        <label class="flex cursor-pointer flex-col items-center gap-2 rounded-md border-2 border-dashed border-primary-border bg-primary-bg p-4 text-center transition-interactive hover:border-primary hover:bg-primary-bg-hover focus-within:border-primary focus-within:shadow-focus">
                            <x-icon name="file-audio" size="lg" class="text-primary" />
                            <span class="type-label text-fg-strong">Chọn file audio</span>
                            <span class="type-body-sm text-fg-muted">MP3, M4A, WAV, OGG, WebM · tối đa 10 MB</span>
                            <input data-editor-file type="file" accept="audio/*" required class="max-w-full type-body-sm text-fg-body file:mr-2 file:cursor-pointer file:rounded-sm file:border-0 file:bg-primary file:px-4 file:py-2 file:type-label-sm file:text-on-primary hover:file:brightness-92">
                        </label>
                        <div class="flex gap-2">
                            <x-button type="submit" size="sm" data-editor-submit>Gắn audio</x-button>
                            <x-button type="button" size="sm" variant="outline" data-editor-cancel>Hủy</x-button>
                        </div>
                        <p data-editor-error hidden class="type-body-sm text-danger-text"></p>
                    </form>
                </div>

                <div class="flex flex-col gap-3">
                    <h3 class="type-h3 text-fg-strong">Audio đã gắn</h3>
                    <p data-editor-empty class="type-body text-fg-muted" hidden>Chưa có audio nào.</p>
                    <ol data-editor-list class="flex flex-col gap-3"></ol>
                </div>
            </div>
        </section>
    @endforeach

    <x-slot:scripts>
        @vite('resources/js/lesson-image-editor.js')
    </x-slot:scripts>
    <x-slot:footer>
        <x-site-footer />
    </x-slot:footer>
</x-layouts.app>
