@props(['title' => null])

<x-layouts.app :title="$title">
    <div class="drawer lg:drawer-open">
        <input id="panel-drawer" type="checkbox" class="drawer-toggle">

        <div class="drawer-content flex min-h-screen flex-col">
            <header class="navbar bg-base-100 border-b border-base-300">
                <label for="panel-drawer" class="btn btn-ghost btn-square lg:hidden" aria-label="Open menu">
                    <x-icon name="lucide-menu" class="size-5" aria-hidden="true" />
                </label>
                <a href="{{ route('home') }}" class="btn btn-ghost text-lg">ALMS</a>
            </header>

            <main class="flex-1 space-y-4 p-4">
                <x-session-alert />
                {{ $slot }}
            </main>

            <footer class="p-4 text-sm text-base-content/70">
                &copy; {{ date('Y') }} - Automated Library Management System. All rights reserved.
                <a href="https://github.com/prabhakar267/library-management-system" target="_blank" rel="noopener" class="link">Fork on Github</a>
            </footer>
        </div>

        <div class="drawer-side">
            <label for="panel-drawer" class="drawer-overlay" aria-label="Close menu"></label>
            <aside class="min-h-full w-64 bg-base-100 border-r border-base-300 p-2">
                <x-panel-menu />
            </aside>
        </div>
    </div>
</x-layouts.app>
