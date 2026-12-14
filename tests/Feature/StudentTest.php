<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Branch;
use App\Models\Loan;
use App\Models\Student;
use App\Models\StudentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Caracterização do StudentController: cadastro público, aprovação e
 * consultas do painel.
 */
class StudentTest extends TestCase
{
    use RefreshDatabase;

    public function test_approval_page_lists_only_students_waiting_for_approval(): void
    {
        // C8: a lista sai pronta do servidor em /students-for-approval, não mais do GET /student.
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create(['branch' => 'SI']);
        $category = StudentCategory::factory()->create(['category' => 'Graduacao']);
        $pending = Student::factory()->pending()->create([
            'first_name' => 'Ana', 'last_name' => 'Souza', 'roll_num' => '12', 'branch' => $branch->id,
            'category' => $category->cat_id, 'year' => 2024, 'email_id' => 'ana@example.com',
        ]);
        Student::factory()->create(['branch' => $branch->id, 'first_name' => 'Aprovado']);
        Student::factory()->rejected()->create(['branch' => $branch->id, 'first_name' => 'Rejeitado']);

        $this->get('/students-for-approval')
            ->assertOk()
            ->assertSeeInOrder([
                '<td>'.$pending->student_id.'</td>', '<td>Ana</td>', '<td>Souza</td>', '<td>12/SI/24</td>',
                '<td>SI</td>', '<td>Graduacao</td>', '>Approve</button>', '>Reject</button>',
            ], false)
            ->assertDontSee('ana@example.com')
            ->assertDontSee('Aprovado')
            ->assertDontSee('Rejeitado');
    }

    public function test_registered_students_page_lists_only_approved_students(): void
    {
        // C7: a lista sai pronta do servidor em /registered-students, não mais do GET /student/create.
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create(['branch' => 'SI']);
        $category = StudentCategory::factory()->create(['category' => 'Graduacao']);
        $approved = Student::factory()->create([
            'first_name' => 'Ana', 'last_name' => 'Souza', 'roll_num' => '12', 'branch' => $branch->id,
            'category' => $category->cat_id, 'year' => 2024, 'email_id' => 'ana@example.com',
        ]);
        Loan::factory()->count(2)->create(['student_id' => $approved->student_id]);
        Student::factory()->pending()->create(['first_name' => 'Pendente']);
        Student::factory()->rejected()->create(['first_name' => 'Rejeitado']);

        $this->get('/registered-students')
            ->assertOk()
            ->assertSeeInOrder([
                '<td>'.$approved->student_id.'</td>', '<td>Ana</td>', '<td>Souza</td>', '<td>12/SI/24</td>',
                '<td>SI</td>', '<td>Graduacao</td>', '<td>ana@example.com</td>', '<td>2</td>',
            ], false)
            ->assertDontSee('Pendente')
            ->assertDontSee('Rejeitado');
    }

    public function test_registered_students_page_filters_by_branch(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create();
        $inBranch = Student::factory()->create(['branch' => $branch->id, 'first_name' => 'Nocurso']);
        Student::factory()->create(['first_name' => 'Outrocurso']);

        $this->get('/registered-students?branch='.$branch->id)
            ->assertOk()
            ->assertSee('<option value="'.$branch->id.'" selected>', false)
            ->assertSee('<td>'.$inBranch->student_id.'</td>', false)
            ->assertSee('Nocurso')
            ->assertDontSee('Outrocurso');
    }

    public function test_approved_students_json_list_is_gone(): void
    {
        // C7: sem a rota student.create, "create" caía no show; desde o C11 sobra só o PUT /student/{id}.
        $this->actingAsLibrarian();
        $this->studentWithoutBranch();

        $this->ajax()->get('/student/create')->assertMethodNotAllowed();
    }

    public function test_approval_page_filters_by_branch(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create();
        $inBranch = Student::factory()->pending()->create(['branch' => $branch->id, 'first_name' => 'Nocurso']);
        $this->studentWithoutBranch(['status' => 'pending', 'first_name' => 'Outrocurso']);
        Student::factory()->create(['branch' => $branch->id, 'first_name' => 'Aprovado']);

        $this->get('/students-for-approval?branch='.$branch->id)
            ->assertOk()
            ->assertSee('<option value="'.$branch->id.'" selected>', false)
            ->assertSee('<td>'.$inBranch->student_id.'</td>', false)
            ->assertSee('Nocurso')
            ->assertDontSee('Outrocurso')
            ->assertDontSee('Aprovado');
    }

    public function test_pending_students_json_list_is_gone(): void
    {
        // C8: sem a rota student.index, não sobra rota em /student, só em /student/{id}.
        $this->actingAsLibrarian();
        Student::factory()->pending()->create();

        $this->ajax()->get('/student')->assertNotFound();
    }

