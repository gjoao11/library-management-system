@props(['name', 'label', 'options' => [], 'value' => null, 'id' => null])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id ??= str_replace('.', '-', $key);
    $selected = old($key, $value);
    $hasError = $errors->has($key);
    $attributes = $attributes->class(['select w-full', 'select-error' => $hasError]);
    if ($hasError) {
        $attributes = $attributes->merge([
            'aria-invalid' => 'true',
            'aria-describedby' => $attributes->prepends($id.'-error'),
        ]);
    }
@endphp

<div class="fieldset">
    <label class="fieldset-legend" for="{{ $id }}">{{ $label }}</label>
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes }}>
        @foreach ($options as $optionValue => $optionLabel)
            {{-- Comparação frouxa, como a view antiga: o old() volta como texto. --}}
            <option value="{{ $optionValue }}" @selected($selected !== null && $selected == $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @error($key)
        <p id="{{ $id }}-error" class="text-error">{{ $message }}</p>
    @enderror
</div>
