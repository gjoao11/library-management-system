<?php

namespace Tests\Feature;

use App\Models\Books;
use App\Models\Branch;
use App\Models\Issue;
use App\Models\Logs;
use App\Models\Student;
use App\Models\StudentCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $category = StudentCategories::factory()->create(['category' => 'Graduacao']);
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
        $category = StudentCategories::factory()->create(['category' => 'Graduacao']);
        $approved = Student::factory()->create([
            'first_name' => 'Ana', 'last_name' => 'Souza', 'roll_num' => '12', 'branch' => $branch->id,
            'category' => $category->cat_id, 'year' => 2024, 'email_id' => 'ana@example.com', 'books_issued' => 2,
        ]);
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
        // C7: sem a rota student.create, "create" cai no show como um id que não existe.
        $this->actingAsLibrarian();
        Student::factory()->create();

        $this->ajax()->get('/student/create')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Invalid Student ID']);
    }

    public function test_approval_page_filters_by_branch(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create();
        $inBranch = Student::factory()->pending()->create(['branch' => $branch->id, 'first_name' => 'Nocurso']);
        $this->studentWithoutBranch(['approved' => 0, 'first_name' => 'Outrocurso']);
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

    public function test_show_pending_student(): void
    {
        $this->actingAsLibrarian();
        $student = Student::factory()->pending()->create([
            'year' => 2025,
            'branch' => Branch::factory()->create(['branch' => 'SI'])->id,
            'category' => StudentCategories::factory()->create(['category' => 'Graduacao'])->cat_id,
        ]);

        $this->ajax()->get("/student/{$student->student_id}")
            ->assertOk()
            ->assertJsonPath('approved', false)
            ->assertJsonPath('year', 25)
            ->assertJsonPath('branch', 'SI')
            ->assertJsonPath('category', 'Graduacao')
            ->assertJsonMissingPath('rejected')
            ->assertJsonMissingPath('books_issued');
    }

    public function test_show_rejected_student(): void
    {
        $this->actingAsLibrarian();
        $student = Student::factory()->rejected()->create();

        $this->ajax()->get("/student/{$student->student_id}")
            ->assertOk()
            ->assertJsonPath('rejected', true)
            ->assertJsonMissingPath('approved');
    }

    public function test_show_approved_student_with_issued_books(): void
    {
        $this->actingAsLibrarian();
        $student = Student::factory()->create(['books_issued' => 1]);
        $book = Books::factory()->create(['title' => 'Dom Casmurro']);
        Logs::factory()->create([
            'book_issue_id' => Issue::factory()->unavailable()->create(['book_id' => $book->book_id])->issue_id,
            'student_id' => $student->student_id,
            'issued_at' => (string) strtotime('2026-11-20 12:00:00 UTC'),
        ]);

        $this->ajax()->get("/student/{$student->student_id}")
            ->assertOk()
            ->assertJsonPath('books_issued', 1)
            ->assertJsonMissingPath('approved')
            ->assertJsonPath('issued_books.0.name', 'Dom Casmurro')
            ->assertJsonPath('issued_books.0.issued_at', '20-Nov');
    }

    public function test_show_approved_student_has_exactly_these_keys_in_this_order(): void
    {
        $this->actingAsLibrarian();
        $student = Student::factory()->create(['books_issued' => 1]);
        Logs::factory()->create(['student_id' => $student->student_id]);

        $json = $this->ajax()->get("/student/{$student->student_id}")->assertOk()->json();

        $this->assertSame(
            ['student_id', 'first_name', 'last_name', 'category', 'roll_num', 'branch', 'year', 'books_issued', 'email_id', 'created_at', 'updated_at', 'issued_books'],
            array_keys($json),
        );
        $this->assertSame(['book_issue_id', 'issued_at', 'name'], array_keys($json['issued_books'][0]));
    }

    public function test_show_lists_as_many_loans_as_books_issued_says(): void
    {
        // Herdado do legado: o limite continua sendo o books_issued.
        $this->actingAsLibrarian();
        $student = Student::factory()->create(['books_issued' => 2]);
        $loans = Logs::factory()->count(3)->create(['student_id' => $student->student_id]);

        $issued = $this->ajax()->get("/student/{$student->student_id}")->assertOk()->json('issued_books');

        $this->assertCount(2, $issued);
        $this->assertEmpty(array_diff(array_column($issued, 'book_issue_id'), $loans->pluck('book_issue_id')->all()));
    }

    public function test_show_lists_only_open_loans_newest_first(): void
    {
        // A7, mudança de propósito: antes a consulta não filtrava os devolvidos
        // e ordenava por created_at, sempre nulo. Este teste trava o contrário.
        $this->actingAsLibrarian();
        $student = Student::factory()->create(['books_issued' => 2]);
        $returned = Logs::factory()->create([
            'student_id' => $student->student_id,
            'issued_at' => (string) strtotime('2026-11-01 12:00:00 UTC'),
            'return_time' => (string) strtotime('2026-11-05 12:00:00 UTC'),
        ]);
        $older = Logs::factory()->create([
            'student_id' => $student->student_id,
            'issued_at' => (string) strtotime('2026-11-10 12:00:00 UTC'),
        ]);
        $newer = Logs::factory()->create([
            'student_id' => $student->student_id,
            'issued_at' => (string) strtotime('2026-11-20 12:00:00 UTC'),
        ]);

        $issued = $this->ajax()->get("/student/{$student->student_id}")->assertOk()->json('issued_books');

        $this->assertSame([$newer->book_issue_id, $older->book_issue_id], array_column($issued, 'book_issue_id'));
        $this->assertNotContains($returned->book_issue_id, array_column($issued, 'book_issue_id'));
    }

    public function test_show_student_whose_branch_and_category_no_longer_exist(): void
    {
        // A8: antes era erro 500 ao ler o nome de uma relação nula.
        $this->actingAsLibrarian();
        $student = Student::factory()->pending()->create();
        Branch::whereKey($student->branch)->delete();
        StudentCategories::whereKey($student->category)->delete();

        $this->ajax()->get("/student/{$student->student_id}")
            ->assertOk()
            ->assertJsonPath('branch', null)
            ->assertJsonPath('category', null);
    }

    public function test_show_approved_student_without_books_issued_lists_no_loans(): void
    {
        $this->actingAsLibrarian();
        $student = Student::factory()->create(['books_issued' => 0]);
        Logs::factory()->create(['student_id' => $student->student_id]);

        $this->ajax()->get("/student/{$student->student_id}")
            ->assertOk()
            ->assertExactJsonStructure(['student_id', 'first_name', 'last_name', 'category', 'roll_num', 'branch', 'year', 'books_issued', 'email_id', 'created_at', 'updated_at', 'issued_books'])
            ->assertJsonPath('issued_books', []);
    }

    public function test_show_unknown_student_returns_404_with_only_the_message(): void
    {
        // Mudança de propósito (M1): era 500 com o trace do debug; agora é 404 só com a mensagem.
        $this->actingAsLibrarian();

        $this->ajax()->get('/student/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Invalid Student ID']);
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

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'approved' => 1, 'rejected' => 0]);
    }

    public function test_update_with_flag_0_rejects(): void
    {
        $this->actingAsLibrarian();
        $student = $this->studentWithoutBranch(['approved' => 0]);

        $this->from('/students-for-approval')
            ->put("/student/{$student->student_id}", ['flag' => '0'])
            ->assertRedirect('/students-for-approval')
            ->assertSessionHas('global', "Student's approval/rejection status successfully changed.");

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'approved' => 0, 'rejected' => 1]);
    }

    public static function decidedStudents(): array
    {
        return [
            'aprovado, aprovar de novo' => [['approved' => 1, 'rejected' => 0], '1'],
            'aprovado, rejeitar' => [['approved' => 1, 'rejected' => 0], '0'],
            'rejeitado, aprovar' => [['approved' => 0, 'rejected' => 1], '1'],
            'rejeitado, rejeitar de novo' => [['approved' => 0, 'rejected' => 1], '0'],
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
        $student = $this->studentWithoutBranch(['approved' => 0]);

        $this->from('/students-for-approval')
            ->put("/student/{$student->student_id}", $data)
            ->assertRedirect('/students-for-approval')
            ->assertSessionHasErrors('flag')
            ->assertSessionMissing('global');

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'approved' => 0, 'rejected' => 0]);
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
        $student = $this->studentWithoutBranch(['approved' => 0]);

        $this->from('/students-for-approval')
            ->put('/student/'.str_replace('{id}', (string) $student->student_id, $id), ['flag' => '1'])
            ->assertRedirect('/students-for-approval')
            ->assertSessionHas('error', 'Invalid Student ID');

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'approved' => 0, 'rejected' => 0]);
    }

    public function test_update_redirects_visitors_to_sign_in(): void
    {
        $student = $this->studentWithoutBranch(['approved' => 0]);

        $this->put("/student/{$student->student_id}", ['flag' => '1'])->assertRedirect('/sign-in');

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'approved' => 0, 'rejected' => 0]);
    }

    public static function removedResourceRoutes(): array
    {
        return [
            'index (GET /student)' => ['get', '/student', 404],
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
        $category = StudentCategories::factory()->create();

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
            'approved' => 0,
            'rejected' => 0,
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
        return Student::factory()->create(['branch' => 0] + $attributes);
    }
}
