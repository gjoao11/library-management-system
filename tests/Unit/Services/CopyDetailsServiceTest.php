<?php

namespace Tests\Unit\Services;

use App\Exceptions\DomainNotFoundException;
use App\Models\Books;
use App\Models\Branch;
use App\Models\Categories;
use App\Models\BookCopy;
use App\Models\Logs;
use App\Models\Student;
use App\Models\StudentCategories;
use App\Services\CopyDetailsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CopyDetailsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_copy_has_book_details_and_no_student(): void
    {
        $category = Categories::factory()->create(['category' => 'Computacao']);
        $book = Books::factory()->create(['category_id' => $category->id]);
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
            'category' => StudentCategories::factory()->create(['category' => 'Graduacao'])->cat_id,
        ]);
        $log = Logs::factory()->create(['student_id' => $student->student_id]);

        $details = (new CopyDetailsService)->show($log->book_issue_id);

        $this->assertFalse($details['available_status']);
        $this->assertSame($student->student_id, $details['student']['student_id']);
        $this->assertSame($student->first_name, $details['student']['first_name']);
        $this->assertSame($student->last_name, $details['student']['last_name']);
        $this->assertSame('Graduacao', $details['student']['category']);
        $this->assertSame('1001/ADS/24', $details['student']['roll_num']);
        foreach (['email_id', 'books_issued', 'approved', 'rejected', 'branch', 'year'] as $hidden) {
            $this->assertArrayNotHasKey($hidden, $details['student']);
        }
    }

    public function test_returned_loans_are_ignored(): void
    {
        $copy = BookCopy::factory()->unavailable()->create();
        Logs::factory()->create(['book_issue_id' => $copy->issue_id, 'return_time' => (string) time()]);
        $current = Logs::factory()->create(['book_issue_id' => $copy->issue_id]);

        $details = (new CopyDetailsService)->show($copy->issue_id);

        $this->assertSame($current->student_id, $details['student']['student_id']);
    }

    public function test_lent_copy_without_open_loan_has_no_student(): void
    {
        // Dado inconsistente: no legado a resposta era 500 (variável indefinida).
        $copy = BookCopy::factory()->unavailable()->create();

        $details = (new CopyDetailsService)->show($copy->issue_id);

        $this->assertFalse($details['available_status']);
        $this->assertArrayNotHasKey('student', $details);
    }

    public function test_unknown_copy_throws_not_found(): void
    {
        $this->expectException(DomainNotFoundException::class);
        $this->expectExceptionMessage('Invalid Book ID');

        (new CopyDetailsService)->show(999);
    }
}
