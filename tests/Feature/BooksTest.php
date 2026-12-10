<?php

namespace Tests\Feature;

use App\Models\Books;
use App\Models\Branch;
use App\Models\Categories;
use App\Models\Issue;
use App\Models\Logs;
use App\Models\Student;
use App\Models\StudentCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Caracterização do /books; no T1 'avaliable'/'avaliability' viraram 'available'/'availability'.
class BooksTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_books_with_copy_counts(): void
    {
        $book = Books::factory()->create();
        Issue::factory()->count(2)->create(['book_id' => $book->book_id]);
        Issue::factory()->unavailable()->create(['book_id' => $book->book_id]);

        $this->ajax()->get('/books')
            ->assertOk()
            ->assertExactJson([[
                'book_id' => $book->book_id,
                'title' => $book->title,
                'author' => $book->author,
                'description' => $book->description,
                'category_id' => $book->category_id,
                'total_books' => 3,
                'available' => 2,
            ]]);
    }

    public function test_index_runs_a_single_query_whatever_the_number_of_books(): void
    {
        // Antes do T1 eram 1 + 2 consultas por livro (dois count por livro).
        foreach (Books::factory()->count(5)->create() as $book) {
            Issue::factory()->count(2)->create(['book_id' => $book->book_id]);
        }

        DB::enableQueryLog();
        $this->ajax()->get('/books')->assertOk()->assertJsonCount(5);

        $this->assertCount(1, DB::getQueryLog());
    }

    public function test_index_filters_by_category(): void
    {
        $category = Categories::factory()->create();
        $inCategory = Books::factory()->create(['category_id' => $category->id]);
        Books::factory()->create();

        $this->ajax()->get('/books?category_id='.$category->id)
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.book_id', $inCategory->book_id);
    }

    public function test_index_ignores_empty_category_filter(): void
    {
        // No 4.2, Input::has() era falso para string vazia. O equivalente
        // hoje é filled(), não has(): com has() a lista viria vazia.
        Books::factory()->count(2)->create();

        $this->ajax()->get('/books?category_id=')
            ->assertOk()
            ->assertJsonCount(2);
    }

    public function test_show_searches_title_or_author_and_reports_availability(): void
    {
        $available = Books::factory()->create(['title' => 'Refatoracao', 'author' => 'Martin Fowler']);
        Issue::factory()->create(['book_id' => $available->book_id]);

        $lent = Books::factory()->create(['title' => 'Outro livro', 'author' => 'Fowler Junior']);
        Issue::factory()->unavailable()->create(['book_id' => $lent->book_id]);

        Books::factory()->create(['title' => 'Sem relacao', 'author' => 'Ninguem']);

        $this->ajax()->get('/books/fowler')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.title', 'Refatoracao')
            ->assertJsonPath('0.availability', true)
            ->assertJsonPath('1.title', 'Outro livro')
            ->assertJsonPath('1.availability', false);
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
     * buscava "C" e "quê?" buscava "quê". A barra precisa que a rota aceite "/".
     */
    #[DataProvider('searchTermsWithSpecialCharacters')]
    public function test_show_finds_terms_with_special_characters(string $title, string $term): void
    {
        Books::factory()->create(['title' => $title]);
        Books::factory()->create(['title' => 'Sem relacao']);

        $this->ajax()->get('/books/'.rawurlencode($term))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', $title);
    }

    public function test_search_term_ending_in_edit_is_not_taken_for_copy_details(): void
    {
        // O edit só aceita id numérico; o resto é termo de busca.
        Books::factory()->create(['title' => 'Livro/edit']);

        $this->ajax()->get('/books/'.rawurlencode('Livro/edit'))
            ->assertOk()
            ->assertJsonPath('0.title', 'Livro/edit');
    }

    public function test_store_creates_book_and_its_copies(): void
    {
        $user = $this->actingAsLibrarian();
        $category = Categories::factory()->create();

        $this->ajax()->post('/books', [
            'add_book_data' => json_encode([
                'title' => 'Codigo Limpo',
                'author' => 'Robert C. Martin',
                'description' => 'Habilidades praticas',
                'category' => $category->id,
                'number' => 3,
            ]),
        ])->assertOk()->assertSeeText('Books Added successfully to Database');

        $book = Books::where('title', 'Codigo Limpo')->firstOrFail();
        $this->assertSame($user->id, $book->added_by);
        $this->assertSame(3, Issue::where('book_id', $book->book_id)->where('available_status', 1)->count());
    }

    public function test_store_requires_a_signed_in_librarian(): void
    {
        // Até o T1 só o modo estrito do MySQL barrava o visitante (500, added_by nulo).
        $category = Categories::factory()->create();

        $this->ajax()->post('/books', [
            'add_book_data' => json_encode([
                'title' => 'Livro', 'author' => 'Autor', 'description' => 'Desc',
                'category' => $category->id, 'number' => 1,
            ]),
        ])->assertUnauthorized();

        $this->assertDatabaseCount('books', 0);
    }

    public static function missingNumberOfCopies(): array
    {
        return [
            'vazio (NaN vira null no JSON)' => [null, 'The number of issues field is required.'],
            'zero' => [0, 'The number of issues field must be at least 1.'],
        ];
    }

    #[DataProvider('missingNumberOfCopies')]
    public function test_store_requires_at_least_one_copy(?int $number, string $message): void
    {
        // A13, mudança de propósito: antes o livro entrava sem exemplares e sem aviso.
        $this->actingAsLibrarian();
        $category = Categories::factory()->create();

        $this->ajax()->post('/books', [
            'add_book_data' => json_encode([
                'title' => 'Sem exemplares', 'author' => 'Autor', 'description' => 'Desc',
                'category' => $category->id, 'number' => $number,
            ]),
        ])->assertUnprocessable()
            ->assertJsonPath('message', $message);

        $this->assertDatabaseCount('books', 0);
    }

    public function test_store_with_incomplete_data_returns_422_with_message(): void
    {
        // Antes, o insert falhava no banco e a resposta era 500.
        $this->actingAsLibrarian();
        $category = Categories::factory()->create();

        $this->ajax()->post('/books', [
            'add_book_data' => json_encode([
                'title' => '', 'author' => 'Autor', 'description' => 'Desc',
                'category' => $category->id, 'number' => 1,
            ]),
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'The title field is required.');

        $this->assertDatabaseCount('books', 0);
    }

    public function test_store_with_negative_number_of_copies_returns_422(): void
    {
        // Antes do T1 o legado cadastrava o livro sem exemplares.
        $this->actingAsLibrarian();
        $category = Categories::factory()->create();

        $this->ajax()->post('/books', [
            'add_book_data' => json_encode([
                'title' => 'Livro', 'author' => 'Autor', 'description' => 'Desc',
                'category' => $category->id, 'number' => -1,
            ]),
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'The number of issues field must be at least 1.');

        $this->assertDatabaseCount('books', 0);
    }

    public function test_store_with_blank_text_fields_returns_422(): void
    {
        // Antes do T1 o legado gravava título, autor e descrição só com espaços.
        $this->actingAsLibrarian();
        $category = Categories::factory()->create();

        $this->ajax()->post('/books', [
            'add_book_data' => json_encode([
                'title' => '   ', 'author' => '  ', 'description' => ' ',
                'category' => $category->id, 'number' => 1,
            ]),
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'The title field is required. (and 2 more errors)');

        $this->assertDatabaseCount('books', 0);
    }

    public function test_store_with_unknown_category_returns_422(): void
    {
        $this->actingAsLibrarian();

        $this->ajax()->post('/books', [
            'add_book_data' => json_encode([
                'title' => 'Livro', 'author' => 'Autor', 'description' => 'Desc',
                'category' => 999, 'number' => 1,
            ]),
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'The selected category is invalid.');

        $this->assertDatabaseCount('books', 0);
    }

    public function test_store_without_book_data_returns_422(): void
    {
        $this->actingAsLibrarian();

        $this->ajax()->post('/books', ['add_book_data' => 'not json'])
            ->assertUnprocessable();

        $this->assertDatabaseCount('books', 0);
    }

    public function test_edit_shows_available_copy(): void
    {
        $category = Categories::factory()->create(['category' => 'Computacao']);
        $book = Books::factory()->create(['category_id' => $category->id]);
        $issue = Issue::factory()->create(['book_id' => $book->book_id]);

        $this->actingAsLibrarian();

        $this->ajax()->get("/books/{$issue->issue_id}/edit")
            ->assertOk()
            ->assertJsonPath('issue_id', $issue->issue_id)
            ->assertJsonPath('book_name', $book->title)
            ->assertJsonPath('author', $book->author)
            ->assertJsonPath('category', 'Computacao')
            ->assertJsonPath('available_status', true)
            ->assertJsonMissingPath('student');
    }

    public function test_edit_shows_student_holding_a_lent_copy(): void
    {
        $student = Student::factory()->create([
            'roll_num' => '1001',
            'year' => 2024,
            'branch' => Branch::factory()->create(['branch' => 'ADS'])->id,
            'category' => StudentCategories::factory()->create(['category' => 'Graduacao'])->cat_id,
        ]);
        $log = Logs::factory()->create(['student_id' => $student->student_id]);

        $this->actingAsLibrarian();

        $this->ajax()->get("/books/{$log->book_issue_id}/edit")
            ->assertOk()
            ->assertJsonPath('available_status', false)
            ->assertJsonPath('student.student_id', $student->student_id)
            ->assertJsonPath('student.roll_num', '1001/ADS/24')
            ->assertJsonPath('student.category', 'Graduacao')
            ->assertJsonMissingPath('student.email_id');
    }

    public function test_edit_with_unknown_copy_returns_404_with_message(): void
    {
        // Até o T1 era 500 (exceção genérica); a mensagem continua igual.
        $this->actingAsLibrarian();

        $this->ajax()->get('/books/999/edit')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Invalid Book ID']);
    }

    public function test_unused_resource_routes_are_gone(): void
    {
        // create, update e destroy eram métodos vazios que respondiam 200.
        $this->actingAsLibrarian();
        $book = Books::factory()->create();

        $this->ajax()->put("/books/{$book->book_id}")->assertMethodNotAllowed();
        $this->ajax()->delete("/books/{$book->book_id}")->assertMethodNotAllowed();
    }
}
