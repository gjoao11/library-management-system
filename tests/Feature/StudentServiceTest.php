<?php

namespace Tests\Feature;

use App\Models\BookCopy;
use App\Models\Books;
use App\Models\Branch;
use App\Models\Logs;
use App\Models\Student;
use App\Models\StudentCategories;
use App\Services\StudentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentServiceTest extends TestCase
{
    use RefreshDatabase;

    private function approvedStudentWithLoans(int $loans): Student
    {
        $student = Student::factory()->create(['books_issued' => $loans]);

        for ($i = 0; $i < $loans; $i++) {
            Logs::factory()->create([
                'book_issue_id' => BookCopy::factory()->unavailable()->create([
                    'book_id' => Books::factory()->create(['title' => "Livro $i"])->book_id,
                ])->issue_id,
                'student_id' => $student->student_id,
            ]);
        }

        return $student;
    }

    private function queriesToShow(int|string $id): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(StudentService::class)->show($id);
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_unknown_student_returns_null(): void
    {
        $this->assertNull(app(StudentService::class)->show(999));
    }

    public function test_number_of_queries_does_not_grow_with_the_number_of_loans(): void
    {
        // Antes eram 4 consultas mais 2 por empréstimo (BookCopy::find e Books::find).
        $one = $this->approvedStudentWithLoans(1);
        $five = $this->approvedStudentWithLoans(5);

        $withOne = $this->queriesToShow($one->student_id);

        $this->assertSame($withOne, $this->queriesToShow($five->student_id));
        $this->assertLessThanOrEqual(6, $withOne);
    }

    public function test_each_issued_book_gets_the_title_of_its_own_book(): void
    {
        $student = $this->approvedStudentWithLoans(3);
        $expected = Logs::where('student_id', $student->student_id)->get()
            ->mapWithKeys(fn (Logs $log) => [
                $log->book_issue_id => Books::find(BookCopy::find($log->book_issue_id)->book_id)->title,
            ])->all();

        $names = app(StudentService::class)->show($student->student_id)->issued_books->pluck('name', 'book_issue_id')->all();

        ksort($expected);
        ksort($names);
        $this->assertSame($expected, $names);
    }

    public function test_issued_book_whose_copy_no_longer_exists_has_no_name(): void
    {
        // A8: antes era erro 500 ao procurar o título de um exemplar apagado.
        $student = $this->approvedStudentWithLoans(1);
        BookCopy::query()->delete();

        $issued = app(StudentService::class)->show($student->student_id)->issued_books;

        $this->assertCount(1, $issued);
        $this->assertNull($issued->first()->name);
    }

    public function test_relations_do_not_leak_into_the_json(): void
    {
        $student = Student::factory()->pending()->create([
            'branch' => Branch::factory()->create(['branch' => 'SI'])->id,
            'category' => StudentCategories::factory()->create(['category' => 'Docente'])->cat_id,
        ]);

        $json = app(StudentService::class)->show($student->student_id)->toArray();

        $this->assertSame('SI', $json['branch']);
        $this->assertSame('Docente', $json['category']);
        $this->assertArrayNotHasKey('student_branch', $json);
        $this->assertArrayNotHasKey('student_category', $json);
    }
}
