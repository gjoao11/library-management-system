<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidCredentialsException;
use App\Http\Requests\CreateAccountRequest;
use App\Http\Requests\SignInRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AccountController extends BaseController
{
    public function __construct(private AuthService $authService) {}

    // ## Sign In
    /* After submitting the sign-in form */
    public function postSignIn(SignInRequest $request)
    {
        try {
            $this->authService->attempt(
                $request->input('username'),
                $request->input('password'),
                $request->filled('remember')
            );
        } catch (InvalidCredentialsException $e) {
            return redirect()->route('account-sign-in')
                ->with('global', $e->getMessage());
        }

        return redirect()->intended('/');
    }

    /* Submitting the Create User form (POST) */
    public function postCreate(CreateAccountRequest $request)
    {
        $validated = $request->validated();

        User::create([
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
        ]);

        // Quem cria é o administrador, que continua logado: volta para o formulário.
        return redirect()->route('account-create')
            ->with('global', "The account {$validated['username']} has been created. The new librarian can sign in now.");
    }

    public function getSignIn()
    {
        return view('account.signin');
    }

    /* Viewing the form (GET) */
    public function getCreate()
    {
        return view('account.create');
    }

    // ## Sign Out
    public function postSignOut()
    {
        Auth::logout();

        return redirect()->route('home');
    }
}
