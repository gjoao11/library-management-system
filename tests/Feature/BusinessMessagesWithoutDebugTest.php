<?php

namespace Tests\Feature;

use App\Models\BookCopy;
use App\Models\Student;
use App\Models\StudentCategories;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Com APP_DEBUG=false, as mensagens de negócio seguem iguais e um erro inesperado não vaza detalhes.
class BusinessMessagesWithoutDebugTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_test/server-error', fn () => throw new \RuntimeException('segredo'));
    }

    // C10: o empréstimo é um formulário; a mensagem volta na sessão, para o card do empréstimo.
    private function issue(int $issueId, int $studentId)
    {
        return $this->from('/issue-return')->post('/issue-log', [
            'data' => ['bookID' => $issueId, 'studentID' => $studentId],
        ]);
    }

    public function test_unknown_copy_keeps_the_message(): void
    {
        $this->actingAsLibrarian();
        $student = Student::factory()->create(['branch' => 0]);

        $this->issue(999, $student->student_id)
            ->assertRedirect('/issue-return')
            ->assertSessionHas('issue_error', 'Invalid Book Issue ID');
    }

    public function test_unknown_student_keeps_the_message(): void
    {
        $this->actingAsLibrarian();
        $copy = BookCopy::factory()->create();

        $this->issue($copy->issue_id, 999)
            ->assertRedirect('/issue-return')
            ->assertSessionHas('issue_error', 'Invalid Student ID');
    }

    public function test_loan_beyond_limit_keeps_the_message(): void
    {
        $this->actingAsLibrarian();
        $category = StudentCategories::factory()->create(['max_allowed' => 2]);
        $student = Student::factory()->create(['category' => $category->cat_id, 'books_issued' => 2, 'branch' => 0]);
        $copy = BookCopy::factory()->create();

        $this->issue($copy->issue_id, $student->student_id)
            ->assertRedirect('/issue-return')
            ->assertSessionHas('issue_error', 'Student cannot issue any more books');
    }

    public function test_unexpected_error_hides_the_details(): void
    {
        $this->ajax()->get('/_test/server-error')
            ->assertStatus(500)
            ->assertExactJson(['message' => 'Server Error']);
    }

    public function test_wrong_password_keeps_the_message(): void
    {
        $user = User::factory()->create(['password' => Hash::make('segredo')]);

        $this->post('/sign-in', [
            'username' => $user->username,
            'password' => 'errada',
        ])->assertRedirect('/sign-in')
            ->assertSessionHas('global', 'Wrong username or password.');
    }
}
