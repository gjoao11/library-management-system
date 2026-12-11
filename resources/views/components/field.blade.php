@props(['name', 'label', 'type' => 'text', 'value' => null, 'id' => null, 'bag' => 'default', 'keepOld' => true])

@php
    // old() e $errors usam ponto: "book[title]" vira "book.title".
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id ??= str_replace('.', '-', $key);
    $fieldErrors = $errors->getBag($bag);
    $hasError = $fieldErrors->has($key);
    $current = $keepOld ? old($key, $value) : $value;
    // Um valor forjado em lista (ex.: book[title][]=x) volta vazio, sem quebrar a página.
    $current = is_scalar($current) ? $current : null;
    $attributes = $attributes->class(['input w-full', 'input-error' => $hasError]);
    if ($hasError) {
        $attributes = $attributes->merge([
            'aria-invalid' => 'true',
            'aria-describedby' => $attributes->prepends($id.'-error'),
        ]);
    }
@endphp

<div class="fieldset">
    <label class="fieldset-legend" for="{{ $id }}">{{ $label }}</label>
    <input
        type="{{ $type }}"
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($type !== 'password') value="{{ $current }}" @endif
        {{ $attributes }}
    >
    @if ($hasError)
        <p id="{{ $id }}-error" class="text-error">{{ $fieldErrors->first($key) }}</p>
    @endif
</div>
