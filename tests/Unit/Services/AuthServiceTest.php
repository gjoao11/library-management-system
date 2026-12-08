<?php

namespace Tests\Unit\Services;

use App\Exceptions\InvalidCredentialsException;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticates_user_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'username' => 'bibliotecario',
            'password' => Hash::make('segredo'),
        ]);

        (new AuthService)->attempt('bibliotecario', 'segredo');

        $this->assertTrue(Auth::check());
        $this->assertSame($user->id, Auth::id());
    }

    public function test_throws_when_password_is_invalid(): void
    {
        User::factory()->create([
            'username' => 'bibliotecario',
            'password' => Hash::make('segredo'),
        ]);

        $this->expectException(InvalidCredentialsException::class);

        try {
            (new AuthService)->attempt('bibliotecario', 'errada');
        } finally {
            $this->assertFalse(Auth::check());
        }
    }

    public function test_throws_when_user_does_not_exist(): void
    {
        $this->expectException(InvalidCredentialsException::class);

        (new AuthService)->attempt('inexistente', 'segredo');
    }

    public function test_exception_has_message_and_status_401(): void
    {
        try {
            (new AuthService)->attempt('inexistente', 'segredo');
            $this->fail('InvalidCredentialsException não foi lançada.');
        } catch (InvalidCredentialsException $e) {
            $this->assertSame('Wrong Email or Wrong Password.', $e->getMessage());
            $this->assertSame(401, $e->getStatusCode());
        }
    }

    public function test_remember_flag_sets_remember_token(): void
    {
        $user = User::factory()->create([
            'username' => 'bibliotecario',
            'password' => Hash::make('segredo'),
            'remember_token' => null,
        ]);

        (new AuthService)->attempt('bibliotecario', 'segredo', true);

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_without_remember_flag_keeps_remember_token_empty(): void
    {
        $user = User::factory()->create([
            'username' => 'bibliotecario',
            'password' => Hash::make('segredo'),
            'remember_token' => null,
        ]);

        (new AuthService)->attempt('bibliotecario', 'segredo');

        $this->assertNull($user->fresh()->remember_token);
    }
}
