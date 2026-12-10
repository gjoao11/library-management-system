@props(['type' => 'info'])

@php
    [$class, $icon] = match ($type) {
        'success' => ['alert-success', 'lucide-circle-check'],
        'warning' => ['alert-warning', 'lucide-triangle-alert'],
        'error' => ['alert-error', 'lucide-circle-x'],
        default => ['alert-info', 'lucide-info'],
    };
@endphp

<div role="alert" {{ $attributes->class(['alert', $class]) }}>
    <x-icon :name="$icon" class="size-5 shrink-0" aria-hidden="true" />
    <span>{{ $slot }}</span>
</div>
