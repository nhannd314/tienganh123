{{-- A card like those of "Tài liệu đính kèm" on the lesson page. --}}
@if ($url)
    <div class="rich-file flex items-center gap-3 rounded-md border border-line-default p-4">
        <x-icon name="file-text" class="text-primary" />
        <span class="min-w-0 flex-1 truncate type-label text-fg-strong">{{ $name }}</span>
        <a href="{{ $url }}" download="{{ $name }}" class="rich-file-download inline-flex size-10 shrink-0 items-center justify-center rounded-md text-primary hover:bg-primary-bg">
            <x-icon name="download" />
            <span class="sr-only">Tải {{ $name }}</span>
        </a>
    </div>
@endif
