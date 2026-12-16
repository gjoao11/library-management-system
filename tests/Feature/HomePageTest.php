<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// C11: a página inicial monta as três buscas no servidor, no lugar do script.mainpage.js.
class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    // Os módulos que o servidor deixa escondidos; sem nenhum aberto, os três.
    private function hiddenModules(string $html): int
    {
        return substr_count($html, 'style="display: none"');
    }

    public function test_home_page_uses_the_new_layout_with_the_same_texts(): void
    {
        $this->actingAsLibrarian();

        $html = $this->get('/')
            ->assertOk()
            ->assertSee('<title>Automated Library Management System</title>', false)
            ->assertSeeInOrder(['href="'.route('home').'"', 'class="menu-active"', 'Home'], false)
            ->assertSee('<h1 class="card-title">Automated Library Management System</h1>', false)
            ->assertSeeInOrder([
                'href="'.route('home', ['book' => '']).'"', '<svg', 'Find Book',
                'href="'.route('home', ['issue' => '']).'"', '<svg', 'Find Book Issue',
                'href="'.route('home', ['student' => '']).'"', '<svg', 'Find Student',
            ], false)
            ->assertSee('x-data="{ open: null }"', false)
            ->assertSeeInOrder([
                'Name or author<br>of the book', '<textarea id="home-book" name="book" rows="2"', '>Submit</button>',
                'Enter Book ID', 'type="number"', 'name="issue"', '>Submit</button>',
                'Enter Student ID', 'type="text"', 'name="student"', '>Submit</button>',
            ], false)
            ->assertDontSee('<table', false)
            ->assertDontSee('alert-error', false)
            ->assertDontSee('script.mainpage.js', false)
            ->assertDontSee('static/scripts/jquery', false)
            ->assertDontSee('type="text/template"', false)
            ->getContent();

        $this->assertSame(3, $this->hiddenModules($html));
        $this->assertSame(3, substr_count($html, 'action="'.route('home').'" method="GET"'));
    }

    public static function modules(): array
    {
        return [
            'Find Book' => ['book', 'home-book'],
            'Find Book Issue' => ['issue', 'home-issue'],
            'Find Student' => ['student', 'home-student'],
        ];
    }

    #[DataProvider('modules')]
    public function test_each_box_opens_its_module_without_javascript(string $module, string $field): void
    {
        // A caixa é um link para /?book= (ou issue, student): sem termo, o módulo só abre, como o clique antigo.
        $this->actingAsLibrarian();

        $html = $this->get("/?{$module}=")
            ->assertOk()
            ->assertSee('x-data="{ open: \''.$module.'\' }"', false)
            ->assertDontSee('<table', false)
            ->assertDontSee('alert-error', false)
            ->getContent();

        $this->assertSame(2, $this->hiddenModules($html));
        $openModule = substr($html, strrpos(substr($html, 0, strpos($html, 'id="'.$field.'"')), '<section'));
        $this->assertStringStartsWith('<section class="card card-border bg-base-100" x-show="open === \''.$module.'\'" >', $openModule);
    }

    public function test_only_the_first_module_opens_when_several_are_asked(): void
    {
        // Vale a ordem fixa book, issue, student, não a ordem dos parâmetros na URL.
        $this->actingAsLibrarian();
        Book::factory()->create(['title' => 'Iracema']);

        $this->get('/?student=abc&book=Iracema')
            ->assertOk()
            ->assertSee('x-data="{ open: \'book\' }"', false)
            ->assertSee('<td>Iracema</td>', false)
            ->assertDontSee('Invalid Student ID');
    }

    public static function blankOrNonTextSearches(): array
    {
        return [
            'livro só com espaços' => ['book=%20%20', 'book'],
            'livro em lista' => ['book[]=Iracema', 'book'],
            'exemplar vazio' => ['issue=', 'issue'],
            'exemplar em lista' => ['issue[]=7', 'issue'],
            'estudante só com espaços' => ['student=%20', 'student'],
            'estudante em lista' => ['student[]=7', 'student'],
        ];
    }

    #[DataProvider('blankOrNonTextSearches')]
    public function test_blank_or_non_text_search_only_opens_the_module(string $query, string $module): void
    {
        // Como a busca vazia do script antigo, não busca nada; uma lista forjada não dá 500.
        $this->actingAsLibrarian();
        Book::factory()->create(['title' => 'Iracema']);
        BookCopy::factory()->create(['issue_id' => 7]);
        Student::factory()->create(['student_id' => 7]);

        $this->get("/?{$query}")
            ->assertOk()
            ->assertSee('x-data="{ open: \''.$module.'\' }"', false)
            ->assertDontSee('<table', false)
            ->assertDontSee('alert-error', false)
            ->assertDontSee('Book Details')
            ->assertDontSee('Student Details')
            ->assertDontSee('Iracema');
    }

    public function test_book_search_keeps_the_term_and_shows_category_and_status(): void
    {
        $this->actingAsLibrarian();
        $category = BookCategory::factory()->create(['category' => 'Romance']);
        $book = Book::factory()->create(['title' => 'Iracema', 'author' => 'Alencar', 'description' => 'Lenda do Ceará', 'category_id' => $category->id]);
        BookCopy::factory()->create(['book_id' => $book->book_id]);

        $this->get('/?book=Iracema')
            ->assertOk()
            ->assertSee('>Iracema</textarea>', false)
            ->assertSeeInOrder(['Book ID', 'Book Title', 'Author', 'Description', 'Category', 'Status'])
            ->assertSeeInOrder([
                '<td>'.$book->book_id.'</td>', '<td>Iracema</td>', '<td>Alencar</td>', '<td>Lenda do Ceará</td>', '<td>Romance</td>', 'badge-success', 'Available',
            ], false);
    }

    public function test_book_search_without_results_shows_the_empty_message(): void
    {
        $this->actingAsLibrarian();

        $this->get('/?book=Inexistente')
            ->assertOk()
            ->assertSee('No such books found in library');
    }

    public function test_book_search_is_paginated_keeping_the_term(): void
    {
        $this->actingAsLibrarian();
        $books = Book::factory()->count(21)->create(['title' => 'Iracema']);

        $this->get('/?book=Iracema')
            ->assertOk()
            ->assertSee('<td>'.$books[19]->book_id.'</td>', false)
            ->assertDontSee('<td>'.$books[20]->book_id.'</td>', false)
            ->assertSee('?book=Iracema&amp;page=2', false);

        $this->get('/?book=Iracema&page=2')
            ->assertOk()
            ->assertSee('<td>'.$books[20]->book_id.'</td>', false)
            ->assertDontSee('<td>'.$books[0]->book_id.'</td>', false);
    }

    public function test_book_search_runs_the_same_queries_whatever_the_number_of_books(): void
    {
        $this->actingAsLibrarian();
        $category = BookCategory::factory()->create();
        $queries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/?book=Iracema')->assertOk();

            return count(DB::getQueryLog());
        };

        BookCopy::factory()->create(['book_id' => Book::factory()->create(['title' => 'Iracema', 'category_id' => $category->id])->book_id]);
        $withOne = $queries();

        Book::factory()->count(4)->create(['title' => 'Iracema', 'category_id' => $category->id])
            ->each(fn ($book) => BookCopy::factory()->create(['book_id' => $book->book_id]));

        $this->assertSame($withOne, $queries());
    }

    public static function malformedIds(): array
    {
        return [
            'texto' => ['abc'],
            'número com texto' => ['7abc'],
            'negativo' => ['-1'],
            'decimal' => ['1.5'],
            'com sinal' => ['+7'],
            'notação científica' => ['7e0'],
            'maior que o inteiro do PHP' => ['99999999999999999999'],
        ];
    }

    #[DataProvider('malformedIds')]
    public function test_copy_search_with_malformed_id_shows_the_message_without_finding_copy_7(string $id): void
    {
        $this->actingAsLibrarian();
        BookCopy::factory()->create(['issue_id' => 7, 'book_id' => Book::factory()->create(['title' => 'Iracema'])->book_id]);

        $this->get('/?issue='.rawurlencode($id))
            ->assertOk()
            ->assertSeeInOrder(['Enter Book ID', 'alert-error', 'Invalid Book ID', 'Enter Student ID'], false)
            ->assertDontSee('Book Details')
            ->assertDontSee('Iracema');
    }

    #[DataProvider('malformedIds')]
    public function test_student_search_with_malformed_id_shows_the_message_without_finding_student_7(string $id): void
    {
        // Até o C11, GET /student/7abc mostrava o aluno 7 (o MySQL convertia o texto).
        $this->actingAsLibrarian();
        Student::factory()->create(['student_id' => 7, 'first_name' => 'Iracema']);

        $this->get('/?student='.rawurlencode($id))
            ->assertOk()
            ->assertSeeInOrder(['Enter Student ID', 'alert-error', 'Invalid Student ID'], false)
            ->assertDontSee('Student Details')
            ->assertDontSee('Iracema');
    }

    public function test_ids_with_leading_zeros_still_find_the_record(): void
    {
        // Como a rota antiga ([0-9]+) e o ctype_digit do C8: "007" continua achando o 7.
        $this->actingAsLibrarian();
        BookCopy::factory()->create(['issue_id' => 7, 'book_id' => Book::factory()->create(['title' => 'Iracema'])->book_id]);
        Student::factory()->create(['student_id' => 7, 'first_name' => 'Moacir']);

        $this->get('/?issue=007')->assertOk()->assertSee('<dd>Iracema</dd>', false);
        $this->get('/?student=007')->assertOk()->assertSee('<dd>7</dd>', false)->assertSee('Moacir');
    }

    public function test_copy_whose_book_no_longer_exists_shows_the_message(): void
    {
        $this->actingAsLibrarian();
        $copy = BookCopy::factory()->create();
        Schema::withoutForeignKeyConstraints(fn () => Book::whereKey($copy->book_id)->delete());

        $this->get("/?issue={$copy->issue_id}")
            ->assertOk()
            ->assertSee('Invalid Book ID')
            ->assertDontSee('Book Details');
    }

    public function test_typed_id_comes_back_in_the_field(): void
    {
        $this->actingAsLibrarian();

        $this->get('/?issue=999')->assertOk()->assertSeeInOrder(['name="issue"', 'value="999"'], false);
        $this->get('/?student=7abc')->assertOk()->assertSeeInOrder(['name="student"', 'value="7abc"'], false);
    }

    public function test_searched_values_are_escaped(): void
    {
        $this->actingAsLibrarian();

        $this->get('/?book='.rawurlencode('<b>x</b>'))
            ->assertOk()
            ->assertSee('>&lt;b&gt;x&lt;/b&gt;</textarea>', false)
            ->assertDontSee('<b>x</b>', false);
    }

    public function test_home_page_redirects_visitors_to_sign_in(): void
    {
        $this->get('/?student=1')->assertRedirect('/sign-in');
        $this->get('/?book=Iracema')->assertRedirect('/sign-in');
    }
}
