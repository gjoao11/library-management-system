<?php

namespace Tests\Feature;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DropDerivedLoanCountersMigrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Sem transação em volta dos testes: o down() mexe nas colunas (DDL), e o
     * MySQL faz commit implícito em DDL. O banco é recriado no fim.
     */
    protected $connectionsToTransact = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->beforeApplicationDestroyed(fn () => $this->artisan('migrate:fresh'));
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_13_000007_drop_derived_loan_counters.php');
    }

    public function test_counter_columns_no_longer_exist(): void
    {
        $this->assertFalse(Schema::hasColumn('students', 'books_issued'));
        $this->assertFalse(Schema::hasColumn('book_issue', 'available_status'));
    }

    public function test_down_fills_the_counters_from_the_open_loans(): void
    {
        $student = Student::factory()->withOpenLoans(2)->create();
        $returned = Loan::factory()->create(['student_id' => $student->student_id, 'return_time' => now()]);
        $withoutLoans = Student::factory()->create();
        $lentCopyIds = Loan::where('student_id', $student->student_id)->whereNull('return_time')->pluck('book_issue_id');

        $this->migration()->down();

        $this->assertSame(2, (int) DB::table('students')->where('student_id', $student->student_id)->value('books_issued'));
        $this->assertSame(0, (int) DB::table('students')->where('student_id', $withoutLoans->student_id)->value('books_issued'));
        foreach ($lentCopyIds as $copyId) {
            $this->assertSame(0, (int) DB::table('book_issue')->where('issue_id', $copyId)->value('available_status'));
        }
        $this->assertSame(1, (int) DB::table('book_issue')->where('issue_id', $returned->book_issue_id)->value('available_status'));

        $this->migration()->up();

        $this->assertFalse(Schema::hasColumn('students', 'books_issued'));
        $this->assertFalse(Schema::hasColumn('book_issue', 'available_status'));
        $this->assertFalse(BookCopy::find($lentCopyIds->first())->isAvailable());
    }
}
