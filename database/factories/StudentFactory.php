<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Loan;
use App\Models\Student;
use App\Models\StudentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Estudante (tabela students). Por padrão, aprovado e sem empréstimos.
 *
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            // a validação 'alpha' do cadastro não aceita espaços nem acentos
            'first_name' => fake()->regexify('[A-Z][a-z]{4,8}'),
            'last_name' => fake()->regexify('[A-Z][a-z]{4,8}'),
            'status' => 'approved',
            'category' => StudentCategory::factory(),
            'roll_num' => (string) fake()->unique()->numberBetween(1000, 9999),
            'branch' => Branch::factory(),
            'year' => 2024,
            'email_id' => fake()->unique()->safeEmail(),
        ];
    }

    /**
     * Estudante com N livros emprestados (empréstimos em aberto, cada um num
     * exemplar novo). Desde o E7 é assim que se diz quantos livros ele tem.
     */
    public function withOpenLoans(int $count): static
    {
        return $this->afterCreating(function (Student $student) use ($count) {
            Loan::factory()->count($count)->create(['student_id' => $student->student_id]);
        });
    }

    /**
     * Aguardando aprovação do bibliotecário.
     */
    public function pending(): static
    {
        return $this->state(['status' => 'pending']);
    }

    public function rejected(): static
    {
        return $this->state(['status' => 'rejected']);
    }
}
