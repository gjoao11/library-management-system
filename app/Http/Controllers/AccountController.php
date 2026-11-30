<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidCredentialsException;
use App\Http\Requests\SignInRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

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
    public function postCreate(Request $request)
    {
        $validator = Validator::make($request->all(),
            [
                'username' => 'required|max:20|min:3|unique:users',
                'password' => 'required',
                'password_again' => 'required|same:password',
            ]
        );

        if ($validator->fails()) {
            return redirect()->route('account-create')
                ->withErrors($validator)
                ->withInput();   // fills the field with the old inputs what were correct

        } else {
            // create an account
            $username = $request->input('username');
            $password = $request->input('password');

            $userdata = User::create([
                'username' => $username,
                'password' => Hash::make($password),	// Changed the default column for Password
            ]);

            if ($userdata) {

                return redirect()->route('account-sign-in')
                    ->with('global', 'Your account has been created. We have sent you an email to activate your account');
            }
        }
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
