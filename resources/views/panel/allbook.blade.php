<x-layouts.panel title="Automated Library Management System">
    <section class="card card-border bg-base-100">
        <form class="card-body" action="{{ route('all-books') }}" method="GET" x-data>
            <h1 class="card-title">Books available to Students</h1>

            {{-- Trocar a categoria recarrega a lista, como na tela antiga; sem JavaScript, vale o botão. --}}
            <x-select name="category_id" label="Category" :options="$categories_list->pluck('category', 'id')" :value="$category?->id" class="max-w-xs" x-on:change="$el.form.submit()" />

            <noscript>
                <div class="card-actions mt-2">
                    <x-button>Filter</x-button>
                </div>
            </noscript>
        </form>
    </section>

    @php($categories = $categories_list->pluck('category', 'id'))

    <x-table :headers="['ID', 'Book Title', 'Author', 'Description', 'Category', 'Available', 'Total']" empty="No Books in this category">
        @foreach ($books as $book)
            <tr>
                <td>{{ $book->book_id }}</td>
                <td>{{ $book->title }}</td>
                <td>{{ $book->author }}</td>
                <td>{{ $book->description }}</td>
                <td>{{ $categories[$book->category_id] ?? '' }}</td>
                <td><span class="badge badge-success">{{ $book->available }}</span></td>
                <td><span class="badge badge-neutral">{{ $book->total_books }}</span></td>
            </tr>
        @endforeach
    </x-table>

    <x-pagination :paginator="$books" />
</x-layouts.panel>