    // C11: a ficha do estudante sai em /?student=..., no lugar do JSON do GET /student/{id}.
    private function studentPage(Student $student)
    {
        $this->withoutVite();

        return $this->get("/?student={$student->student_id}")->assertOk();
    }

    public function test_home_student_search_shows_pending_student(): void
    {
        $this->actingAsLibrarian();
        $student = Student::factory()->pending()->create([
            'roll_num' => '1001',
            'year' => 2025,
            'branch' => Branch::factory()->create(['id' => 1, 'branch' => 'SI'])->id,
            'category' => StudentCategory::factory()->create(['category' => 'Graduacao'])->cat_id,
        ]);

        $this->studentPage($student)
            ->assertSeeInOrder(['Student Details', 'Not Approved', 'Student Category</dt>', '<dd>Graduacao</dd>', 'Roll Number</dt>', '<dd>1001/SI/25</dd>'], false)
            ->assertDontSee('Rejected')
            ->assertDontSee('Number of Books Issued');
    }

    public function test_home_student_search_shows_rejected_student(): void
    {
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch(['status' => 'rejected']);

        $this->studentPage($student)
            ->assertSeeInOrder(['Student Details', 'Rejected', 'Student ID</dt>'], false)
            ->assertDontSee('Not Approved')
            ->assertDontSee('Number of Books Issued');
    }

    public function test_home_student_search_shows_approved_student_with_issued_books(): void
    {
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch();
        $book = Book::factory()->create(['title' => 'Dom Casmurro']);
        $log = Loan::factory()->create([
            'book_issue_id' => BookCopy::factory()->create(['book_id' => $book->book_id])->issue_id,
            'student_id' => $student->student_id,
            'issued_at' => '2026-11-20 12:00:00',
        ]);

        $this->studentPage($student)
            ->assertSeeInOrder([
                'Number of Books Issued</dt>', '<dd>1</dd>',
                "Issued Books' Details",
                'Issue ID</dt>', '<dd>'.$log->book_issue_id.'</dd>',
                'Name of Book</dt>', '<dd>Dom Casmurro</dd>',
                'Issued On</dt>', '<dd>20-Nov</dd>',
            ], false)
            ->assertDontSee('Not Approved');
    }

    public function test_home_student_search_shows_these_fields_in_this_order(): void
    {
        // Antes o teste travava a ordem das chaves do JSON; agora trava a ordem da ficha.
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch(['first_name' => 'Ana', 'last_name' => 'Souza', 'roll_num' => '1001']);
        Loan::factory()->create(['student_id' => $student->student_id]);

        $this->studentPage($student)->assertSeeInOrder([
            'Student Details', 'Student ID</dt>', '<dd>'.$student->student_id.'</dd>', 'Name of Student</dt>', '<dd>Ana Souza</dd>',
            'Student Category</dt>', 'Email ID</dt>', '<dd>'.$student->email_id.'</dd>', 'Roll Number</dt>', '<dd>1001/'.Branch::findOrFail($student->branch)->branch.'/24</dd>',
            'Number of Books Issued</dt>', "Issued Books' Details", 'Issue ID</dt>', 'Name of Book</dt>', 'Issued On</dt>',
        ], false);
    }

    public function test_home_student_search_counts_and_lists_every_open_loan(): void
    {
        // E7, mudança de propósito: até aqui a ficha mostrava só tantos empréstimos
        // quanto o contador books_issued dizia, mesmo havendo mais em aberto.
        // Agora o número é a contagem dos empréstimos, e a lista mostra todos.
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch();
        Loan::factory()->count(3)->create(['student_id' => $student->student_id]);

        $html = $this->studentPage($student)
            ->assertSeeInOrder(['Number of Books Issued</dt>', '<dd>3</dd>'], false)
            ->getContent();

        $this->assertSame(3, substr_count($html, 'Issue ID</dt>'));
    }

    public function test_home_student_search_lists_only_open_loans_newest_first(): void
    {
        // A7, mudança de propósito: antes a consulta não filtrava os devolvidos
        // e ordenava por created_at, sempre nulo. Este teste trava o contrário.
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch();
        $returned = Loan::factory()->create([
            'student_id' => $student->student_id,
            'issued_at' => '2026-11-01 12:00:00',
            'return_time' => '2026-11-05 12:00:00',
        ]);
        $older = Loan::factory()->create([
            'student_id' => $student->student_id,
            'issued_at' => '2026-11-10 12:00:00',
        ]);
        $newer = Loan::factory()->create([
            'student_id' => $student->student_id,
            'issued_at' => '2026-11-20 12:00:00',
        ]);

        $html = $this->studentPage($student)
            ->assertSeeInOrder(['<dd>'.$newer->book_issue_id.'</dd>', '<dd>20-Nov</dd>', '<dd>'.$older->book_issue_id.'</dd>', '<dd>10-Nov</dd>'], false)
            ->assertDontSee('<dd>'.$returned->book_issue_id.'</dd>', false)
            ->getContent();

        $this->assertSame(2, substr_count($html, 'Issue ID</dt>'));
    }

