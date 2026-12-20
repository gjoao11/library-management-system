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
            'return_time' => null,
        ]);
        $this->assertFalse($copy->isAvailable());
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

    public function test_throws_when_student_is_rejected(): void
    {
        $student = Student::factory()->rejected()->create();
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
        $student = Student::factory()->withOpenLoans(2)->create(['category' => $category->cat_id]);
        $copy = BookCopy::factory()->create();

        try {
            (new IssueBookService)->issue($copy->issue_id, $student->student_id);
            $this->fail('Expected BusinessRuleException was not thrown.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('Student cannot issue any more books', $e->getMessage());
        }

        $this->assertTrue($copy->isAvailable());
        $this->assertDatabaseCount('book_issue_log', 2);
    }

    public function test_returned_loans_do_not_count_toward_the_limit(): void
    {
        // E7: o limite conta só os empréstimos em aberto.
        $this->actingAsLibrarian();
        $category = StudentCategory::factory()->create(['max_allowed' => 2]);
        $student = Student::factory()->withOpenLoans(1)->create(['category' => $category->cat_id]);
        Loan::factory()->count(3)->create(['student_id' => $student->student_id, 'return_time' => now()]);
        $copy = BookCopy::factory()->create();

        (new IssueBookService)->issue($copy->issue_id, $student->student_id);

        $this->assertFalse($copy->isAvailable());
        $this->assertSame(2, $student->fresh()->books_issued);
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
        $student = Student::factory()->create();
        $copy = BookCopy::factory()->unavailable()->create();

        try {
            (new IssueBookService)->issue($copy->issue_id, $student->student_id);
            $this->fail('Expected BusinessRuleException was not thrown.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('Book not available for issue', $e->getMessage());
        }

        $this->assertSame(0, $student->fresh()->books_issued);
        $this->assertDatabaseCount('book_issue_log', 1);
    }

    public function test_returns_lent_copy(): void
    {
        $student = Student::factory()->create();
        $log = Loan::factory()->create(['student_id' => $student->student_id]);

        (new IssueBookService)->returnCopy($log->book_issue_id);

        $this->assertNotNull($log->fresh()->return_time);
        $this->assertTrue(BookCopy::find($log->book_issue_id)->isAvailable());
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
