<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FrontendLibrariesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            'login' => ['/sign-in', null],
            'cadastro de estudante' => ['/student-registration', null],
            'busca pública' => ['/book', null],
            'página inicial' => ['/', 'librarian'],
            'criação de conta' => ['/create', 'admin'],
            'cadastro de livros' => ['/add-books', 'librarian'],
            'lista de livros' => ['/all-books', 'librarian'],
            'estudantes aprovados' => ['/registered-students', 'librarian'],
            'aprovação de estudantes' => ['/students-for-approval', 'librarian'],
            'empréstimo e devolução' => ['/issue-return', 'librarian'],
            'empréstimos em andamento' => ['/currently-issued', 'librarian'],
        ];
    }

    // Desde o C11 nenhuma tela carrega o front antigo de public/static, que sai no PR de limpeza.
    #[DataProvider('pages')]
    public function test_page_no_longer_loads_the_old_front_libraries(string $uri, ?string $user): void
    {
        $this->withoutVite();
        match ($user) {
            'librarian' => $this->actingAsLibrarian(),
            'admin' => $this->actingAs(User::factory()->admin()->create()),
            default => null,
        };

        $this->get($uri)
            ->assertOk()
            ->assertDontSee('/static/', false);
    }

    public function test_library_files_exist(): void
    {
        $this->assertFileExists(public_path('static/scripts/jquery-3.8.0.min.js'));
        $this->assertFileExists(public_path('static/scripts/underscore-1.13.8.min.js'));
    }
}
