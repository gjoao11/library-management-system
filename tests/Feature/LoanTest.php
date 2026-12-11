<?php

namespace Tests\Feature;

use App\Models\Books;
use App\Models\Issue;
use App\Models\Logs;
use App\Models\Student;
use App\Models\StudentCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Caracterização do LogController: empréstimo e devolução (/issue-log) e a tela /currently-issued. */
class LoanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsLibrarian();
    }

    private function issue(int $issueId, int $studentId)
    {
        return $this->ajax()->post('/issue-log', [
            'data' => ['bookID' => $issueId, 'studentID' => $studentId],
        ]);
    }

    public function test_issues_available_copy_to_approved_student(): void
    {
        $student = Student::factory()->create();
        $copy = Issue::factory()->create();

        $this->issue($copy->issue_id, $student->student_id)
            ->assertOk()
            ->assertSeeText('Successfully Issued');

        $this->assertDatabaseHas('book_issue_log', [
            'book_issue_id' => $copy->issue_id,
            'student_id' => $student->student_id,
            'return_time' => '0',
        ]);
        $this->assertSame(0, $copy->fresh()->available_status);
        $this->assertSame(1, $student->fresh()->books_issued);
    }

    public function test_does_not_issue_to_unknown_student(): void
    {
        $copy = Issue::factory()->create();

        $this->issue($copy->issue_id, 999)
            ->assertNotFound()
            ->assertJsonPath('message', 'Invalid Student ID');
    }

    public function test_does_not_issue_to_student_not_approved(): void
    {
        $copy = Issue::factory()->create();

        foreach ([Student::factory()->pending()->create(), Student::factory()->rejected()->create()] as $student) {
            $this->issue($copy->issue_id, $student->student_id)
                ->assertUnprocessable()
                ->assertJsonPath('message', 'Student still not approved by Admin Librarian');
        }

        $this->assertDatabaseCount('book_issue_log', 0);
    }

    public function test_does_not_issue_beyond_category_limit(): void
    {
        $category = StudentCategories::factory()->create(['max_allowed' => 2]);
        $student = Student::factory()->create(['category' => $category->cat_id, 'books_issued' => 2]);
        $copy = Issue::factory()->create();

        $this->issue($copy->issue_id, $student->student_id)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Student cannot issue any more books');
    }

    public function test_does_not_issue_unknown_copy(): void
    {
        $student = Student::factory()->create();

        $this->issue(999, $student->student_id)
            ->assertNotFound()
            ->assertJsonPath('message', 'Invalid Book Issue ID');
    }

    public function test_does_not_issue_copy_already_lent(): void
    {
        $student = Student::factory()->create();
        $copy = Issue::factory()->unavailable()->create();

        $this->issue($copy->issue_id, $student->student_id)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Book not available for issue');
    }

    public function test_does_not_issue_with_non_numeric_ids(): void
    {
        $this->ajax()->post('/issue-log', [
            'data' => ['bookID' => 'abc', 'studentID' => 'xyz'],
        ])->assertUnprocessable();
    }

    public function test_returns_lent_copy(): void
    {
        // A devolução é feita por POST (/issue-log/{id}/return), com o id do
        // exemplar, não do empréstimo.
        $student = Student::factory()->create(['books_issued' => 1]);
        $log = Logs::factory()->create(['student_id' => $student->student_id]);

        $this->ajax()->post("/issue-log/{$log->book_issue_id}/return")
            ->assertOk()
            ->assertSeeText('Successfully returned');

        $this->assertNotSame('0', $log->fresh()->return_time);
        $this->assertSame(1, Issue::find($log->book_issue_id)->available_status);
        $this->assertSame(0, $student->fresh()->books_issued);
    }

    public function test_does_not_return_copy_that_is_not_lent(): void
    {
        $copy = Issue::factory()->create();

        $this->ajax()->post("/issue-log/{$copy->issue_id}/return")
            ->assertNotFound()
            ->assertJsonPath('message', 'Invalid Book ID entered or book already returned');
    }

    public function test_get_edit_no_longer_returns_copy(): void
    {
        $student = Student::factory()->create(['books_issued' => 1]);
        $log = Logs::factory()->create(['student_id' => $student->student_id]);

        $this->ajax()->get("/issue-log/{$log->book_issue_id}/edit")
            ->assertNotFound();

        $this->assertSame('0', $log->fresh()->return_time);
    }

    public static function removedResourceRoutes(): array
    {
        return [
            'create (GET /issue-log/create)' => ['get', '/issue-log/create'],
            'show (GET /issue-log/{id})' => ['get', '/issue-log/{id}'],
            'update (PUT /issue-log/{id})' => ['put', '/issue-log/{id}'],
            'update (PATCH /issue-log/{id})' => ['patch', '/issue-log/{id}'],
            'destroy (DELETE /issue-log/{id})' => ['delete', '/issue-log/{id}'],
        ];
    }

    #[DataProvider('removedResourceRoutes')]
    public function test_resource_routes_without_implementation_no_longer_exist(string $method, string $uri): void
    {
        // Mudança de propósito: antes respondiam 200 com o corpo vazio, porque os métodos eram vazios.
        // O empréstimo existe, para mostrar que a rota sumiu, e não que o registro falta.
        $log = Logs::factory()->create();

        $this->ajax()->{$method}(str_replace('{id}', (string) $log->id, $uri))->assertNotFound();
    }

    public function test_open_loans_json_list_is_gone(): void
    {
        // C9: a lista é montada no servidor em /currently-issued; com o POST /issue-log, o GET dá 405.
        $this->ajax()->get('/issue-log')->assertMethodNotAllowed();
    }

    // C9: os empréstimos em andamento saíram do layout antigo do painel para o x-layouts.panel.
    public function test_currently_issued_page_uses_the_new_layout_with_the_same_texts(): void
    {
        $this->withoutVite();

        $this->get('/currently-issued')
            ->assertOk()
            ->assertSee('<title>Automated Library Management System</title>', false)
            ->assertSeeInOrder(['href="'.route('currently-issued').'"', 'class="menu-active"', 'View all books currently issued'], false)
            ->assertSee('Currently Issued Logs')
            ->assertSeeInOrder(['<th>Log ID</th>', '<th>Book Issue ID</th>', '<th>Book Name</th>', '<th>Student ID</th>', '<th>Student Name</th>', '<th>Issued On</th>', '<th>Return Date</th>'], false)
            ->assertSee('<td colspan="7" class="text-center">No Logs</td>', false)
            ->assertDontSee('Loading...')
            ->assertDontSee('script.logs.js', false)
            ->assertDontSee('all_logs_display', false)
            ->assertDontSee('static/scripts/jquery', false);
    }

    public function test_currently_issued_page_lists_open_loans_with_return_date_14_days_later(): void
    {
        // Regressão do "15-Jan": no legado, a devolução era calculada sobre a data já formatada.
        $this->withoutVite();
        $student = $this->student(['first_name' => 'Ana', 'last_name' => 'Souza']);
        $book = Books::factory()->create(['title' => 'Dom Casmurro']);
        $copy = Issue::factory()->unavailable()->create(['book_id' => $book->book_id]);
        $log = Logs::factory()->create([
            'book_issue_id' => $copy->issue_id,
            'student_id' => $student->student_id,
            'issued_at' => (string) strtotime('2026-11-20 12:00:00 UTC'),
        ]);
        $returned = Logs::factory()->create(['student_id' => $student->student_id, 'return_time' => (string) time()]);

        $response = $this->get('/currently-issued')
            ->assertOk()
            ->assertSeeInOrder([
                '<td>'.$log->id.'</td>', '<td>'.$copy->issue_id.'</td>', '<td>Dom Casmurro</td>',
                '<td>'.$student->student_id.'</td>', '<td>Ana Souza</td>', '<td>20-Nov</td>', '<td>04-Dec</td>',
            ], false)
            ->assertDontSee('No Logs');
        $this->assertSame([$log->id], $this->listedIds($response));
    }

    public function test_currently_issued_page_lists_the_newest_loans_first(): void
    {
        $this->withoutVite();
        $student = $this->student();
        $old = Logs::factory()->create(['student_id' => $student->student_id, 'issued_at' => (string) strtotime('2026-10-01 12:00:00 UTC')]);
        $new = Logs::factory()->create(['student_id' => $student->student_id, 'issued_at' => (string) strtotime('2026-12-01 12:00:00 UTC')]);
        $middle = Logs::factory()->create(['student_id' => $student->student_id, 'issued_at' => (string) strtotime('2026-11-01 12:00:00 UTC')]);

        $response = $this->get('/currently-issued')
            ->assertOk()
            ->assertSeeInOrder([
                '<td>'.$new->id.'</td>', '<td>01-Dec</td>', '<td>15-Dec</td>',
                '<td>'.$middle->id.'</td>', '<td>01-Nov</td>', '<td>15-Nov</td>',
                '<td>'.$old->id.'</td>', '<td>01-Oct</td>', '<td>15-Oct</td>',
            ], false);
        $this->assertSame([$new->id, $middle->id, $old->id], $this->listedIds($response));
    }

    public function test_currently_issued_page_lists_loan_whose_student_no_longer_exists(): void
    {
        // A8: antes era erro 500 ao montar o nome de um estudante apagado; a célula fica vazia.
        $this->withoutVite();
        $student = $this->student();
        $log = Logs::factory()->create(['student_id' => $student->student_id]);
        Student::whereKey($student->student_id)->delete();

        $this->get('/currently-issued')
            ->assertOk()
            ->assertSeeInOrder(['<td>'.$log->id.'</td>', '<td>'.$student->student_id.'</td>', '<td></td>', '<td>'], false);
    }

    public function test_currently_issued_page_lists_loan_whose_book_or_copy_no_longer_exists(): void
    {
        $this->withoutVite();
        $student = $this->student(['first_name' => 'Ana', 'last_name' => 'Souza']);
        $withoutBook = Logs::factory()->create(['student_id' => $student->student_id, 'issued_at' => '1700000002']);
        $withoutCopy = Logs::factory()->create(['student_id' => $student->student_id, 'issued_at' => '1700000001']);
        Books::whereKey(Issue::find($withoutBook->book_issue_id)->book_id)->delete();
        Issue::whereKey($withoutCopy->book_issue_id)->delete();

        $this->get('/currently-issued')
            ->assertOk()
            ->assertSeeInOrder([
                '<td>'.$withoutBook->id.'</td>', '<td>'.$withoutBook->book_issue_id.'</td>', '<td></td>', '<td>Ana Souza</td>',
                '<td>'.$withoutCopy->id.'</td>', '<td>'.$withoutCopy->book_issue_id.'</td>', '<td></td>', '<td>Ana Souza</td>',
            ], false);
    }

    public function test_currently_issued_page_runs_the_same_queries_whatever_the_number_of_loans(): void
    {
        $this->withoutVite();
        $queries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/currently-issued')->assertOk();

            return count(DB::getQueryLog());
        };

        Logs::factory()->create(['student_id' => $this->student()->student_id]);
        $withOneLoan = $queries();

        foreach (range(1, 4) as $i) {
            Logs::factory()->create(['student_id' => $this->student()->student_id]);
        }

        $this->assertSame($withOneLoan, $queries());
    }

    public function test_currently_issued_page_is_paginated(): void
    {
        $this->withoutVite();
        $student = $this->student();
        $logs = Logs::factory()->count(21)
            ->sequence(fn ($sequence) => ['issued_at' => (string) (1700000000 - $sequence->index)])
            ->create(['student_id' => $student->student_id]);

        $firstPage = $this->get('/currently-issued')
            ->assertOk()
            ->assertSee('/currently-issued?page=2', false);
        $this->assertSame($logs->take(20)->pluck('id')->all(), $this->listedIds($firstPage));

        $secondPage = $this->get('/currently-issued?page=2')
            ->assertOk()
            ->assertSee('<td>'.$logs[20]->id.'</td>', false);
        $this->assertSame([$logs[20]->id], $this->listedIds($secondPage));
    }

    public function test_currently_issued_page_keeps_ties_in_a_stable_order_across_pages(): void
    {
        // Empréstimos do mesmo segundo: o id desempata, e nenhum some nem se repete entre as páginas.
        $this->withoutVite();
        $student = $this->student();
        $logs = Logs::factory()->count(21)->create(['student_id' => $student->student_id, 'issued_at' => '1700000000']);

        $newestFirst = $logs->reverse()->pluck('id');
        $this->assertSame($newestFirst->take(20)->all(), $this->listedIds($this->get('/currently-issued')->assertOk()));
        $this->assertSame([$logs[0]->id], $this->listedIds($this->get('/currently-issued?page=2')->assertOk()));
    }

    public function test_currently_issued_page_with_malformed_or_out_of_range_page_does_not_fail(): void
    {
        $this->withoutVite();
        $log = Logs::factory()->create(['student_id' => $this->student()->student_id]);

        foreach (['page[]=2', 'page=abc', 'page=-1', 'page=0', 'page=1.5'] as $query) {
            $response = $this->get('/currently-issued?'.$query)
                ->assertOk()
                ->assertSee('<td>'.$log->id.'</td>', false);
            $this->assertSame([$log->id], $this->listedIds($response));
        }

        // Página fora do intervalo mostra a mensagem de lista vazia (comportamento aceito das listas paginadas).
        $response = $this->get('/currently-issued?page=99')
            ->assertOk()
            ->assertSee('No Logs');
        $this->assertSame([], $this->listedIds($response));
    }

    private function listedIds($response): array
    {
        return array_column($response->viewData('logs')->items(), 'id');
    }

    private function student(array $attributes = []): Student
    {
        // Sem curso: o auto incremento de branches não volta entre os testes, e students.branch é tinyint.
        return Student::factory()->create(['branch' => 0] + $attributes);
    }
}
