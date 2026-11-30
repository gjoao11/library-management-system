<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * Cadastro público de estudante. As regras são as mesmas de antes, inclusive
 * as estranhas: "branch" e "category" não têm "integer", então o "between"
 * confere o tamanho do texto, e não o valor.
 */
class StudentRegistrationRequest extends FormRequest
{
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

    /**
     * O controller antigo sempre voltava para o formulário, com os erros e o
     * que foi digitado. O padrão do FormRequest volta para a URL anterior e,
     * em chamadas AJAX ou JSON, responde 422. Lançar a exceção já com a
     * resposta pronta mantém o redirecionamento em todos os casos.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new ValidationException($validator, redirect()->route('student-registration')
            ->withErrors($validator)
            ->withInput());
    }
}
