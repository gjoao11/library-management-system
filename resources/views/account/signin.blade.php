<x-layouts.guest title="Automated Library Management System">
    {{-- Aqui a mensagem global é sempre a de credencial inválida. --}}
    <x-session-alert type="error" />

    <div class="grid gap-4 md:grid-cols-2">
        <section class="card card-border bg-base-100">
            <form class="card-body" action="{{ route('account-sign-in-post') }}" method="POST">
                @csrf
                <h1 class="card-title">Librarian / Admin Sign In</h1>

                <x-field name="username" label="Username" placeholder="Username" autofocus />
                <x-field name="password" label="Password" type="password" placeholder="Password" />

                <label class="label mt-2">
                    <input type="checkbox" name="remember" id="remember" class="checkbox checkbox-sm">
                    Remember me
                </label>

                <div class="card-actions mt-2 items-center justify-between">
                    <p class="text-sm">New librarian? Ask the administrator for an account.</p>
                    <x-button>Login</x-button>
                </div>
            </form>
        </section>

        <section class="card card-border bg-base-100">
            <div class="card-body">
                <h2 class="card-title">Student Section</h2>
                <ul class="space-y-2">
                    <li><a href="{{ route('student-registration') }}" class="link font-semibold">Student Registration Form</a></li>
                    <li><a href="{{ route('search-book') }}" class="link font-semibold">Search Book</a></li>
                </ul>
            </div>
        </section>
    </div>
</x-layouts.guest>
