<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Caracterização do AccountController: criação de conta, login e logout
 * do bibliotecário.
 */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_librarian_account_without_name(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $response = $this->post('/create', [
            'username' => 'novo_bibliotecario',
            'password' => 'segredo',
            'password_again' => 'segredo',
        ]);

        // A1: quem cria é o admin, que continua logado e volta para o formulário.
        // A3: antes a mensagem prometia um e-mail de ativação que nunca era enviado.
        $response->assertRedirect('/create')
            ->assertSessionHas('global', 'The account novo_bibliotecario has been created. The new librarian can sign in now.');

        $user = User::where('username', 'novo_bibliotecario')->firstOrFail();
        $this->assertNull($user->name);
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('segredo', $user->password));
    }

    public function test_admin_sees_the_create_account_form(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/create')->assertOk()->assertSee('New librarian account');
    }

    public function test_create_account_form_is_not_public(): void
    {
        // A1: antes qualquer visitante criava uma conta e entrava no painel.
        $this->get('/create')->assertRedirect('/sign-in');

        $this->post('/create', [
            'username' => 'invasor',
            'password' => 'segredo',
            'password_again' => 'segredo',
        ])->assertRedirect('/sign-in');

        $this->assertDatabaseMissing('users', ['username' => 'invasor']);
    }

    public function test_librarian_who_is_not_admin_cannot_create_accounts(): void
    {
        $this->actingAsLibrarian();

        $this->get('/create')->assertForbidden();

        $this->post('/create', [
            'username' => 'outro',
            'password' => 'segredo',
            'password_again' => 'segredo',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['username' => 'outro']);
    }

    public function test_create_account_cannot_grant_admin_role(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/create', [
            'username' => 'quer_ser_admin',
            'password' => 'segredo',
            'password_again' => 'segredo',
            'is_admin' => '1',
        ])->assertRedirect('/create');

        $this->assertFalse(User::where('username', 'quer_ser_admin')->firstOrFail()->is_admin);
    }

    public function test_menu_shows_create_account_only_to_admin(): void
    {
        $this->actingAsLibrarian();
        $this->get('/')->assertOk()->assertDontSee('Create librarian account');

        $this->actingAs(User::factory()->admin()->create());
        $this->get('/')->assertOk()->assertSee('Create librarian account');
    }

    public function test_sign_in_page_no_longer_links_to_sign_up(): void
    {
        $this->withoutVite();

        $this->get('/sign-in')->assertOk()->assertDontSee('/create', false);
    }

    // C1: o login saiu do layout antigo (Bootstrap e jQuery) para o x-layouts.guest.
    public function test_sign_in_page_uses_the_new_layout_with_the_same_fields_and_texts(): void
    {
        $this->withoutVite();

        $this->get('/sign-in')
            ->assertOk()
            ->assertSee('<title>Sign In</title>', false)
            ->assertSee('Librarian / Admin Sign In')
            ->assertSee('action="'.route('account-sign-in-post').'" method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="username"', false)
            ->assertSee('placeholder="Username"', false)
            ->assertSee('autofocus', false)
            ->assertSee('type="password"', false)
            ->assertSee('name="password"', false)
            ->assertSee('<input type="checkbox" name="remember" id="remember" class="checkbox checkbox-sm">', false)
            ->assertSee('Remember me')
            ->assertSee('<button type="submit" class="btn btn-primary">Login</button>', false)
            ->assertSee('New librarian? Ask the administrator for an account.')
            ->assertSeeInOrder([
                'Student Section',
                'href="'.route('student-registration').'"', 'Student Registration Form',
                'href="'.route('search-book').'"', 'Search Book',
            ], false)
            ->assertDontSee('static/scripts/jquery', false)
            ->assertDontSee('role="alert"', false);
    }

    public function test_wrong_password_shows_the_error_alert_on_the_sign_in_page(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['password' => Hash::make('segredo')]);

        $this->followingRedirects()
            ->post('/sign-in', ['username' => $user->username, 'password' => 'errada'])
            ->assertOk()
            ->assertSee('class="alert alert-error"', false)
            ->assertSee('Wrong username or password.');

        $this->assertGuest();
    }

    public function test_empty_sign_in_shows_the_errors_under_the_fields(): void
    {
        $this->withoutVite();

        $this->followingRedirects()
            ->post('/sign-in', [])
            ->assertOk()
            ->assertSee('<p id="username-error" class="text-error">The username field is required.</p>', false)
            ->assertSee('<p id="password-error" class="text-error">The password field is required.</p>', false);
    }

    // Antes o campo lia old('login') e mostrava o erro de 'user_login', que não existem.
    public function test_username_comes_back_after_a_validation_error(): void
    {
        $this->withoutVite();

        $this->followingRedirects()
            ->post('/sign-in', ['username' => 'maria'])
            ->assertSee('value="maria"', false)
            ->assertDontSee('username-error', false);
    }

    public function test_remember_me_keeps_the_librarian_signed_in(): void
    {
        $user = User::factory()->create(['password' => Hash::make('segredo')]);

        $this->post('/sign-in', [
            'username' => $user->username,
            'password' => 'segredo',
            'remember' => 'on',
        ])->assertRedirect('/')
            ->assertCookie(Auth::guard()->getRecallerName());

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_create_account_requires_matching_passwords(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/create', [
            'username' => 'novo_bibliotecario',
            'password' => 'segredo',
            'password_again' => 'outra',
        ])->assertRedirect('/create')->assertSessionHasErrors('password_again');

        $this->assertDatabaseMissing('users', ['username' => 'novo_bibliotecario']);
    }

    public function test_create_account_rejects_duplicated_username(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        User::factory()->create(['username' => 'repetido']);

        $this->post('/create', [
            'username' => 'repetido',
            'password' => 'segredo',
            'password_again' => 'segredo',
        ])->assertRedirect('/create')->assertSessionHasErrors('username');
    }

    public function test_signs_in_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => Hash::make('segredo')]);

        $this->post('/sign-in', [
            'username' => $user->username,
            'password' => 'segredo',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_does_not_sign_in_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('segredo')]);

        $this->post('/sign-in', [
            'username' => $user->username,
            'password' => 'errada',
        ])->assertRedirect('/sign-in')
            ->assertSessionHas('global', 'Wrong username or password.');

        $this->assertGuest();
    }

    public function test_sign_in_requires_username_and_password(): void
    {
        $this->post('/sign-in', [])
            ->assertRedirect('/sign-in')
            ->assertSessionHasErrors(['username', 'password']);
    }

    public function test_signs_out(): void
    {
        $this->actingAsLibrarian();

        $this->post('/sign-out')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_sign_out_rejects_get_requests(): void
    {
        $this->actingAsLibrarian();

        $this->get('/sign-out')->assertStatus(405);

        $this->assertAuthenticated();
    }
}
