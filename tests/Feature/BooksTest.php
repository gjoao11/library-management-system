<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\Branch;
use App\Models\Logs;
use App\Models\Student;
use App\Models\StudentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Caracterização do /books; no T1 'avaliable'/'avaliability' viraram 'available'/'availability'.
class BooksTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_books_page_lists_books_with_copy_counts(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $category = BookCategory::factory()->create(['category' => 'Romance']);
        $book = Book::factory()->create(['title' => 'Iracema', 'author' => 'Alencar', 'description' => 'Lenda do Ceará', 'category_id' => $category->id]);
        BookCopy::factory()->count(2)->create(['book_id' => $book->book_id]);
        BookCopy::factory()->unavailable()->create(['book_id' => $book->book_id]);

        $this->get('/all-books')
            ->assertOk()
            ->assertSee('<title>Automated Library Management System</title>', false)
            ->assertSeeInOrder(['href="'.route('all-books').'"', 'class="menu-active"', 'All Books in Library'], false)
            ->assertSee('Books available to Students')
            ->assertSeeInOrder(['ID', 'Book Title', 'Author', 'Description', 'Category', 'Available', 'Total'])
            ->assertSeeInOrder([
                '<td>'.$book->book_id.'</td>', '<td>Iracema</td>', '<td>Alencar</td>', '<td>Lenda do Ceará</td>', '<td>Romance</td>',
                '<span class="badge badge-success">2</span>', '<span class="badge badge-neutral">3</span>',
            ], false)
            ->assertDontSee('script.addbook.js', false)
            ->assertDontSee('allbooks_show', false)
            ->assertDontSee('static/scripts/jquery', false);
    }

    public function test_all_books_page_runs_the_same_queries_whatever_the_number_of_books(): void
    {
        // Antes do T1 eram 1 + 2 consultas por livro; os contadores vêm na consulta dos livros.
        $this->withoutVite();
        $this->actingAsLibrarian();
        $category = BookCategory::factory()->create();
        $queries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/all-books')->assertOk();

            return count(DB::getQueryLog());
        };

        $book = Book::factory()->create(['category_id' => $category->id]);
        BookCopy::factory()->count(2)->create(['book_id' => $book->book_id]);
        $withOneBook = $queries();

        foreach (Book::factory()->count(4)->create(['category_id' => $category->id]) as $book) {
            BookCopy::factory()->count(2)->create(['book_id' => $book->book_id]);
        }

        $this->assertSame($withOneBook, $queries());
    }

    public function test_all_books_page_filters_by_category(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        BookCategory::factory()->create(['category' => 'Computacao']);
        $romance = BookCategory::factory()->create(['category' => 'Romance']);
        $inCategory = Book::factory()->create(['title' => 'Iracema', 'category_id' => $romance->id]);
        Book::factory()->create(['title' => 'Algoritmos']);

        $this->get('/all-books?category_id='.$romance->id)
            ->assertOk()
            ->assertSee('<option value="'.$romance->id.'" selected>', false)
            ->assertSee('<td>'.$inCategory->book_id.'</td>', false)
            ->assertSee('Iracema')
            ->assertDontSee('Algoritmos');
    }

    public function test_all_books_page_starts_with_the_first_category(): void
    {
        // Como o select da tela antiga, que não tinha opção vazia e carregava a primeira categoria.
        $this->withoutVite();
        $this->actingAsLibrarian();
        $computacao = BookCategory::factory()->create(['category' => 'Computacao']);
        $romance = BookCategory::factory()->create(['category' => 'Romance']);
        Book::factory()->create(['title' => 'Algoritmos', 'category_id' => $computacao->id]);
        Book::factory()->create(['title' => 'Iracema', 'category_id' => $romance->id]);

        foreach (['/all-books', '/all-books?category_id='] as $uri) {
            $this->get($uri)
                ->assertOk()
                ->assertSee('action="'.route('all-books').'" method="GET" x-data', false)
                ->assertSeeInOrder([
                    'Category', 'name="category_id"', 'x-on:change="$el.form.submit()"',
                    '<option value="'.$computacao->id.'" selected>Computacao</option>', '<option value="'.$romance->id.'" >Romance</option>',
                ], false)
                ->assertSee('Algoritmos')
                ->assertDontSee('Iracema');
        }
    }

    public function test_all_books_page_with_malformed_or_unknown_category_uses_the_first(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $computacao = BookCategory::factory()->create(['category' => 'Computacao']);
        $romance = BookCategory::factory()->create(['category' => 'Romance']);
        Book::factory()->create(['title' => 'Algoritmos', 'category_id' => $computacao->id]);
        Book::factory()->create(['title' => 'Iracema', 'category_id' => $romance->id]);

        foreach (['category_id[]='.$romance->id, 'category_id=999', 'category_id=abc', 'category_id='.$romance->id.'abc'] as $query) {
            $this->get('/all-books?'.$query)
                ->assertOk()
                ->assertSee('<option value="'.$computacao->id.'" selected>', false)
                ->assertSee('Algoritmos')
                ->assertDontSee('Iracema');
        }
    }

    public function test_all_books_page_without_books_in_the_category_shows_the_empty_message(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $empty = BookCategory::factory()->create(['category' => 'Poesia']);
        Book::factory()->create(['title' => 'Iracema']);

        $this->get('/all-books?category_id='.$empty->id)
            ->assertOk()
            ->assertSee('No Books in this category')
            ->assertDontSee('Iracema');
    }

    public function test_all_books_page_without_categories_shows_the_empty_message(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();

        $this->get('/all-books')
            ->assertOk()
            ->assertSee('name="category_id"', false)
            ->assertDontSee('<option', false)
            ->assertSee('No Books in this category');
    }

    public function test_all_books_page_is_paginated_keeping_the_category(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        BookCategory::factory()->create(['category' => 'Computacao']);
        $romance = BookCategory::factory()->create(['category' => 'Romance']);
        $books = Book::factory()->count(21)->create(['category_id' => $romance->id]);
        $last = $books->last();

        $this->get('/all-books?category_id='.$romance->id)
            ->assertOk()
            ->assertSee('<td>'.$books[19]->book_id.'</td>', false)
            ->assertDontSee('<td>'.$last->book_id.'</td>', false)
            ->assertSee('/all-books?category_id='.$romance->id.'&amp;page=2', false);

        $this->get('/all-books?category_id='.$romance->id.'&page=2')
            ->assertOk()
            ->assertSee('<option value="'.$romance->id.'" selected>', false)
            ->assertSee('<td>'.$last->book_id.'</td>', false)
            ->assertDontSee('<td>'.$books[0]->book_id.'</td>', false);
    }

    public function test_home_book_search_finds_title_or_author_with_availability(): void
    {
        // C11: a busca da página inicial monta a tabela no servidor, no lugar do JSON do GET /books/{termo}.
        $this->withoutVite();
        $this->actingAsLibrarian();
        $available = Book::factory()->create(['title' => 'Refatoracao', 'author' => 'Martin Fowler']);
        BookCopy::factory()->create(['book_id' => $available->book_id]);

        $lent = Book::factory()->create(['title' => 'Outro livro', 'author' => 'Fowler Junior']);
        BookCopy::factory()->unavailable()->create(['book_id' => $lent->book_id]);

        Book::factory()->create(['title' => 'Sem relacao', 'author' => 'Ninguem']);

        $this->get('/?book=fowler')
            ->assertOk()
            ->assertSeeInOrder([
                '<td>Refatoracao</td>', 'badge-success', 'Available',
                '<td>Outro livro</td>', 'badge-error', 'Not Available',
            ], false)
            ->assertDontSee('Sem relacao');
    }

    public static function searchTermsWithSpecialCharacters(): array
    {
        return [
            'cerquilha' => ['Programando em C#', 'C#'],
            'interrogação' => ['Por quê?', 'quê?'],
            'barra' => ['Entrada/Saída', 'Entrada/Saída'],
        ];
    }

    /**
     * A12: o front passou a codificar o termo com encodeURIComponent. Antes, "C#"
     * buscava "C" e "quê?" buscava "quê". Desde o C11 o termo vai na query string.
     */
    #[DataProvider('searchTermsWithSpecialCharacters')]
    public function test_home_book_search_finds_terms_with_special_characters(string $title, string $term): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        Book::factory()->create(['title' => $title]);
        Book::factory()->create(['title' => 'Sem relacao']);

        $this->get('/?book='.rawurlencode($term))
            ->assertOk()
            ->assertSee('<td>'.e($title).'</td>', false)
            ->assertDontSee('Sem relacao');
    }

    public function test_book_search_and_copy_details_json_routes_are_gone(): void
    {
        // C11: GET /books/{termo} e GET /books/{id}/edit saíram; a página inicial monta tudo no servidor.
        $this->actingAsLibrarian();
        Book::factory()->create(['title' => 'Livro/edit']);
        $copy = BookCopy::factory()->create();

        $this->ajax()->get('/books/fowler')->assertNotFound();
        $this->ajax()->get('/books/'.rawurlencode('Livro/edit'))->assertNotFound();
        $this->ajax()->get("/books/{$copy->issue_id}/edit")->assertNotFound();
    }

    // C5: o cadastro deixou de mandar o JSON em "add_book_data" por AJAX; agora é formulário POST.
    private function bookForm(array $book): array
    {
        return ['book' => $book + [
            'title' => 'Livro', 'author' => 'Autor', 'description' => 'Desc',
            'category' => BookCategory::factory()->create()->id, 'number' => 1,
        ]];
    }

    public function test_store_creates_book_and_its_copies(): void
    {
        $user = $this->actingAsLibrarian();

        $this->post('/books', $this->bookForm([
            'title' => 'Codigo Limpo',
            'author' => 'Robert C. Martin',
            'description' => 'Habilidades praticas',
            'number' => 3,
        ]))->assertRedirect('/add-books')
            ->assertSessionHas('global', 'Books Added successfully to Database');

        $book = Book::where('title', 'Codigo Limpo')->firstOrFail();
        $this->assertSame($user->id, $book->added_by);
        $this->assertSame(3, BookCopy::where('book_id', $book->book_id)->where('available_status', 1)->count());
    }

    public function test_store_requires_a_signed_in_librarian(): void
    {
        // Até o T1 só o modo estrito do MySQL barrava o visitante (500, added_by nulo).
        $this->post('/books', $this->bookForm([]))->assertRedirect('/sign-in');
        $this->ajax()->post('/books', $this->bookForm([]))->assertUnauthorized();

        $this->assertDatabaseCount('books', 0);
    }

    public static function missingNumberOfCopies(): array
    {
        return [
            'vazio' => [null, 'The number of issues field is required.'],
            'zero' => [0, 'The number of issues field must be at least 1.'],
            'negativo' => [-1, 'The number of issues field must be at least 1.'],
            'não inteiro' => ['1.5', 'The number of issues field must be an integer.'],
        ];
    }

    #[DataProvider('missingNumberOfCopies')]
    public function test_store_requires_at_least_one_copy(int|string|null $number, string $message): void
    {
        // A13, mudança de propósito: antes o livro entrava sem exemplares e sem aviso.
        $this->withoutVite();
        $this->actingAsLibrarian();

        $this->followingRedirects()
            ->post('/books', $this->bookForm(['title' => 'Sem exemplares', 'number' => $number]))
            ->assertOk()
            ->assertSee('<p id="book-number-error" class="text-error">'.$message.'</p>', false)
            ->assertSee('value="Sem exemplares"', false);

        $this->assertDatabaseCount('books', 0);
    }

    public function test_store_with_incomplete_data_shows_the_error_under_the_field(): void
    {
        // Antes, o insert falhava no banco e a resposta era 500.
        $this->actingAsLibrarian();

        $this->post('/books', $this->bookForm(['title' => '']))
            ->assertRedirect('/add-books')
            ->assertSessionHasErrors(['book.title' => 'The title field is required.']);

        $this->assertDatabaseCount('books', 0);
    }

    public function test_store_with_blank_text_fields_is_rejected(): void
    {
        // Antes do T1 o legado gravava título, autor e descrição só com espaços.
        $this->withoutVite();
        $this->actingAsLibrarian();

        $this->followingRedirects()
            ->post('/books', $this->bookForm(['title' => '   ', 'author' => '  ', 'description' => ' ']))
            ->assertOk()
            ->assertSee('<p id="book-title-error" class="text-error">The title field is required.</p>', false)
            ->assertSee('<p id="book-author-error" class="text-error">The author field is required.</p>', false)
            ->assertSee('<p id="book-description-error" class="text-error">The description field is required.</p>', false);

        $this->assertDatabaseCount('books', 0);
    }

    public function test_store_with_unknown_category_is_rejected(): void
    {
        $this->actingAsLibrarian();

        $this->post('/books', $this->bookForm(['category' => 999]))
            ->assertRedirect('/add-books')
            ->assertSessionHasErrors(['book.category' => 'The selected category is invalid.']);

        $this->assertDatabaseCount('books', 0);
    }

    public function test_store_without_book_data_is_rejected(): void
    {
        $this->actingAsLibrarian();

        $this->post('/books', [])
            ->assertRedirect('/add-books')
            ->assertSessionHasErrors('book');

        $this->withoutVite();
        $this->followingRedirects()
            ->post('/books', [])
            ->assertOk()
            ->assertSee('class="alert alert-error"', false)
            ->assertSee('The book data field is required.');

        $this->assertDatabaseCount('books', 0);
    }

    public function test_add_books_page_uses_the_panel_layout_with_the_same_fields_and_texts(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $category = BookCategory::factory()->create(['category' => 'Romance']);

        $this->get('/add-books')
            ->assertOk()
            ->assertSee('<title>Automated Library Management System</title>', false)
            ->assertSeeInOrder(['href="'.route('add-books').'"', 'class="menu-active"', 'Add Books'], false)
            ->assertSee('action="'.route('books.store').'" method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSeeInOrder([
                'Title Of Book', 'name="book[title]"', 'placeholder="Enter the title of the book here..."',
                'Author Name', 'name="book[author]"', 'placeholder="Enter the name of author for the book here..."',
                'Description of Book', 'name="book[description]"', 'placeholder="Enter few lines about the book here"',
                'Category', 'name="book[category]"', '<option value="'.$category->id.'"', '>Romance</option>',
                'Number of issues', 'type="number"', 'name="book[number]"', 'min="1"', 'placeholder="How many issues are there?"',
            ], false)
            ->assertSee('>Add Books</button>', false)
            ->assertDontSee('script.addbook.js', false)
            ->assertDontSee('static/scripts/jquery', false)
            ->assertDontSee('role="alert"', false);
    }

    public function test_added_book_shows_the_success_alert_on_the_form(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();

        $this->followingRedirects()
            ->post('/books', $this->bookForm(['title' => 'Iracema']))
            ->assertOk()
            ->assertSee('class="alert alert-success"', false)
            ->assertSee('Books Added successfully to Database')
            ->assertDontSee('value="Iracema"', false);
    }

    public function test_typed_values_come_back_after_an_error(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $categories = BookCategory::factory()->count(2)->create();

        $html = $this->followingRedirects()
            ->post('/books', ['book' => [
                'title' => 'Iracema', 'author' => '', 'description' => 'Lenda do Ceará',
                'category' => $categories[1]->id, 'number' => 2,
            ]])
            ->assertOk()
            ->assertSee('value="Iracema"', false)
            ->assertSee('>Lenda do Ceará</textarea>', false)
            ->assertSee('<option value="'.$categories[1]->id.'" selected>', false)
            ->assertSee('value="2"', false)
            ->assertSee('<p id="book-author-error" class="text-error">The author field is required.</p>', false)
            ->getContent();

        $this->assertStringNotContainsString('book-title-error', $html);
    }

    public function test_home_copy_search_shows_available_copy(): void
    {
        // C11: os detalhes do exemplar saem em /?issue=..., no lugar do JSON do GET /books/{id}/edit.
        $this->withoutVite();
        $category = BookCategory::factory()->create(['category' => 'Computacao']);
        $book = Book::factory()->create(['title' => 'Iracema', 'author' => 'Alencar', 'category_id' => $category->id]);
        $issue = BookCopy::factory()->create(['book_id' => $book->book_id]);

        $this->actingAsLibrarian();

        $this->get("/?issue={$issue->issue_id}")
            ->assertOk()
            ->assertSeeInOrder([
                'Book Details',
                'Book Name</dt>', '<dd>Iracema</dd>',
                'Author</dt>', '<dd>Alencar</dd>',
                'Book Category</dt>', '<dd>Computacao</dd>',
                'Available Status</dt>', '<dd>true</dd>',
                'Date of addition</dt>',
            ], false)
            ->assertDontSee('Student Details');
    }

    public function test_home_copy_search_shows_student_holding_a_lent_copy(): void
    {
        $student = Student::factory()->create([
            'first_name' => 'Ana',
            'last_name' => 'Souza',
            'roll_num' => '1001',
            'year' => 2024,
            'branch' => Branch::factory()->create(['id' => 1, 'branch' => 'ADS'])->id,
            'category' => StudentCategory::factory()->create(['category' => 'Graduacao'])->cat_id,
        ]);
        $log = Logs::factory()->create(['student_id' => $student->student_id]);

        $this->withoutVite();
        $this->actingAsLibrarian();

        $this->get("/?issue={$log->book_issue_id}")
            ->assertOk()
            ->assertSeeInOrder([
                'Available Status</dt>', '<dd>false</dd>',
                'Student Details',
                'Student ID</dt>', '<dd>'.$student->student_id.'</dd>',
                'Student Name</dt>', '<dd>Ana Souza</dd>',
                'Student Category</dt>', '<dd>Graduacao</dd>',
                'Roll Number</dt>', '<dd>1001/ADS/24</dd>',
            ], false)
            ->assertDontSee($student->email_id);
    }

    public function test_home_copy_search_with_unknown_copy_shows_the_message(): void
    {
        // Até o T1 era 500 (exceção genérica); era 404 em JSON até o C11 e agora é um alerta no módulo.
        $this->withoutVite();
        $this->actingAsLibrarian();

        $this->get('/?issue=999')
            ->assertOk()
            ->assertSeeInOrder(['Enter Book ID', 'alert-error', 'Invalid Book ID', 'Enter Student ID'], false)
            ->assertDontSee('Book Details');
    }

    public function test_unused_resource_routes_are_gone(): void
    {
        // create, update e destroy eram métodos vazios que respondiam 200; eram 405 até o C11 tirar o GET /books/{termo}.
        $this->actingAsLibrarian();
        $book = Book::factory()->create();

        $this->ajax()->put("/books/{$book->book_id}")->assertNotFound();
        $this->ajax()->delete("/books/{$book->book_id}")->assertNotFound();
    }
}
