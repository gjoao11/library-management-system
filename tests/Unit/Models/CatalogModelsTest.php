<?php

namespace Tests\Unit\Models;

use App\Models\BookCopy;
use App\Models\Books;
use App\Models\Categories;
use App\Models\Logs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_relations_between_book_category_and_copies(): void
    {
        $category = Categories::factory()->create();
        $book = Books::factory()->create(['category_id' => $category->id]);
        $copy = BookCopy::factory()->create(['book_id' => $book->book_id]);

        $this->assertTrue($book->category->is($category));
        $this->assertTrue($category->books->first()->is($book));
        $this->assertTrue($book->copies->first()->is($copy));
        $this->assertTrue($copy->book->is($book));
    }

    public function test_current_loan_is_the_one_not_returned(): void
    {
        $copy = BookCopy::factory()->unavailable()->create();
        Logs::factory()->create(['book_issue_id' => $copy->issue_id, 'return_time' => (string) time()]);
        $open = Logs::factory()->create(['book_issue_id' => $copy->issue_id]);

        $this->assertTrue($copy->currentLoan->is($open));
    }

    public function test_search_matches_title_or_author_and_keeps_other_conditions(): void
    {
        $category = Categories::factory()->create();
        $byTitle = Books::factory()->create(['title' => 'Codigo Limpo', 'author' => 'Robert Martin', 'category_id' => $category->id]);
        $byAuthor = Books::factory()->create(['title' => 'Outro', 'author' => 'Fulano Limpo', 'category_id' => $category->id]);
        Books::factory()->create(['title' => 'Limpo de outra categoria']);
        Books::factory()->create(['title' => 'Nada', 'author' => 'Ninguem', 'category_id' => $category->id]);

        $found = Books::search('limpo')->where('category_id', $category->id)->orderBy('book_id')->pluck('book_id');

        $this->assertSame([$byTitle->book_id, $byAuthor->book_id], $found->all());
    }
}
