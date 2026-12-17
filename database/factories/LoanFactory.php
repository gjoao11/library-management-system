<?php

namespace Database\Factories;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Registro de empréstimo (tabela book_issue_log).
 *
 * É o efeito completo do empréstimo: desde o E7, o exemplar fica
 * indisponível e conta para o estudante só por existir o registro em aberto.
 *
 * issued_at e return_time são timestamps;
 * return_time nulo significa "não devolvido".
 *
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_issue_id' => BookCopy::factory(),
            'student_id' => Student::factory(),
            'issue_by' => User::factory(),
            'issued_at' => now(),
            'return_time' => null,
        ];
    }
}
