<x-layouts.panel title="Automated Library Management System">
    @php($branches = $branch_list->pluck('branch', 'id'))
    @php($categories = $student_categories_list->pluck('category', 'cat_id'))

    <x-session-alert key="error" type="error" />
    @error('flag')
        <x-alert type="error">{{ $message }}</x-alert>
    @enderror

    <section class="card card-border bg-base-100">
        <form class="card-body" action="{{ route('students-for-approval') }}" method="GET" x-data>
            <h1 class="card-title">Students waiting for their approval to access Library</h1>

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

    <x-table :headers="['ID', 'First Name', 'Last Name', 'Roll Number', 'Branch', 'Category', 'Approve']" empty="No Students for approval for these filters">
        @foreach ($students as $student)
            @php($branch = $branches[$student->branch] ?? '')
            <tr>
                <td>{{ $student->student_id }}</td>
                <td>{{ $student->first_name }}</td>
                <td>{{ $student->last_name }}</td>
                <td>{{ $student->roll_num }}/{{ $branch }}/{{ substr(trim((string) $student->year), 2, 2) }}</td>
                <td>{{ $branch }}</td>
                <td>{{ $categories[$student->category] ?? '' }}</td>
                <td>
                    {{-- O primeiro envio trava os dois botões; ao voltar pelo histórico (bfcache), o pageshow os reabilita. --}}
                    <div class="flex gap-2" x-data="{ sending: false }" x-on:pageshow.window="if ($event.persisted) sending = false">
                        <form action="{{ route('student.update', $student->student_id) }}" method="POST" x-on:submit="sending ? $event.preventDefault() : sending = true">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="flag" value="1">
                            <x-button variant="success" x-bind:disabled="sending">Approve</x-button>
                        </form>
                        <form action="{{ route('student.update', $student->student_id) }}" method="POST" x-on:submit="sending ? $event.preventDefault() : sending = true">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="flag" value="0">
                            <x-button variant="error" x-bind:disabled="sending">Reject</x-button>
                        </form>
                    </div>
                </td>
            </tr>
        @endforeach
    </x-table>

    <x-pagination :paginator="$students" />
</x-layouts.panel>
