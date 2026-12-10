<x-layouts.panel title="Automated Library Management System">
    <section class="card card-border bg-base-100 max-w-md">
        <form class="card-body" action="{{ route('account-create-post') }}" method="POST">
            @csrf
            <h1 class="card-title">New librarian account</h1>

            <x-field name="username" label="Username" placeholder="Username" />
            <x-field name="password" label="Password" type="password" placeholder="Password" />
            <x-field name="password_again" label="Confirm Password" type="password" placeholder="Confirm Password" />

            <div class="card-actions mt-2 items-center justify-between">
                <a href="{{ route('home') }}" class="link">Back to the panel</a>
                <x-button>Create Account</x-button>
            </div>
        </form>
    </section>
</x-layouts.panel>
