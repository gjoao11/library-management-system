@props(['title' => null])

<x-layouts.app :title="$title">
    <div class="flex min-h-screen flex-col">
        <header class="navbar bg-base-100 border-b border-base-300">
            <a href="{{ route('home') }}" class="btn btn-ghost text-lg">ALMS</a>
        </header>

        <main class="mx-auto w-full max-w-4xl flex-1 space-y-4 p-4">
            {{ $slot }}
        </main>

        <footer class="mx-auto w-full max-w-4xl p-4 text-sm text-base-content/70">
            &copy; {{ date('Y') }} - Automated Library Management System. All rights reserved.
            <a href="https://github.com/prabhakar267/library-management-system" target="_blank" rel="noopener" class="link">Fork on Github</a>
        </footer>
    </div>
</x-layouts.app>