    public function test_home_student_search_shows_student_whose_branch_and_category_no_longer_exist(): void
    {
        // A8: antes era erro 500 ao ler o nome de uma relação nula; os nomes ficam em branco.
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch(['status' => 'pending', 'roll_num' => '1001']);
        Schema::withoutForeignKeyConstraints(function () use ($student) {
            Branch::whereKey($student->branch)->delete();
            StudentCategory::whereKey($student->category)->delete();
        });

        $this->studentPage($student)
            ->assertSee('<dd></dd>', false)
            ->assertSee('<dd>1001//24</dd>', false);
    }

    public function test_home_student_search_of_approved_student_without_open_loans_lists_no_loans(): void
    {
        // Só empréstimos já devolvidos: nenhum livro com o estudante.
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch();
        Loan::factory()->create(['student_id' => $student->student_id, 'return_time' => '2026-11-05 12:00:00']);

        $this->studentPage($student)
            ->assertSeeInOrder(['Number of Books Issued</dt>', '<dd>0</dd>'], false)
            ->assertDontSee("Issued Books' Details", false)
            ->assertDontSee('Issue ID');
    }

    public function test_home_student_search_with_unknown_student_shows_the_message(): void
    {
        // M1: era 500 com o trace do debug; era 404 em JSON até o C11 e agora é um alerta no módulo.
        $this->withoutVite();
        $this->actingAsLibrarian();

        $this->get('/?student=999')
            ->assertOk()
            ->assertSeeInOrder(['Enter Student ID', 'alert-error', 'Invalid Student ID'], false)
            ->assertDontSee('Student Details');
    }

