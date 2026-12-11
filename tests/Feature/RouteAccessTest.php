<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Caracterização do controle de acesso (antes, filtros auth/guest do
 * app/filters.php do Laravel 4.2).
 */
class RouteAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function guestPages(): array
    {
        return [
            'login' => ['/sign-in'],
            'cadastro de estudante' => ['/student-registration'],
        ];
    }

    public static function authenticatedPages(): array
    {
        return [
            'painel inicial' => ['/'],
            'cadastro de livros' => ['/add-books'],
            'listagem de livros' => ['/all-books'],
            'estudantes cadastrados' => ['/registered-students'],
            'aprovação de estudantes' => ['/students-for-approval'],
            'empréstimo e devolução' => ['/issue-return'],
            'empréstimos em andamento' => ['/currently-issued'],
        ];
    }

    #[DataProvider('guestPages')]
    public function test_guest_page_is_shown_to_visitors(string $uri): void
    {
        // O login já usa o layout novo, e o job de testes do CI não roda o build do Vite.
        $this->withoutVite();

        $this->get($uri)->assertOk();
    }

    #[DataProvider('guestPages')]
    public function test_guest_page_redirects_signed_in_users_home(string $uri): void
    {
        $this->actingAsLibrarian();

        $this->get($uri)->assertRedirect('/');
    }

    #[DataProvider('authenticatedPages')]
    public function test_authenticated_page_redirects_visitors_to_sign_in(string $uri): void
    {
        $this->get($uri)->assertRedirect('/sign-in');
    }

    #[DataProvider('authenticatedPages')]
    public function test_authenticated_page_is_shown_to_signed_in_users(string $uri): void
    {
        // O cadastro de livros e as listas de livros e de estudantes já usam o layout novo, e o job de testes do CI não roda o build do Vite.
        $this->withoutVite();
        $this->actingAsLibrarian();

        $this->get($uri)->assertOk();
    }

    public function test_ajax_request_without_session_gets_401(): void
    {
        // Desde o C9 o GET /issue-log não existe; uma página do painel pedida por AJAX também dá 401.
        $this->ajax()->get('/currently-issued')->assertUnauthorized();
    }

    public function test_books_json_list_is_gone(): void
    {
        // C6: a lista de livros é montada no servidor em /all-books; o GET /books público saiu.
        $this->ajax()->get('/books')->assertMethodNotAllowed();
    }

    public function test_public_book_search_is_shown_to_visitors(): void
    {
        $this->withoutVite();

        $this->get('/book')->assertOk();
    }

    public function test_public_book_search_is_shown_to_signed_in_users(): void
    {
        // A14: até aqui o grupo guest mandava o bibliotecário para o painel.
        $this->withoutVite();
        $this->actingAsLibrarian();

        $this->get('/book')->assertOk();
    }

    public function test_copy_details_require_sign_in(): void
    {
        // A2: até aqui era pública e mostrava nome e matrícula de quem está com o exemplar; desde o C11 fica em /?issue=.
        $this->ajax()->get('/?issue=1')->assertUnauthorized();
    }

    public function test_copy_details_redirect_visitors_to_sign_in(): void
    {
        $this->get('/?issue=1')->assertRedirect('/sign-in');
    }
}
