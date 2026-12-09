{{-- The name of a learner's classroom as a small pill next to their name; nothing for a learner without a classroom. --}}
@props([
    'name' => null,
])

@if (filled($name))
    <span {{ $attributes->class(['flex-none rounded-full bg-surface-hover px-2 type-caption text-fg-muted']) }}>{{ $name }}</span>
@endif
