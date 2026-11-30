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
}
