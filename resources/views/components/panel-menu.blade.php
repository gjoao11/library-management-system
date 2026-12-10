@php
    $items = [
        ['route' => 'home', 'icon' => 'lucide-house', 'label' => 'Home'],
        ['route' => 'students-for-approval', 'icon' => 'lucide-user-check', 'label' => 'Students for approval'],
        ['route' => 'registered-students', 'icon' => 'lucide-users', 'label' => 'All Students Registered'],
        ['route' => 'all-books', 'icon' => 'lucide-library', 'label' => 'All Books in Library'],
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
        <li>
            <a
                href="{{ route($item['route']) }}"
                @class(['menu-active' => request()->routeIs($item['route'])])
                @if (request()->routeIs($item['route'])) aria-current="page" @endif
            >
                <x-icon :name="$item['icon']" class="size-4" aria-hidden="true" />
                {{ $item['label'] }}
            </a>
        </li>
    @endforeach

    <li class="mt-4">
        <a href="https://github.com/prabhakar267/library-management-system" target="_blank" rel="noopener">
            <x-icon name="lucide-github" class="size-4" aria-hidden="true" />
            Fork on Github
        </a>
    </li>
    <li>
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
