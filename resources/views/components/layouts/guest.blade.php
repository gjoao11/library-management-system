@props(['title' => null])

<x-layouts.app :title="$title">
    <div class="flex min-h-screen flex-col">
        <header class="navbar bg-base-100 border-b border-base-300">
            <a href="{{ route('home') }}" class="btn btn-ghost text-lg">ALMS</a>
        </header>

        <main class="mx-auto w-full max-w-4xl flex-1 space-y-4 p-4">
            {{ $slot }}
        </main>

        <x-footer class="mx-auto w-full max-w-4xl" />
    </div>
</x-layouts.app>
