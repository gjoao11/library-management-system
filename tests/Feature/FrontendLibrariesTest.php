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

    // Guarda: o front antigo de public/static saiu na limpeza da fase C.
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

    public function test_old_front_files_are_gone(): void
    {
        $this->assertDirectoryDoesNotExist(public_path('static'));

        $views = [
            'layout.index', 'layout.template_navbar', 'layout.template_leftbar', 'layout.template_footer',
            'common.head', 'common.scripts', 'common.script_top', 'common.script_bottom',
            'account.message', 'underscore.alert_box', 'ui-exemplo',
        ];
        foreach ($views as $view) {
            $this->assertFalse(view()->exists($view), "A view {$view} ainda existe.");
        }
    }

    public function test_phase_b_example_page_is_gone(): void
    {
        $this->get('/ui-exemplo')->assertNotFound();
    }
}
