{{-- Top 10 card, titled by `title`; `shame` paints the ranks in red instead of the medal colours. `learners` is a ranked list of ['name' => ..., 'points' => ..., 'progress' => ...], each with an optional 'classroom' name (a label next to the name). With `detailUrl`, a button leads to the full results. --}}
@props([
    'title' => 'Top 10 học tốt nhất',
    'subtitle' => null,
    'learners' => [],
    'detailUrl' => null,
    'shame' => false,
])

@php
    $rankStyles = $shame
        ? array_fill(0, 3, 'border-danger-border bg-danger-bg text-danger-text')
        : [
            'border-accent-border bg-accent-bg text-accent-text',
            'border-primary-border bg-primary-bg text-primary-text',
            'border-secondary-border bg-secondary-bg text-secondary-text',
        ];
@endphp

<div {{ $attributes->class(['flex flex-col gap-5 rounded-lg bg-surface-card px-4 py-6 shadow-card']) }}>
    <div class="flex flex-col gap-1">
        <h2 class="type-h2 text-fg-strong">{{ $title }}</h2>

        @if ($subtitle)
            <p class="text-base text-fg-muted">{{ $subtitle }}</p>
        @endif
    </div>

    <ol class="flex flex-col gap-4">
        @foreach ($learners as $index => $learner)
            <li class="grid grid-cols-[40px_minmax(0,1fr)_48px] items-center gap-3">
                <span @class([
                    'flex size-10 items-center justify-center rounded-full border type-label-lg',
                    $rankStyles[$index] ?? 'border-line-default bg-surface-hover text-fg-body',
                ])>{{ $index + 1 }}</span>

                <div class="flex min-w-0 flex-col gap-2">
                    <span class="flex min-w-0 flex-wrap items-baseline gap-x-2">
                        <span class="min-w-0 type-label break-words text-fg-strong">{{ $learner['name'] }}</span>
                        <x-classroom-label :badge-style="$learner['classroomStyle'] ?? null" :name="$learner['classroom'] ?? null" />
                    </span>
                    <div class="flex items-center gap-2">
                        <x-progress-bar :value="$learner['progress']" :tone="$shame ? 'danger' : 'success'" :label="$learner['name']" class="h-1.5! min-w-0 flex-1" />
                        <span class="flex-none type-caption text-fg-muted">{{ $learner['progress'] }}%</span>
                    </div>
                </div>

                <span class="text-right type-label-lg text-primary-text tabular-nums">{{ $learner['points'] }}</span>
            </li>
        @endforeach
    </ol>

    @if ($detailUrl)
        <x-button :href="$detailUrl" variant="outline" size="sm">Xem chi tiết</x-button>
    @endif
</div>
