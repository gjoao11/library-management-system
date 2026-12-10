@props(['key' => 'global', 'type' => 'success'])

@if (session()->has($key))
    <x-alert :type="$type" :attributes="$attributes">{{ session($key) }}</x-alert>
@endif
