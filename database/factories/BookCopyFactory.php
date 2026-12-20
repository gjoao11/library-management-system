<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Exemplar de um livro (tabela book_issue). Apesar do nome, não é um
 * empréstimo: o empréstimo é o Logs (book_issue_log).
 *
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'added_by' => User::factory(),
        ];
    }

    /**
     * Exemplar emprestado: cria um empréstimo em aberto para ele, com um
     * estudante qualquer. Desde o E7 a disponibilidade vem dos empréstimos.
     * Para escolher o estudante, crie o exemplar sem este estado e use o
     * LoanFactory com o book_issue_id dele.
     */
    public function unavailable(): static
    {
        return $this->afterCreating(function (BookCopy $copy) {
            Loan::factory()->create(['book_issue_id' => $copy->issue_id]);
        });
    }
}
