<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Cadastro público de estudante. As regras são as mesmas de antes, inclusive
 * as estranhas: "branch" e "category" não têm "integer", então o "between"
 * confere o tamanho do texto, e não o valor.
 */
class StudentRegistrationRequest extends FormRequest
{
    // Sem isto, o FormRequest volta para a URL anterior. O controller antigo
    // sempre voltava para o formulário, com os erros e o que foi digitado.
    protected $redirectRoute = 'student-registration';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first' => 'required|alpha',
            'last' => 'required|alpha',
            'rollnumber' => 'required|integer',
            'branch' => 'required|between:0,10',
            'year' => 'required|integer',
            'email' => 'required|email',
            'category' => 'required|between:0,5',
        ];
    }
}
