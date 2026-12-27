@if ($url)
    <p>
        <a href="{{ $url }}" target="_blank" rel="noopener" style="display: inline-flex; align-items: center; gap: 0.25rem; text-decoration: none;">
            @svg('heroicon-o-document-arrow-down', '', ['style' => 'width: 1rem; height: 1rem;', 'aria-hidden' => 'true'])
            {{ $name }}
        </a>
    </p>
@else
    <p>No file.</p>
@endif
