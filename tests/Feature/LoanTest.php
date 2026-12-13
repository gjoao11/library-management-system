<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Student;
use App\Models\StudentCategory;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Caracterização do LogController: empréstimo e devolução (/issue-return) e a tela /currently-issued. */
class LoanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsLibrarian();
    }

    private function issue(array $data)
    {
        return $this->from('/issue-return')->post('/issue-log', ['data' => $data]);
    }

    private function returnCopy(array $data)
    {
        return $this->from('/issue-return')->post('/issue-log/return', ['data' => $data]);
    }

    public function test_issues_available_copy_to_approved_student(): void
    {
        $student = $this->student();
        $copy = BookCopy::factory()->create();

        $this->issue(['bookID' => $copy->issue_id, 'studentID' => $student->student_id])
            ->assertRedirect(route('issue-return'))
            ->assertSessionHas('issue_success', 'Successfully Issued')
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('issue_error');

        $this->assertDatabaseHas('book_issue_log', [
            'book_issue_id' => $copy->issue_id,
            'student_id' => $student->student_id,
            'return_time' => '0',
        ]);
        $this->assertSame(0, $copy->fresh()->available_status);
        $this->assertSame(1, $student->fresh()->books_issued);
    }

    public static function issueRuleViolations(): array
    {
        return [
            'aluno inexistente' => ['unknownStudent', 'Invalid Student ID'],
            'aluno pendente' => ['pendingStudent', 'Student still not approved by Admin Librarian'],
            'aluno rejeitado' => ['rejectedStudent', 'Student still not approved by Admin Librarian'],
            'categoria inexistente' => ['studentWithoutCategory', 'Invalid Student Category'],
            'acima do limite da categoria' => ['studentAtTheLimit', 'Student cannot issue any more books'],
            'exemplar inexistente' => ['unknownCopy', 'Invalid Book Issue ID'],
            'exemplar já emprestado' => ['lentCopy', 'Book not available for issue'],
        ];
    }

    #[DataProvider('issueRuleViolations')]
    public function test_does_not_issue_when_a_rule_fails_and_returns_with_the_message(string $case, string $message): void
    {
        // C10: as regras do IssueBookService voltam como mensagem na sessão, sem página de erro.
        [$copyId, $studentId] = $this->issueCase($case);
        $before = Student::whereKey($studentId)->value('books_issued');

        $this->issue(['bookID' => $copyId, 'studentID' => $studentId])
            ->assertRedirect(route('issue-return'))
            ->assertSessionHas('issue_error', $message)
            ->assertSessionHasInput('data', ['bookID' => $copyId, 'studentID' => $studentId])
            ->assertSessionMissing('issue_success')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('book_issue_log', 0);
        $this->assertSame($before, Student::whereKey($studentId)->value('books_issued'));
    }

    public static function malformedIds(): array
    {
        return [
            'vazio' => [''],
            'texto' => ['abc'],
            'dígitos e texto' => ['7abc'],
            'decimal' => ['1.5'],
            'lista' => [['1']],
            'maior que o inteiro do PHP' => ['99999999999999999999'],
            // A regra integer recusa zero à esquerda e notação científica (o ctype_digit antigo aceitava 007).
            'zero à esquerda' => ['007'],
            'notação científica' => ['1e3'],
        ];
    }

    #[DataProvider('malformedIds')]
    public function test_does_not_issue_with_malformed_ids(string|array $id): void
    {
        // O "Invalid Data" do navegador virou validação do servidor, com o erro embaixo do campo.
        $student = $this->student();
        $copy = BookCopy::factory()->create();

        $this->issue(['bookID' => $id, 'studentID' => $student->student_id])
            ->assertRedirect(route('issue-return'))
            ->assertSessionHasErrorsIn('issue', ['data.bookID'])
            ->assertSessionDoesntHaveErrors(['data.studentID'], null, 'issue')
            ->assertSessionMissing('issue_error');

        $this->issue(['bookID' => $copy->issue_id, 'studentID' => $id])
            ->assertRedirect(route('issue-return'))
            ->assertSessionHasErrorsIn('issue', ['data.studentID'])
            ->assertSessionDoesntHaveErrors(['data.bookID'], null, 'issue');

        $this->assertDatabaseCount('book_issue_log', 0);
        $this->assertSame(1, $copy->fresh()->available_status);
    }

    public function test_does_not_issue_without_the_fields(): void
    {
        $this->from('/issue-return')->post('/issue-log')
            ->assertRedirect(route('issue-return'))
            ->assertSessionHasErrorsIn('issue', [
                'data.studentID' => 'The Student ID field is required.',
                'data.bookID' => 'The Book ID field is required.',
            ]);

        $this->from('/issue-return')->post('/issue-log', ['data' => 'abc'])
            ->assertRedirect(route('issue-return'))
            ->assertSessionHasErrorsIn('issue', ['data.studentID', 'data.bookID']);

        $this->assertDatabaseCount('book_issue_log', 0);
    }

    public function test_negative_ids_pass_validation_and_fail_on_the_rules(): void
    {
        $student = $this->student();
        $copy = BookCopy::factory()->create();

        $this->issue(['bookID' => $copy->issue_id, 'studentID' => '-1'])
            ->assertSessionHas('issue_error', 'Invalid Student ID');
        $this->issue(['bookID' => '-1', 'studentID' => $student->student_id])
            ->assertSessionHas('issue_error', 'Invalid Book Issue ID');
        $this->returnCopy(['bookID' => '-1'])
            ->assertSessionHas('return_error', 'Invalid Book ID entered or book already returned');

        $this->assertDatabaseCount('book_issue_log', 0);
    }

    public function test_returns_lent_copy(): void
    {
        // C10: o id do exemplar (não do empréstimo) vai no corpo, em data[bookID].
        $student = $this->student(['books_issued' => 1]);
        $log = Loan::factory()->create(['student_id' => $student->student_id]);

        $this->returnCopy(['bookID' => $log->book_issue_id])
            ->assertRedirect(route('issue-return'))
            ->assertSessionHas('return_success', 'Successfully returned')
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('return_error');

        $this->assertNotSame('0', $log->fresh()->return_time);
        $this->assertSame(1, BookCopy::find($log->book_issue_id)->available_status);
        $this->assertSame(0, $student->fresh()->books_issued);
    }

    public function test_does_not_return_copy_that_is_not_lent(): void
    {
        $student = $this->student();
        $available = BookCopy::factory()->create();
        $returned = Loan::factory()->create(['student_id' => $student->student_id, 'return_time' => '1700000000']);

        foreach ([$available->issue_id, $returned->book_issue_id, 999] as $copyId) {
            $this->returnCopy(['bookID' => $copyId])
                ->assertRedirect(route('issue-return'))
                ->assertSessionHas('return_error', 'Invalid Book ID entered or book already returned')
                ->assertSessionHasInput('data', ['bookID' => $copyId])
                ->assertSessionMissing('return_success')
                ->assertSessionHasNoErrors();
        }

        $this->assertSame('1700000000', $returned->fresh()->return_time);
        $this->assertSame(1, $available->fresh()->available_status);
    }

    public function test_returning_twice_shows_already_returned_the_second_time(): void
    {
        $student = $this->student(['books_issued' => 1]);
        $log = Loan::factory()->create(['student_id' => $student->student_id]);

        $this->returnCopy(['bookID' => $log->book_issue_id])->assertSessionHas('return_success');
        $this->returnCopy(['bookID' => $log->book_issue_id])
            ->assertSessionHas('return_error', 'Invalid Book ID entered or book already returned');

        $this->assertSame(0, $student->fresh()->books_issued);
    }

    #[DataProvider('malformedIds')]
    public function test_does_not_return_with_malformed_id(string|array $id): void
    {
        // Antes o id ia na URL e era conferido com ctype_digit; "7abc" não vira o exemplar 7.
        $student = $this->student(['books_issued' => 1]);
        $log = Loan::factory()->create(['student_id' => $student->student_id, 'book_issue_id' => BookCopy::factory()->unavailable()->create(['issue_id' => 7])->issue_id]);

        $this->returnCopy(['bookID' => $id])
            ->assertRedirect(route('issue-return'))
            ->assertSessionHasErrorsIn('return', ['data.bookID'])
            ->assertSessionMissing('return_error')
            ->assertSessionMissing('return_success');

        $this->assertSame('0', $log->fresh()->return_time);
        $this->assertSame(1, $student->fresh()->books_issued);
    }

    public function test_return_accepts_a_plus_sign_before_the_id(): void
    {
        // Comportamento atual: a regra integer aceita "+7" (o ctype_digit antigo recusava) e devolve o exemplar 7.
        $student = $this->student(['books_issued' => 1]);
        $log = Loan::factory()->create(['student_id' => $student->student_id, 'book_issue_id' => BookCopy::factory()->unavailable()->create(['issue_id' => 7])->issue_id]);

        $this->returnCopy(['bookID' => '+7'])
            ->assertRedirect(route('issue-return'))
            ->assertSessionHas('return_success', 'Successfully returned')
            ->assertSessionHasNoErrors();

        $this->assertNotSame('0', $log->fresh()->return_time);
        $this->assertSame(1, BookCopy::find(7)->available_status);
    }

    public function test_does_not_return_without_the_field(): void
    {
        $this->from('/issue-return')->post('/issue-log/return')
            ->assertRedirect(route('issue-return'))
            ->assertSessionHasErrorsIn('return', ['data.bookID' => 'The Book ID field is required.']);
    }

    public function test_return_with_the_id_in_the_url_is_gone(): void
    {
        // C10: o POST /issue-log/{id}/return saiu; a devolução é o POST /issue-log/return.
        $student = $this->student(['books_issued' => 1]);
        $log = Loan::factory()->create(['student_id' => $student->student_id]);

        $this->post("/issue-log/{$log->book_issue_id}/return")->assertNotFound();
        $this->get('/issue-log/return')->assertMethodNotAllowed();

        $this->assertSame('0', $log->fresh()->return_time);
    }

    public function test_loan_forms_require_a_csrf_token(): void
    {
        // Os testes desligam o CSRF; aqui ele volta a valer, como no navegador.
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
        $student = $this->student(['books_issued' => 1]);
        $log = Loan::factory()->create(['student_id' => $student->student_id]);
        $copy = BookCopy::factory()->create();

        $this->post('/issue-log', ['data' => ['bookID' => $copy->issue_id, 'studentID' => $student->student_id]])->assertStatus(419);
        $this->post('/issue-log/return', ['data' => ['bookID' => $log->book_issue_id]])->assertStatus(419);

        $this->assertDatabaseCount('book_issue_log', 1);
        $this->assertSame('0', $log->fresh()->return_time);
    }

    public function test_loan_forms_redirect_visitors_to_sign_in(): void
    {
        Auth::logout();
        $student = $this->student(['books_issued' => 1]);
        $log = Loan::factory()->create(['student_id' => $student->student_id]);
        $copy = BookCopy::factory()->create();

        $this->issue(['bookID' => $copy->issue_id, 'studentID' => $student->student_id])->assertRedirect('/sign-in');
        $this->returnCopy(['bookID' => $log->book_issue_id])->assertRedirect('/sign-in');

        $this->assertDatabaseCount('book_issue_log', 1);
        $this->assertSame('0', $log->fresh()->return_time);
    }

    public function test_get_edit_no_longer_returns_copy(): void
    {
        $student = Student::factory()->create(['books_issued' => 1]);
        $log = Loan::factory()->create(['student_id' => $student->student_id]);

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
        $log = Loan::factory()->create();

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
        $book = Book::factory()->create(['title' => 'Dom Casmurro']);
        $copy = BookCopy::factory()->unavailable()->create(['book_id' => $book->book_id]);
        $log = Loan::factory()->create([
            'book_issue_id' => $copy->issue_id,
            'student_id' => $student->student_id,
            'issued_at' => (string) strtotime('2026-11-20 12:00:00 UTC'),
        ]);
        $returned = Loan::factory()->create(['student_id' => $student->student_id, 'return_time' => (string) time()]);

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
        $old = Loan::factory()->create(['student_id' => $student->student_id, 'issued_at' => (string) strtotime('2026-10-01 12:00:00 UTC')]);
        $new = Loan::factory()->create(['student_id' => $student->student_id, 'issued_at' => (string) strtotime('2026-12-01 12:00:00 UTC')]);
        $middle = Loan::factory()->create(['student_id' => $student->student_id, 'issued_at' => (string) strtotime('2026-11-01 12:00:00 UTC')]);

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
        $log = Loan::factory()->create(['student_id' => $student->student_id]);
        Schema::withoutForeignKeyConstraints(fn () => Student::whereKey($student->student_id)->delete());

        $this->get('/currently-issued')
            ->assertOk()
            ->assertSeeInOrder(['<td>'.$log->id.'</td>', '<td>'.$student->student_id.'</td>', '<td></td>', '<td>'], false);
    }

    public function test_currently_issued_page_lists_loan_whose_book_or_copy_no_longer_exists(): void
    {
        $this->withoutVite();
        $student = $this->student(['first_name' => 'Ana', 'last_name' => 'Souza']);
        $withoutBook = Loan::factory()->create(['student_id' => $student->student_id, 'issued_at' => '1700000002']);
        $withoutCopy = Loan::factory()->create(['student_id' => $student->student_id, 'issued_at' => '1700000001']);
        Schema::withoutForeignKeyConstraints(function () use ($withoutBook, $withoutCopy) {
            Book::whereKey(BookCopy::find($withoutBook->book_issue_id)->book_id)->delete();
            BookCopy::whereKey($withoutCopy->book_issue_id)->delete();
        });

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

        Loan::factory()->create(['student_id' => $this->student()->student_id]);
        $withOneLoan = $queries();

        foreach (range(1, 4) as $i) {
            Loan::factory()->create(['student_id' => $this->student()->student_id]);
        }

        $this->assertSame($withOneLoan, $queries());
    }

    public function test_currently_issued_page_is_paginated(): void
    {
        $this->withoutVite();
        $student = $this->student();
        $logs = Loan::factory()->count(21)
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
        $logs = Loan::factory()->count(21)->create(['student_id' => $student->student_id, 'issued_at' => '1700000000']);

        $newestFirst = $logs->reverse()->pluck('id');
        $this->assertSame($newestFirst->take(20)->all(), $this->listedIds($this->get('/currently-issued')->assertOk()));
        $this->assertSame([$logs[0]->id], $this->listedIds($this->get('/currently-issued?page=2')->assertOk()));
    }

    public function test_currently_issued_page_with_malformed_or_out_of_range_page_does_not_fail(): void
    {
        $this->withoutVite();
        $log = Loan::factory()->create(['student_id' => $this->student()->student_id]);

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

    // C10: o empréstimo e a devolução saíram do layout antigo do painel (jQuery e AJAX) para o x-layouts.panel.
    public function test_issue_return_page_uses_the_new_layout_with_the_same_texts(): void
    {
        $this->withoutVite();

        $this->get('/issue-return')
            ->assertOk()
            ->assertSee('<title>Automated Library Management System</title>', false)
            ->assertSeeInOrder(['href="'.route('issue-return').'"', 'class="menu-active"', 'Issue / Return Books'], false)
            ->assertSeeInOrder([
                'action="'.route('issue-log.store').'" method="POST"', 'name="_token"', 'Issue a new Book',
                'for="issue-student-id">Student ID</label>', 'type="number"', 'id="issue-student-id"', 'name="data[studentID]"', 'placeholder="Enter the student code here"',
                'for="issue-book-id">Book ID</label>', 'type="number"', 'id="issue-book-id"', 'name="data[bookID]"', 'placeholder="Enter the book code here"',
                'Issue Book',
                'action="'.route('issue-log-return').'" method="POST"', 'name="_token"', 'Return a Book',
                'for="return-book-id">Book ID</label>', 'type="number"', 'id="return-book-id"', 'name="data[bookID]"', 'placeholder="Enter the book code here"',
                'Return Book',
            ], false)
            ->assertDontSee('role="alert"', false)
            ->assertDontSee('text-error', false)
            ->assertDontSee('script.logs.js', false)
            ->assertDontSee('static/scripts/jquery', false);
    }

    public function test_issue_return_buttons_are_disabled_on_the_first_submit(): void
    {
        // Um duplo clique emprestaria duas vezes ou mostraria "already returned".
        $this->withoutVite();

        $response = $this->get('/issue-return')->assertOk();

        $this->assertSame(2, substr_count($response->getContent(), 'x-data="{ sending: false }" x-on:submit="sending ? $event.preventDefault() : sending = true" x-on:pageshow.window="if ($event.persisted) sending = false"'));
        $response->assertSeeInOrder(['x-bind:disabled="sending"', 'Issue Book', 'x-bind:disabled="sending"', 'Return Book'], false);
    }

    public function test_issuing_from_the_page_shows_the_success_in_the_issue_card(): void
    {
        $this->withoutVite();
        $student = $this->student();
        $copy = BookCopy::factory()->create();

        $page = $this->followingRedirects()
            ->issue(['bookID' => $copy->issue_id, 'studentID' => $student->student_id])
            ->assertOk();

        $this->assertStringContainsString('Successfully Issued', $this->formText($page, route('issue-log.store')));
        $this->assertStringNotContainsString('Successfully Issued', $this->formText($page, route('issue-log-return')));
        $page->assertSee('alert-success', false);
        $this->assertSame(['issue-student-id' => '', 'issue-book-id' => '', 'return-book-id' => ''], $this->fieldValues($page));
    }

    public function test_issue_rule_error_shows_in_the_issue_card_and_keeps_what_was_typed(): void
    {
        $this->withoutVite();
        $copy = BookCopy::factory()->create();

        $page = $this->followingRedirects()
            ->issue(['bookID' => $copy->issue_id, 'studentID' => 999])
            ->assertOk();

        $this->assertStringContainsString('Invalid Student ID', $this->formText($page, route('issue-log.store')));
        $this->assertStringNotContainsString('Invalid Student ID', $this->formText($page, route('issue-log-return')));
        $page->assertSee('alert-error', false);
        $this->assertSame(['issue-student-id' => '999', 'issue-book-id' => (string) $copy->issue_id, 'return-book-id' => ''], $this->fieldValues($page));
    }

    public function test_issue_validation_errors_show_under_the_fields_of_the_issue_card(): void
    {
        $this->withoutVite();

        $page = $this->followingRedirects()
            ->issue(['bookID' => '7abc', 'studentID' => ''])
            ->assertOk()
            ->assertSee('<p id="issue-student-id-error" class="text-error">The Student ID field is required.</p>', false)
            ->assertSee('<p id="issue-book-id-error" class="text-error">The Book ID field must be an integer.</p>', false)
            ->assertSee('aria-describedby="issue-book-id-error"', false)
            ->assertDontSee('return-book-id-error', false)
            ->assertDontSee('role="alert"', false);

        $this->assertSame(['issue-student-id' => '', 'issue-book-id' => '7abc', 'return-book-id' => ''], $this->fieldValues($page));
    }

    public function test_returning_from_the_page_shows_the_success_in_the_return_card(): void
    {
        $this->withoutVite();
        $student = $this->student(['books_issued' => 1]);
        $log = Loan::factory()->create(['student_id' => $student->student_id]);

        $page = $this->followingRedirects()
            ->returnCopy(['bookID' => $log->book_issue_id])
            ->assertOk();

        $this->assertStringContainsString('Successfully returned', $this->formText($page, route('issue-log-return')));
        $this->assertStringNotContainsString('Successfully returned', $this->formText($page, route('issue-log.store')));
        $this->assertSame(['issue-student-id' => '', 'issue-book-id' => '', 'return-book-id' => ''], $this->fieldValues($page));
    }

    public function test_return_errors_show_in_the_return_card_and_keep_what_was_typed(): void
    {
        $this->withoutVite();
        $copy = BookCopy::factory()->create();

        $page = $this->followingRedirects()
            ->returnCopy(['bookID' => $copy->issue_id])
            ->assertOk();

        $this->assertStringContainsString('Invalid Book ID entered or book already returned', $this->formText($page, route('issue-log-return')));
        $this->assertStringNotContainsString('Invalid Book ID entered', $this->formText($page, route('issue-log.store')));
        $this->assertSame(['issue-student-id' => '', 'issue-book-id' => '', 'return-book-id' => (string) $copy->issue_id], $this->fieldValues($page));

        // Os dois formulários mandam data[bookID]; o erro de validação fica só no card da devolução.
        $page = $this->followingRedirects()
            ->returnCopy(['bookID' => 'abc'])
            ->assertOk()
            ->assertSee('<p id="return-book-id-error" class="text-error">The Book ID field must be an integer.</p>', false)
            ->assertDontSee('issue-book-id-error', false);
        $this->assertSame(['issue-student-id' => '', 'issue-book-id' => '', 'return-book-id' => 'abc'], $this->fieldValues($page));
    }

    public function test_issue_return_page_with_list_values_does_not_fail(): void
    {
        $this->withoutVite();

        foreach ([fn () => $this->followingRedirects()->issue(['bookID' => ['1'], 'studentID' => ['1']]), fn () => $this->followingRedirects()->returnCopy(['bookID' => ['1']])] as $send) {
            $page = $send()->assertOk()->assertSee('The Book ID field must be an integer.');
            $this->assertSame(['issue-student-id' => '', 'issue-book-id' => '', 'return-book-id' => ''], $this->fieldValues($page));
        }
    }

    private function issueCase(string $case): array
    {
        $copy = BookCopy::factory()->create();

        return match ($case) {
            'unknownStudent' => [$copy->issue_id, 999],
            'pendingStudent' => [$copy->issue_id, $this->student(['approved' => 0])->student_id],
            'rejectedStudent' => [$copy->issue_id, $this->student(['approved' => 0, 'rejected' => 1])->student_id],
            'studentWithoutCategory' => [$copy->issue_id, Schema::withoutForeignKeyConstraints(fn () => $this->student(['category' => 999]))->student_id],
            'studentAtTheLimit' => [$copy->issue_id, $this->student([
                'category' => StudentCategory::factory()->create(['max_allowed' => 2])->cat_id,
                'books_issued' => 2,
            ])->student_id],
            'unknownCopy' => [999, $this->student()->student_id],
            'lentCopy' => [BookCopy::factory()->unavailable()->create()->issue_id, $this->student()->student_id],
        };
    }

    private function formText($response, string $action): string
    {
        $form = (new \DOMXPath($this->dom($response)))->query('//form[@action="'.$action.'"]')->item(0);
        $this->assertNotNull($form, "Formulário $action não encontrado.");

        return $form->textContent;
    }

    private function fieldValues($response): array
    {
        $dom = $this->dom($response);

        return collect(['issue-student-id', 'issue-book-id', 'return-book-id'])
            ->mapWithKeys(fn ($id) => [$id => $dom->getElementById($id)?->getAttribute('value')])
            ->all();
    }

    private function dom($response): \DOMDocument
    {
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($response->getContent());
        libxml_clear_errors();

        return $dom;
    }

    private function listedIds($response): array
    {
        return array_column($response->viewData('logs')->items(), 'id');
    }

    private function student(array $attributes = []): Student
    {
        // Sem curso: o auto incremento de branches não volta entre os testes, e students.branch é tinyint.
        return Student::factory()->create($attributes);
    }
}
