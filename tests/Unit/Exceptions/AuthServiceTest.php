<?php

namespace Tests\Unit;

use App\Exceptions\InvalidCredentialsException;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthService $authService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authService = new AuthService();
    }

    public function test_valid_credentials_authenticate_user(): void
    {
        User::create([
            'username' => 'bibliotecario',
            'password' => Hash::make('DemoBiblioteca123'),
        ]);

        $this->authService->attempt('bibliotecario', 'DemoBiblioteca123');

        $this->assertTrue(auth()->check());
    }

    public function test_wrong_password_throws_exception(): void
    {
        User::create([
            'username' => 'bibliotecario',
            'password' => Hash::make('DemoBiblioteca123'),
        ]);

        $this->expectException(InvalidCredentialsException::class);

        $this->authService->attempt('bibliotecario', 'senha-errada');
    }

    public function test_unknown_user_throws_exception(): void
    {
        $this->expectException(InvalidCredentialsException::class);

        $this->authService->attempt('usuario-inexistente', 'qualquer-senha');
    }

    public function test_exception_has_correct_message_and_status(): void
    {
        try {
            $this->authService->attempt('usuario-inexistente', 'qualquer-senha');
            $this->fail('Expected InvalidCredentialsException was not thrown.');
        } catch (InvalidCredentialsException $e) {
            $this->assertSame('Wrong Email or Wrong Password.', $e->getMessage());
            $this->assertSame(401, $e->getStatusCode());
        }
    }

    public function test_remember_flag_is_passed(): void
    {
        User::create([
            'username' => 'bibliotecario',
            'password' => Hash::make('DemoBiblioteca123'),
        ]);

        $this->authService->attempt('bibliotecario', 'DemoBiblioteca123', true);

        $this->assertTrue(auth()->check());
    }
}