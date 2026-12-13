<?php

namespace Tests\Unit\Services;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\User;
use App\Services\AddBookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddBookServiceTest extends TestCase
{
    use RefreshDatabase;

    private function bookData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Refatoracao',
            'author' => 'Martin Fowler',
            'description' => 'Melhorando o design de codigo existente',
            'category' => BookCategory::factory()->create()->id,
            'number' => 3,
        ], $overrides);
    }

    public function test_creates_book_with_its_available_copies(): void
    {
        $user = User::factory()->create();
        $data = $this->bookData();

        $book = (new AddBookService)->add($data, $user->id);

        $this->assertDatabaseHas('books', [
            'book_id' => $book->book_id,
            'title' => 'Refatoracao',
            'author' => 'Martin Fowler',
            'category_id' => $data['category'],
            'added_by' => $user->id,
        ]);
        $copies = BookCopy::where('book_id', $book->book_id)->get();
        $this->assertCount(3, $copies);
        $this->assertSame([1], $copies->pluck('available_status')->unique()->values()->all());
        $this->assertSame([$user->id], $copies->pluck('added_by')->unique()->values()->all());
    }

    public function test_zero_copies_creates_only_the_book(): void
    {
        $user = User::factory()->create();

        $book = (new AddBookService)->add($this->bookData(['number' => 0]), $user->id);

        $this->assertDatabaseHas('books', ['book_id' => $book->book_id]);
        $this->assertSame(0, BookCopy::count());
    }

    public function test_nothing_is_saved_when_a_copy_insert_fails(): void
    {
        $user = User::factory()->create();
        BookCopy::creating(fn () => throw new \RuntimeException('falha no exemplar'));

        try {
            (new AddBookService)->add($this->bookData(), $user->id);
            $this->fail('O cadastro deveria ter falhado.');
        } catch (\RuntimeException $e) {
            $this->assertSame('falha no exemplar', $e->getMessage());
        }

        $this->assertSame(0, Book::count());
        $this->assertSame(0, BookCopy::count());
    }
}
