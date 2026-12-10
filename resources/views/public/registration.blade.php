<x-layouts.guest title="Automated Library Management System">
    <x-session-alert />

    <section class="card card-border bg-base-100">
        <form class="card-body" action="{{ route('student-registration-post') }}" method="POST">
            @csrf
            <h1 class="card-title">Student Registration Form</h1>

            <div class="grid gap-x-4 md:grid-cols-2">
                <x-field name="first" label="First Name" placeholder="First Name" />
                <x-field name="last" label="Last Name" placeholder="Last Name" />
            </div>

            <div class="grid gap-x-4 md:grid-cols-3">
                <x-field name="rollnumber" label="Roll number" type="number" placeholder="Roll number" />
                <x-select name="branch" label="Branch" :options="$branch_list->pluck('branch', 'id')" />
                <x-field name="year" label="Year" type="number" placeholder="Year" />
            </div>

            <div class="grid gap-x-4 md:grid-cols-3">
                <div class="md:col-span-2">
                    <x-field name="email" label="Email ID" type="email" placeholder="Email ID" />
                </div>
                <x-select name="category" label="Category" :options="$student_categories_list->pluck('category', 'cat_id')" />
            </div>

            <div class="card-actions mt-2 items-center justify-between">
                <a href="{{ route('account-sign-in') }}" class="link">Go Back!</a>
                <x-button>Register for Library</x-button>
            </div>
        </form>
    </section>
</x-layouts.guest>
