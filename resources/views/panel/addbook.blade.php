<x-layouts.panel title="Automated Library Management System">
    <section class="card card-border bg-base-100 max-w-2xl">
        <form class="card-body" action="{{ route('books.store') }}" method="POST">
            @csrf
            <h1 class="card-title">Add Books</h1>

            {{-- Só aparece se o POST chegar sem nenhum campo do livro (requisição forjada). --}}
            @error('book')
                <x-alert type="error">{{ $message }}</x-alert>
            @enderror

            <x-field name="book[title]" label="Title Of Book" placeholder="Enter the title of the book here..." />
            <x-field name="book[author]" label="Author Name" placeholder="Enter the name of author for the book here..." />

            <div class="fieldset">
                <label class="fieldset-legend" for="book-description">Description of Book</label>
                <textarea
                    id="book-description"
                    name="book[description]"
                    rows="5"
                    placeholder="Enter few lines about the book here"
                    @class(['textarea w-full', 'textarea-error' => $errors->has('book.description')])
                    @error('book.description') aria-invalid="true" aria-describedby="book-description-error" @enderror
                >{{ old('book.description') }}</textarea>
                @error('book.description')
                    <p id="book-description-error" class="text-error">{{ $message }}</p>
                @enderror
            </div>

            <x-select name="book[category]" label="Category" :options="$categories_list->pluck('category', 'id')" />
            <x-field name="book[number]" label="Number of issues" type="number" min="1" placeholder="How many issues are there?" />

            <div class="card-actions mt-2">
                <x-button>Add Books</x-button>
            </div>
        </form>
    </section>
</x-layouts.panel>
