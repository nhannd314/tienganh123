{{-- Circular completion meter (0–100) with the percentage in the middle, and the `label` under it unless `caption` is false. The bar and the percentage are the secondary color below 60%, yellow below 80%, green below 90% and primary blue from there (resources/js/review.js follows the same steps). --}}
@props([
    'value' => 0,
    'size' => 176,
    'stroke' => 16,
    'label' => 'Hoàn thành',
    'caption' => true,
])

@php
    $radius = ($size - $stroke) / 2;
    $circumference = 2 * M_PI * $radius;
    $offset = $circumference * (1 - max(0, min(100, $value)) / 100);
    [$barColor, $textColor] = match (true) {
        $value < 60 => ['stroke-secondary', 'text-secondary'],
        $value < 80 => ['stroke-warning', 'text-warning'],
        $value < 90 => ['stroke-success', 'text-success'],
        default => ['stroke-primary', 'text-primary'],
    };
@endphp

<div
    role="img"
    aria-label="{{ $label }} {{ $value }}%"
    {{ $attributes->class(['relative']) }}
    style="width: {{ $size }}px; height: {{ $size }}px"
>
    <svg width="{{ $size }}" height="{{ $size }}" class="-rotate-90" aria-hidden="true">
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}" fill="none" stroke-width="{{ $stroke }}" class="stroke-line-subtle" />
        <circle
            cx="{{ $size / 2 }}"
            cy="{{ $size / 2 }}"
            r="{{ $radius }}"
            fill="none"
            stroke-width="{{ $stroke }}"
            stroke-linecap="round"
            stroke-dasharray="{{ $circumference }}"
            stroke-dashoffset="{{ $offset }}"
            data-ring-bar
            data-circumference="{{ $circumference }}"
            @class([$barColor, 'transition-[stroke-dashoffset,stroke] duration-400 ease-out'])
        />
    </svg>

    <div aria-hidden="true" class="absolute inset-0 flex flex-col items-center justify-center gap-2">
        <div data-ring-text @class(['leading-none font-bold', $textColor]) style="font-size: {{ round($size * 0.27) }}px">
            <span data-ring-value>{{ $value }}</span><span style="font-size: {{ round($size * 0.16) }}px">%</span>
        </div>
        @if ($caption)
            <div class="type-body-sm text-fg-body">{{ $label }}</div>
        @endif
    </div>
</div>