    public function test_update_with_flag_1_approves(): void
    {
        // C8: o formulário volta para a lista de onde veio, com os filtros e a página.
        $this->actingAsLibrarian();
        $student = Student::factory()->pending()->create();
        $list = '/students-for-approval?branch='.$student->branch.'&page=2';

        $this->from($list)
            ->put("/student/{$student->student_id}", ['flag' => '1'])
            ->assertRedirect($list)
            ->assertSessionHas('global', "Student's approval/rejection status successfully changed.")
            ->assertSessionMissing('error');

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'status' => 'approved']);
    }

    public function test_update_with_flag_0_rejects(): void
    {
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch(['status' => 'pending']);

        $this->from('/students-for-approval')
            ->put("/student/{$student->student_id}", ['flag' => '0'])
            ->assertRedirect('/students-for-approval')
            ->assertSessionHas('global', "Student's approval/rejection status successfully changed.");

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'status' => 'rejected']);
    }

    public static function decidedStudents(): array
    {
        return [
            'aprovado, aprovar de novo' => [['status' => 'approved'], '1'],
            'aprovado, rejeitar' => [['status' => 'approved'], '0'],
            'rejeitado, aprovar' => [['status' => 'rejected'], '1'],
            'rejeitado, rejeitar de novo' => [['status' => 'rejected'], '0'],
        ];
    }

    #[DataProvider('decidedStudents')]
    public function test_update_only_accepts_pending_students(array $status, string $flag): void
    {
        // A5: antes, um rejeitado podia ser aprovado e ficava com approved=1 e rejected=1.
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch($status);

        $this->from('/students-for-approval')
            ->put("/student/{$student->student_id}", ['flag' => $flag])
            ->assertRedirect('/students-for-approval')
            ->assertSessionHas('error', 'Student is not waiting for approval')
            ->assertSessionMissing('global');

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id] + $status);
    }

    public static function invalidFlags(): array
    {
        return [
            'sem flag' => [[]],
            'texto' => [['flag' => 'abc']],
            'número fora de 0 e 1' => [['flag' => '2']],
            'lista' => [['flag' => ['1']]],
        ];
    }

    #[DataProvider('invalidFlags')]
    public function test_update_with_invalid_flag_returns_with_the_error_and_changes_nothing(array $data): void
    {
        // Mudança de propósito (M1): antes, "abc" aprovava e a falta do flag rejeitava.
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch(['status' => 'pending']);

        $this->from('/students-for-approval')
            ->put("/student/{$student->student_id}", $data)
            ->assertRedirect('/students-for-approval')
            ->assertSessionHasErrors('flag')
            ->assertSessionMissing('global');

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'status' => 'pending']);
    }

    public function test_update_unknown_student_returns_with_the_error_even_without_flag(): void
    {
        // Procura o aluno antes de validar o flag, como antes: aluno inexistente é o erro que aparece.
        $this->actingAsLibrarian();

        $this->from('/students-for-approval')
            ->put('/student/999')
            ->assertRedirect('/students-for-approval')
            ->assertSessionHas('error', 'Invalid Student ID')
            ->assertSessionHasNoErrors();
    }

    public static function nonNumericIds(): array
    {
        return [
            'número com texto' => ['{id}abc'],
            'decimal' => ['{id}.0'],
            'notação científica' => ['{id}e0'],
            'negativo' => ['-{id}'],
            'texto' => ['abc'],
        ];
    }

    #[DataProvider('nonNumericIds')]
    public function test_update_with_non_numeric_id_returns_with_the_error_and_changes_nothing(string $id): void
    {
        // O MySQL leria "1abc" como 1; o id tem de ser só dígitos.
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch(['status' => 'pending']);

        $this->from('/students-for-approval')
            ->put('/student/'.str_replace('{id}', (string) $student->student_id, $id), ['flag' => '1'])
            ->assertRedirect('/students-for-approval')
            ->assertSessionHas('error', 'Invalid Student ID');

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'status' => 'pending']);
    }

    public function test_update_redirects_visitors_to_sign_in(): void
    {
        $student = $this->studentWithoutBranch(['status' => 'pending']);

        $this->put("/student/{$student->student_id}", ['flag' => '1'])->assertRedirect('/sign-in');

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'status' => 'pending']);
    }

    public static function removedResourceRoutes(): array
    {
        return [
            'index (GET /student)' => ['get', '/student', 404],
            'show (GET /student/{id})' => ['get', '/student/{id}', 405],
            'store (POST /student)' => ['post', '/student', 404],
            'edit (GET /student/{id}/edit)' => ['get', '/student/{id}/edit', 404],
            'destroy (DELETE /student/{id})' => ['delete', '/student/{id}', 405],
        ];
    }

    #[DataProvider('removedResourceRoutes')]
    public function test_resource_routes_without_implementation_no_longer_exist(string $method, string $uri, int $status): void
    {
        // Antes respondiam 200 vazio; POST /student era 405 até o C8 tirar o index, a última rota em /student.
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch();

        $this->ajax()->{$method}(str_replace('{id}', (string) $student->student_id, $uri))->assertStatus($status);
    }

    public function test_public_registration_creates_pending_student(): void
    {
        $branch = Branch::factory()->create();
        $category = StudentCategory::factory()->create();

        $this->post('/student-registration', [
            'first' => 'Ana',
            'last' => 'Souza',
            'rollnumber' => '1001',
            'branch' => $branch->id,
            'year' => '2024',
            'email' => 'ana@example.com',
            'category' => $category->cat_id,
        ])->assertRedirect('/student-registration')
            ->assertSessionHas('global', 'Your request has been raised, you will be soon approved!');

        $this->assertDatabaseHas('students', [
            'first_name' => 'Ana',
            'email_id' => 'ana@example.com',
            'status' => 'pending',
        ]);
    }

    public function test_public_registration_rejects_names_with_spaces(): void
    {
        $this->post('/student-registration', [
            'first' => 'Ana Maria',
            'last' => 'Souza',
            'rollnumber' => '1001',
            'branch' => '1',
            'year' => '2024',
            'email' => 'ana@example.com',
            'category' => '1',
        ])->assertRedirect('/student-registration')
            ->assertSessionHasErrors('first');

        $this->assertDatabaseCount('students', 0);
    }

    public function test_invalid_registration_returns_to_the_form_with_the_typed_input(): void
    {
        // Mesmo vindo de outra página, volta para o formulário com o que foi digitado.
        $this->from('/book')
            ->post('/student-registration', [
                'first' => 'Ana Maria',
                'last' => 'Souza',
                'email' => 'ana@example.com',
            ])->assertRedirect('/student-registration')
            ->assertSessionHasErrors(['first', 'rollnumber', 'branch', 'year', 'category'])
            ->assertSessionHasInput('last', 'Souza')
            ->assertSessionHasInput('email', 'ana@example.com');
    }

    public function test_invalid_registration_redirects_even_when_the_request_asks_for_json(): void
    {
        // O controller antigo redirecionava sempre, mesmo em chamadas AJAX.
        $this->ajax()
            ->post('/student-registration', ['first' => 'Ana Maria'])
            ->assertRedirect('/student-registration')
            ->assertSessionHasErrors('first');
    }

    // O curso de students é tinyint, e o auto incremento do MySQL não volta entre os testes.
    private function studentWithoutBranch(array $attributes = []): Student
    {
        return Student::factory()->create($attributes);
    }
}
