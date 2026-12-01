<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateAccountRequest extends FormRequest
{
    protected $redirectRoute = 'account-create';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => 'required|max:20|min:3|unique:users',
            'password' => 'required',
            'password_again' => 'required|same:password',
        ];
    }
}
