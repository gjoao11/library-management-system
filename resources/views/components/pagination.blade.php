@props(['paginator'])

@use('Illuminate\Contracts\Pagination\LengthAwarePaginator')
@use('Illuminate\Pagination\UrlWindow')

@if ($paginator->hasPages())
    @php
        // Mesma janela de páginas das views de paginação do Laravel; '...' marca o salto.
        $elements = [];
        if ($paginator instanceof LengthAwarePaginator) {
            $window = UrlWindow::make($paginator);
            $elements = array_filter([
                $window['first'],
                is_array($window['slider']) ? '...' : null,
                $window['slider'],
                is_array($window['last']) ? '...' : null,
                $window['last'],
            ]);
        }
    @endphp

    <nav aria-label="Pagination" {{ $attributes->class('join') }}>
        @if ($paginator->onFirstPage())
            <span class="join-item btn btn-disabled" aria-disabled="true" aria-label="Previous">
                <x-icon name="lucide-chevron-left" class="size-4" aria-hidden="true" />
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="join-item btn" aria-label="Previous">
                <x-icon name="lucide-chevron-left" class="size-4" aria-hidden="true" />
            </a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="join-item btn btn-disabled" aria-disabled="true">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="join-item btn btn-active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="join-item btn">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="join-item btn" aria-label="Next">
                <x-icon name="lucide-chevron-right" class="size-4" aria-hidden="true" />
            </a>
        @else
            <span class="join-item btn btn-disabled" aria-disabled="true" aria-label="Next">
                <x-icon name="lucide-chevron-right" class="size-4" aria-hidden="true" />
            </span>
        @endif
    </nav>
@endif
