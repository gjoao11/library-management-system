<x-layouts.guest title="Automated Library Management System">
    <section class="card card-border bg-base-100">
        <form class="card-body" action="{{ route('search-book') }}" method="GET">
            {{-- Título igual ao da tela antiga, que repetia o do cadastro de estudante. --}}
            <h1 class="card-title">Student Registration Form</h1>

            <div class="fieldset">
                <label class="fieldset-legend" for="search">Name or author of the book</label>
                <textarea id="search" name="search" rows="2" class="textarea w-full">{{ $search }}</textarea>
            </div>

            <div class="card-actions mt-2">
                <x-button>Search Book</x-button>
            </div>
        </form>
    </section>

    @if ($books)
        @php($categories = $categories_list->pluck('category', 'id'))

        <x-table :headers="['Book ID', 'Book Title', 'Author', 'Description', 'Category', 'Status']" empty="No such books found in library">
            @foreach ($books as $book)
                <tr>
                    <td>{{ $book->book_id }}</td>
                    <td>{{ $book->title }}</td>
                    <td>{{ $book->author }}</td>
                    <td>{{ $book->description }}</td>
                    <td>{{ $categories[$book->category_id] ?? '' }}</td>
                    <td>
                        @if ($book->availability)
                            <span class="badge badge-success">Available</span>
                        @else
                            <span class="badge badge-error">Not Available</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :paginator="$books" />
    @endif
</x-layouts.guest>
