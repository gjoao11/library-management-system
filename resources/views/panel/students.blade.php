<x-layouts.panel title="Automated Library Management System">
    @php($branches = $branch_list->pluck('branch', 'id'))
    @php($categories = $student_categories_list->pluck('category', 'cat_id'))

    <section class="card card-border bg-base-100">
        <form class="card-body" action="{{ route('registered-students') }}" method="GET" x-data>
            <h1 class="card-title">All Students Approved</h1>

            {{-- Trocar um filtro recarrega a lista, como na tela antiga; sem JavaScript, vale o botão. --}}
            <div class="grid gap-x-4 sm:grid-cols-3">
                <x-select name="branch" label="Branch" :options="[0 => 'All Branches'] + $branches->all()" :value="$filters['branch']" x-on:change="$el.form.submit()" />
                <x-select name="category" label="Category" :options="[0 => 'All Categories'] + $categories->all()" :value="$filters['category']" x-on:change="$el.form.submit()" />
                <x-select name="year" label="Year" :options="[0 => 'All Years'] + $student_years->mapWithKeys(fn ($year) => [$year => $year])->all()" :value="$filters['year']" x-on:change="$el.form.submit()" />
            </div>

            <noscript>
                <div class="card-actions mt-2">
                    <x-button>Filter</x-button>
                </div>
            </noscript>
        </form>
    </section>

    <x-table :headers="['ID', 'First Name', 'Last Name', 'Roll Number', 'Branch', 'Category', 'Email ID', 'Books Issued']" empty="No Students for these filters">
        @foreach ($students as $student)
            @php($branch = $branches[$student->branch] ?? '')
            <tr>
                <td>{{ $student->student_id }}</td>
                <td>{{ $student->first_name }}</td>
                <td>{{ $student->last_name }}</td>
                <td>{{ $student->roll_num }}/{{ $branch }}/{{ substr(trim((string) $student->year), 2, 2) }}</td>
                <td>{{ $branch }}</td>
                <td>{{ $categories[$student->category] ?? '' }}</td>
                <td>{{ $student->email_id }}</td>
                <td>{{ $student->books_issued }}</td>
            </tr>
        @endforeach
    </x-table>

    <x-pagination :paginator="$students" />
</x-layouts.panel>
