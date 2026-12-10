@props(['name', 'label', 'type' => 'text', 'value' => null, 'id' => null])

@php
    // old() e $errors usam ponto: "book[title]" vira "book.title".
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id ??= str_replace('.', '-', $key);
    $hasError = $errors->has($key);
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
        @if ($type !== 'password') value="{{ old($key, $value) }}" @endif
        {{ $attributes }}
    >
    @error($key)
        <p id="{{ $id }}-error" class="text-error">{{ $message }}</p>
    @enderror
</div>
