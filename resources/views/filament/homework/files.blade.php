{{-- The files of one homework, in the admin panel: the recordings to play, then the photos (inline styles, the panel has its own CSS). --}}
<div style="display: flex; flex-direction: column; gap: 1rem;">
    @if ($files->contains('type', \App\Enums\HomeworkSubmissionType::Manual))
        <p>Học sinh báo đã nộp trực tiếp cho thầy cô (Zalo, email hoặc giấy).</p>
    @endif

    @foreach ($files->where('type', \App\Enums\HomeworkSubmissionType::Audio) as $file)
        <audio controls preload="none" src="{{ route('homework-submissions.show', $file) }}" style="width: 100%;"></audio>
    @endforeach

    @foreach ($files->where('type', \App\Enums\HomeworkSubmissionType::Image) as $file)
        <a href="{{ route('homework-submissions.show', $file) }}" target="_blank" rel="noopener">
            <img src="{{ route('homework-submissions.show', $file) }}" alt="Ảnh bài làm" style="max-width: 100%; border-radius: 0.5rem;">
        </a>
    @endforeach
</div>
