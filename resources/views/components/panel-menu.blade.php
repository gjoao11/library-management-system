@php
    $items = [
        ['route' => 'home', 'icon' => 'lucide-house', 'label' => 'Home'],
        ['route' => 'students-for-approval', 'icon' => 'lucide-user-check', 'label' => 'Students for approval'],
        ['route' => 'registered-students', 'icon' => 'lucide-users', 'label' => 'All Students Registered'],
        ['route' => 'all-books', 'icon' => 'lucide-library', 'label' => 'All Books in Library', 'active' => ['books.*']],
        ['route' => 'add-books', 'icon' => 'lucide-book-plus', 'label' => 'Add Books'],
        ['route' => 'issue-return', 'icon' => 'lucide-arrow-left-right', 'label' => 'Issue / Return Books'],
        ['route' => 'currently-issued', 'icon' => 'lucide-list', 'label' => 'View all books currently issued'],
    ];

    if (auth()->user()?->is_admin) {
        $items[] = ['route' => 'account-create', 'icon' => 'lucide-user-plus', 'label' => 'Create librarian account'];
    }
@endphp

<ul {{ $attributes->class('menu w-full') }}>
    @foreach ($items as $item)
        {{-- 'active' lista outros padrões de rota que também marcam o item. --}}
        @php($active = request()->routeIs($item['route'], ...($item['active'] ?? [])))
        <li>
            <a
                href="{{ route($item['route']) }}"
                @class(['menu-active' => $active])
                @if ($active) aria-current="page" @endif
            >
                <x-icon :name="$item['icon']" class="size-4" aria-hidden="true" />
                {{ $item['label'] }}
            </a>
        </li>
    @endforeach

    <li class="mt-4">
        {{-- O botão fica direto no li para ter o estilo do menu; o form está logo abaixo. --}}
        <button type="submit" form="panel-sign-out">
            <x-icon name="lucide-log-out" class="size-4" aria-hidden="true" />
            Logout
        </button>
    </li>
</ul>

<form id="panel-sign-out" action="{{ route('account-sign-out') }}" method="POST" hidden>
    @csrf
</form>
