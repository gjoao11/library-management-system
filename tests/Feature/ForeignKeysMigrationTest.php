<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ForeignKeysMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_rejects_orphan_book(): void
    {
        $user = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('books')->insert([
            'title' => 'Orphan',
            'author' => 'Unknown',
            'description' => 'Orphan',
            'category_id' => 99999,
            'added_by' => $user->id,
        ]);
    }

    public function test_database_rejects_orphan_book_copy(): void
    {
        $user = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('book_issue')->insert([
            'book_id' => 99999,
            'available_status' => 1,
            'added_by' => $user->id,
        ]);
    }

    public function test_database_rejects_orphan_loan(): void
    {
        $user = User::factory()->create();
        $student = Student::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('book_issue_log')->insert([
            'book_issue_id' => 99999,
            'student_id' => $student->student_id,
            'issue_by' => $user->id,
            'issued_at' => (string) time(),
            'return_time' => '0',
        ]);
    }

    public function test_database_rejects_orphan_student(): void
    {
        $this->expectException(QueryException::class);

        DB::table('students')->insert([
            'first_name' => 'Ana',
            'last_name' => 'Silva',
            'approved' => 1,
            'rejected' => 0,
            'category' => 99999,
            'roll_num' => '1001',
            'branch' => 99999,
            'year' => 2024,
            'books_issued' => 0,
            'email_id' => 'ana@example.com',
        ]);
    }

    public function test_database_rejects_deleting_referenced_parent_record(): void
    {
        $loan = Loan::factory()->create();
        $copy = BookCopy::findOrFail($loan->book_issue_id);
        $book = Book::findOrFail($copy->book_id);
        $category = BookCategory::findOrFail($book->category_id);

        $this->expectException(QueryException::class);

        $category->delete();
    }
}
