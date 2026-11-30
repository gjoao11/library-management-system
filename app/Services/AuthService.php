<?php

namespace App\Services;

use App\Exceptions\InvalidCredentialsException;
use Illuminate\Support\Facades\Auth;

class AuthService
{
    /**
     * @throws InvalidCredentialsException
     */
    public function attempt(string $username, string $password, bool $remember = false): void
    {
        $authenticated = Auth::attempt(
            ['username' => $username, 'password' => $password],
            $remember
        );

        if (! $authenticated) {
            throw new InvalidCredentialsException();
        }
    }
}