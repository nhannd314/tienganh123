{{-- The name of a learner's classroom as a small badge next to their name, in the colour the timetable gives the classroom (`badge-style`, see Classroom::badgeStyle); nothing for a learner without a classroom. --}}
@props([
    'name' => null,
    'badgeStyle' => null,
])

@if (filled($name))
    <span {{ $attributes->class(['flex-none rounded-sm border px-2 type-caption font-medium', 'border-line-subtle bg-surface-hover text-fg-muted' => blank($badgeStyle)]) }} @if (filled($badgeStyle)) style="{{ $badgeStyle }}" @endif>{{ $name }}</span>
@endif
