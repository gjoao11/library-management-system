<?php

namespace Tests\Unit\Services;

use App\Exceptions\DomainNotFoundException;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\Branch;
use App\Models\Loan;
use App\Models\Student;
use App\Models\StudentCategory;
use App\Services\CopyDetailsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CopyDetailsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_copy_has_book_details_and_no_student(): void
    {
        $category = BookCategory::factory()->create(['category' => 'Computacao']);
        $book = Book::factory()->create(['category_id' => $category->id]);
        $copy = BookCopy::factory()->create(['book_id' => $book->book_id]);

        $details = (new CopyDetailsService)->show($copy->issue_id);

        $this->assertSame($copy->issue_id, $details['issue_id']);
        $this->assertSame($book->book_id, $details['book_id']);
        $this->assertTrue($details['available_status']);
        $this->assertSame($book->title, $details['book_name']);
        $this->assertSame($book->author, $details['author']);
        $this->assertSame('Computacao', $details['category']);
        $this->assertArrayNotHasKey('student', $details);
    }

    public function test_lent_copy_has_the_student_holding_it(): void
    {
        $student = Student::factory()->create([
            'roll_num' => '1001',
            'year' => 2024,
            'branch' => Branch::factory()->create(['branch' => 'ADS'])->id,
            'category' => StudentCategory::factory()->create(['category' => 'Graduacao'])->cat_id,
        ]);
        $log = Loan::factory()->create(['student_id' => $student->student_id]);

        $details = (new CopyDetailsService)->show($log->book_issue_id);

        $this->assertFalse($details['available_status']);
        $this->assertSame($student->student_id, $details['student']['student_id']);
        $this->assertSame($student->first_name, $details['student']['first_name']);
        $this->assertSame($student->last_name, $details['student']['last_name']);
        $this->assertSame('Graduacao', $details['student']['category']);
        $this->assertSame('1001/ADS/24', $details['student']['roll_num']);
        foreach (['email_id', 'books_issued', 'status', 'branch', 'year'] as $hidden) {
            $this->assertArrayNotHasKey($hidden, $details['student']);
        }
    }

    public function test_returned_loans_are_ignored(): void
    {
        $copy = BookCopy::factory()->create();
        Loan::factory()->create(['book_issue_id' => $copy->issue_id, 'return_time' => now()]);
        $current = Loan::factory()->create(['book_issue_id' => $copy->issue_id]);

        $details = (new CopyDetailsService)->show($copy->issue_id);

        $this->assertSame($current->student_id, $details['student']['student_id']);
    }

    public function test_copy_with_only_returned_loans_is_available_without_student(): void
    {
        // E7: antes este teste cobria um exemplar "emprestado" sem empréstimo em
        // aberto (no legado, erro 500). Com a disponibilidade vinda dos
        // empréstimos, esse estado não existe mais: sem empréstimo em aberto,
        // o exemplar está disponível.
        $copy = BookCopy::factory()->create();
        Loan::factory()->create(['book_issue_id' => $copy->issue_id, 'return_time' => now()]);

        $details = (new CopyDetailsService)->show($copy->issue_id);

        $this->assertTrue($details['available_status']);
        $this->assertArrayNotHasKey('student', $details);
    }

    public function test_unknown_copy_throws_not_found(): void
    {
        $this->expectException(DomainNotFoundException::class);
        $this->expectExceptionMessage('Invalid Book ID');

        (new CopyDetailsService)->show(999);
    }
}
