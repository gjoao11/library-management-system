<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\Loan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_relations_between_book_category_and_copies(): void
    {
        $category = BookCategory::factory()->create();
        $book = Book::factory()->create(['category_id' => $category->id]);
        $copy = BookCopy::factory()->create(['book_id' => $book->book_id]);

        $this->assertTrue($book->category->is($category));
        $this->assertTrue($category->books->first()->is($book));
        $this->assertTrue($book->copies->first()->is($copy));
        $this->assertTrue($copy->book->is($book));
    }

    public function test_current_loan_is_the_one_not_returned(): void
    {
        $copy = BookCopy::factory()->unavailable()->create();
        Loan::factory()->create(['book_issue_id' => $copy->issue_id, 'return_time' => (string) time()]);
        $open = Loan::factory()->create(['book_issue_id' => $copy->issue_id]);

        $this->assertTrue($copy->currentLoan->is($open));
    }

    public function test_search_matches_title_or_author_and_keeps_other_conditions(): void
    {
        $category = BookCategory::factory()->create();
        $byTitle = Book::factory()->create(['title' => 'Codigo Limpo', 'author' => 'Robert Martin', 'category_id' => $category->id]);
        $byAuthor = Book::factory()->create(['title' => 'Outro', 'author' => 'Fulano Limpo', 'category_id' => $category->id]);
        Book::factory()->create(['title' => 'Limpo de outra categoria']);
        Book::factory()->create(['title' => 'Nada', 'author' => 'Ninguem', 'category_id' => $category->id]);

        $found = Book::search('limpo')->where('category_id', $category->id)->orderBy('book_id')->pluck('book_id');

        $this->assertSame([$byTitle->book_id, $byAuthor->book_id], $found->all());
    }
}
