@props(['name', 'label', 'type' => 'text', 'value' => null, 'id' => null])

@php
    // old() e $errors usam ponto: "book[title]" vira "book.title".
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id ??= str_replace('.', '-', $key);
@endphp

<fieldset class="fieldset">
    <label class="fieldset-legend" for="{{ $id }}">{{ $label }}</label>
    <input
        type="{{ $type }}"
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($type !== 'password') value="{{ old($key, $value) }}" @endif
        @error($key) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
        {{ $attributes->class(['input w-full', 'input-error' => $errors->has($key)]) }}
    >
    @error($key)
        <p id="{{ $id }}-error" class="text-error">{{ $message }}</p>
    @enderror
</fieldset>
