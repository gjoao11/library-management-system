<?php

namespace Tests\Feature;

use App\Models\Books;
use App\Models\Categories;
use App\Models\BookCopy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// C4: a busca pública virou formulário GET com paginação, no lugar do script.searchbook.js.
class PublicBookSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_page_shows_only_the_form_without_a_search(): void
    {
        Books::factory()->create(['title' => 'Iracema']);

        $this->get('/book')
            ->assertOk()
            ->assertSee('<title>Automated Library Management System</title>', false)
            ->assertSee('Student Registration Form')
            ->assertSee('action="'.route('search-book').'" method="GET"', false)
            ->assertSee('Name or author of the book')
            ->assertSee('<textarea id="search" name="search" rows="2"', false)
            ->assertSee('>Search Book</button>', false)
            ->assertDontSee('<table', false)
            ->assertDontSee('Iracema')
            ->assertDontSee('static/scripts/jquery', false)
            ->assertDontSee('script.searchbook.js', false);
    }

    public function test_search_lists_books_by_title_or_author_with_category_and_availability(): void
    {
        $category = Categories::factory()->create(['category' => 'Romance']);
        $byTitle = Books::factory()->create(['title' => 'Iracema', 'author' => 'Alencar', 'description' => 'Lenda do Ceará', 'category_id' => $category->id]);
        $byAuthor = Books::factory()->create(['title' => 'Ubirajara', 'author' => 'José de Iracema', 'category_id' => $category->id]);
        Books::factory()->create(['title' => 'Dom Casmurro', 'author' => 'Machado']);
        BookCopy::factory()->create(['book_id' => $byTitle->book_id]);
        BookCopy::factory()->unavailable()->create(['book_id' => $byAuthor->book_id]);

        $this->get('/book?search=Iracema')
            ->assertOk()
            ->assertSee('>Iracema</textarea>', false)
            ->assertSeeInOrder(['Book ID', 'Book Title', 'Author', 'Description', 'Category', 'Status'])
            ->assertSeeInOrder([
                '<td>'.$byTitle->book_id.'</td>', '<td>Iracema</td>', '<td>Alencar</td>', '<td>Lenda do Ceará</td>', '<td>Romance</td>', 'badge-success', 'Available',
                '<td>'.$byAuthor->book_id.'</td>', '<td>Ubirajara</td>', '<td>José de Iracema</td>', '<td>Romance</td>', 'badge-error', 'Not Available',
            ], false)
            ->assertDontSee('Dom Casmurro');
    }

    public function test_blank_or_non_text_search_shows_only_the_form(): void
    {
        Books::factory()->create(['title' => 'Iracema']);

        $this->get('/book?search=%20%20%20')
            ->assertOk()
            ->assertDontSee('<table', false);

        $this->get('/book?search[]=Iracema')
            ->assertOk()
            ->assertDontSee('<table', false)
            ->assertDontSee('Iracema');
    }

    public function test_search_without_results_shows_the_empty_message(): void
    {
        $this->get('/book?search=Inexistente')
            ->assertOk()
            ->assertSee('No such books found in library');
    }

    public function test_search_accepts_terms_with_a_slash(): void
    {
        Books::factory()->create(['title' => 'Entrada/Saída']);

        $this->get('/book?search='.urlencode('Entrada/Saída'))
            ->assertOk()
            ->assertSee('<td>Entrada/Saída</td>', false);
    }

    public function test_results_are_paginated_keeping_the_search(): void
    {
        Books::factory()->count(21)->create(['title' => 'Iracema']);

        $this->get('/book?search=Iracema')
            ->assertOk()
            ->assertSee('search=Iracema&amp;page=2', false);

        $this->get('/book?search=Iracema&page=2')
            ->assertOk()
            ->assertSee('<td>'.Books::orderByDesc('book_id')->value('book_id').'</td>', false);
    }
}
