@props(['variant' => 'primary', 'type' => 'submit', 'href' => null])

@php
    // Classes por extenso para o Tailwind encontrá-las no build.
    $classes = ['btn', match ($variant) {
        'primary' => 'btn-primary',
        'neutral' => 'btn-neutral',
        'success' => 'btn-success',
        'error' => 'btn-error',
        'ghost' => 'btn-ghost',
        default => null,
    }];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
