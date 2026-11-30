<?php

namespace App\Services;

use App\Models\Books;
use Illuminate\Support\Facades\DB;

class AddBookService
{
    /** @param  array{title: string, author: string, description: string, category: int, number: int}  $data */
    public function add(array $data, int $userId): Books
    {
        return DB::transaction(function () use ($data, $userId) {
            $book = Books::create([
                'title' => $data['title'],
                'author' => $data['author'],
                'description' => $data['description'],
                'category_id' => $data['category'],
                'added_by' => $userId,
            ]);

            $book->copies()->createMany(
                array_fill(0, $data['number'], ['added_by' => $userId])
            );

            return $book;
        });
    }
}
