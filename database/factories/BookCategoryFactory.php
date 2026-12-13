<?php

namespace Database\Factories;

use App\Models\BookCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Categoria de livro (tabela book_categories).
 *
 * @extends Factory<BookCategory>
 */
class BookCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category' => fake()->unique()->word(),
        ];
    }
}
