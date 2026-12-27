{{--
    Handing in homework: a card to record the reading and one for photos of the work. A recording or a photo is sent as soon
    as it is made or picked (see resources/js/homework.js), and then waits for the teacher to approve it.
    Homework given to the teacher directly the learner reports with "Đã nộp bằng tay".
--}}
@php
    $maxFiles = \App\Models\HomeworkSubmission::MAX_PER_TYPE;
    $recordings = $submissions->where('type', \App\Enums\HomeworkSubmissionType::Audio)->values();
    $photos = $submissions->where('type', \App\Enums\HomeworkSubmissionType::Image)->values();
    $manual = $submissions->firstWhere('type', \App\Enums\HomeworkSubmissionType::Manual);
    $card = 'flex min-w-0 flex-col items-start gap-3 rounded-lg bg-surface-page p-5 sm:p-6';
    $removeImage = 'absolute top-1 right-1 flex size-8 cursor-pointer items-center justify-center rounded-full bg-surface-card text-danger shadow-card hover:bg-danger-bg';
@endphp

<div class="flex flex-col gap-1">
    <div class="flex flex-wrap items-center gap-3">
        <h3 class="type-h3 text-fg-strong">Nộp bài tập</h3>

        @if ($submissions->isNotEmpty())
            <x-pill :tone="$isDone ? 'success' : 'warning'" :icon="$isDone ? 'circle-check' : 'hourglass'" size="sm">{{ $isDone ? 'Đã duyệt' : 'Đã nộp, chờ thầy cô duyệt' }}</x-pill>
        @else
            <x-button type="button" variant="outline" size="sm" icon-left="book-open" class="ml-auto" data-homework-manual>Đã nộp bằng tay</x-button>
        @endif
    </div>
    <p class="type-body text-fg-muted">Bấm thu âm để đọc và nộp bài, hoặc chụp ảnh bài đã làm rồi tải lên</p>
</div>

<div class="grid grid-cols-1 gap-5 md:grid-cols-2">
    <div class="{{ $card }}">
        <h4 class="type-label-lg text-fg-strong">Thu âm bài đọc</h4>
        <p class="type-body text-fg-muted">Bấm nút rồi đọc to, rõ ràng nhé!</p>

        @if ($recordings->isNotEmpty())
            <ul class="flex w-full flex-col gap-2">
                @foreach ($recordings as $recording)
                    <li class="flex items-center gap-2">
                        <audio controls preload="none" src="{{ route('homework-submissions.show', $recording) }}" class="h-10 min-w-0 flex-1"></audio>
                        <x-icon name="circle-check" label="Đã nộp" class="text-success" />
                        <x-icon-button icon="trash-2" label="Xóa bản ghi đã nộp {{ $loop->iteration }}" variant="ghost" size="sm" data-homework-delete="{{ route('homework-submissions.destroy', $recording) }}" />
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($recordings->count() < $maxFiles)
            <x-button type="button" icon-left="mic" class="data-recording:animate-pulse" data-homework-record><span data-homework-record-label>Bắt đầu thu âm</span></x-button>
        @endif
    </div>

    <div class="{{ $card }}">
        <h4 class="type-label-lg text-fg-strong">Ảnh bài làm</h4>
        <p class="type-body text-fg-muted">Chụp rõ chữ, có thể chọn nhiều ảnh.</p>

        @if ($photos->isNotEmpty())
            <ul class="grid w-full grid-cols-3 gap-2">
                @foreach ($photos as $photo)
                    <li class="relative aspect-square">
                        <a href="{{ route('homework-submissions.show', $photo) }}" target="_blank" rel="noopener">
                            <img src="{{ route('homework-submissions.show', $photo) }}" alt="Ảnh đã nộp {{ $loop->iteration }}" class="size-full rounded-md object-cover">
                        </a>
                        <button type="button" aria-label="Xóa ảnh đã nộp {{ $loop->iteration }}" title="Xóa ảnh" data-homework-delete="{{ route('homework-submissions.destroy', $photo) }}" class="{{ $removeImage }}">
                            <x-icon name="trash-2" size="sm" />
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($photos->count() < $maxFiles)
            <x-button type="button" variant="secondary" icon-left="image-plus" data-homework-pick>Tải ảnh lên</x-button>
            <input type="file" accept="image/*" multiple hidden data-homework-images data-remaining="{{ $maxFiles - $photos->count() }}">
        @endif
    </div>
</div>

@if ($manual)
    <div class="flex flex-wrap items-center gap-3">
        <span class="type-body text-fg-body">Bạn đã báo nộp bài trực tiếp cho thầy cô.</span>
        @unless ($isDone)
            <x-button type="button" variant="ghost" size="sm" icon-left="x" data-homework-delete="{{ route('homework-submissions.destroy', $manual) }}" data-confirm="Hủy báo đã nộp bằng tay?">Hủy</x-button>
        @endunless
    </div>
@endif
