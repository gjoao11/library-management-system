@props(['headers' => [], 'empty' => null])

<div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
    <table {{ $attributes->class('table') }}>
        @if ($headers)
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>
            @if ($slot->isEmpty() && $empty)
                <tr>
                    <td colspan="{{ max(count($headers), 1) }}" class="text-center">{{ $empty }}</td>
                </tr>
            @else
                {{ $slot }}
            @endif
        </tbody>
    </table>
</div>
