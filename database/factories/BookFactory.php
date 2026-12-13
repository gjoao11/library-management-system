<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Título do acervo (tabela books). Os exemplares ficam em book_issue
 * (ver IssueFactory).
 *
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'description' => fake()->sentence(),
            'category_id' => BookCategory::factory(),
            'added_by' => User::factory(),
        ];
    }
}
