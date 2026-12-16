<?php

namespace Tests\Unit\Services;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\DomainNotFoundException;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Student;
use App\Models\StudentCategory;
use App\Services\IssueBookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IssueBookServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_issues_available_copy_to_approved_student(): void
    {
        $this->actingAsLibrarian();
        $student = Student::factory()->create();
        $copy = BookCopy::factory()->create();

        (new IssueBookService)->issue($copy->issue_id, $student->student_id);

        $this->assertDatabaseHas('book_issue_log', [
            'book_issue_id' => $copy->issue_id,
            'student_id' => $student->student_id,
            'return_time' => '0',
        ]);
        $this->assertSame(0, $copy->fresh()->available_status);
        $this->assertSame(1, $student->fresh()->books_issued);
    }

    public function test_throws_when_student_does_not_exist(): void
    {
        $copy = BookCopy::factory()->create();

        $this->expectException(DomainNotFoundException::class);
        $this->expectExceptionMessage('Invalid Student ID');

        (new IssueBookService)->issue($copy->issue_id, 999);
    }

    public function test_throws_when_student_is_not_approved(): void
    {
        $student = Student::factory()->pending()->create();
        $copy = BookCopy::factory()->create();

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Student still not approved by Admin Librarian');

        (new IssueBookService)->issue($copy->issue_id, $student->student_id);
    }

    public function test_throws_when_student_is_approved_and_rejected(): void
    {
        // A6: o estado inconsistente que A5 passa a impedir não pode pegar livro.
        $student = Student::factory()->create(['approved' => 1, 'rejected' => 1]);
        $copy = BookCopy::factory()->create();

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Student still not approved by Admin Librarian');

        (new IssueBookService)->issue($copy->issue_id, $student->student_id);
    }

    public function test_throws_when_student_category_does_not_exist(): void
    {
        // A9: antes o firstOrFail lançava a ModelNotFoundException do Laravel.
        $student = Student::factory()->create();
        Schema::withoutForeignKeyConstraints(fn () => StudentCategory::whereKey($student->category)->delete());
        $copy = BookCopy::factory()->create();

        $this->expectException(DomainNotFoundException::class);
        $this->expectExceptionMessage('Invalid Student Category');

        (new IssueBookService)->issue($copy->issue_id, $student->student_id);
    }

    public function test_throws_when_student_reached_category_limit(): void
    {
        $category = StudentCategory::factory()->create(['max_allowed' => 2]);
        $student = Student::factory()->create(['category' => $category->cat_id, 'books_issued' => 2]);
        $copy = BookCopy::factory()->create();

        try {
            (new IssueBookService)->issue($copy->issue_id, $student->student_id);
            $this->fail('Expected BusinessRuleException was not thrown.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('Student cannot issue any more books', $e->getMessage());
        }

        $this->assertSame(1, $copy->fresh()->available_status);
        $this->assertDatabaseCount('book_issue_log', 0);
    }

    public function test_throws_when_copy_does_not_exist(): void
    {
        $student = Student::factory()->create();

        $this->expectException(DomainNotFoundException::class);
        $this->expectExceptionMessage('Invalid Book Issue ID');

        (new IssueBookService)->issue(999, $student->student_id);
    }

    public function test_throws_when_copy_is_unavailable(): void
    {
        $student = Student::factory()->create(['books_issued' => 0]);
        $copy = BookCopy::factory()->unavailable()->create();

        try {
            (new IssueBookService)->issue($copy->issue_id, $student->student_id);
            $this->fail('Expected BusinessRuleException was not thrown.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('Book not available for issue', $e->getMessage());
        }

        $this->assertSame(0, $student->fresh()->books_issued);
        $this->assertDatabaseCount('book_issue_log', 0);
    }

    public function test_returns_lent_copy(): void
    {
        $student = Student::factory()->create(['books_issued' => 1]);
        $log = Loan::factory()->create(['student_id' => $student->student_id]);

        (new IssueBookService)->returnCopy($log->book_issue_id);

        $this->assertNotSame('0', $log->fresh()->return_time);
        $this->assertSame(1, BookCopy::find($log->book_issue_id)->available_status);
        $this->assertSame(0, $student->fresh()->books_issued);
    }

    public function test_throws_when_returning_copy_that_is_not_lent(): void
    {
        $copy = BookCopy::factory()->create();

        $this->expectException(DomainNotFoundException::class);
        $this->expectExceptionMessage('Invalid Book ID entered or book already returned');

        (new IssueBookService)->returnCopy($copy->issue_id);
    }
}
