<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// O formulário de /add-books manda os campos em "book[...]".
class StoreBookRequest extends FormRequest
{
    protected $redirectRoute = 'add-books';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'book' => 'required|array',
            'book.title' => 'required|string|max:1000',
            'book.author' => 'required|string|max:1000',
            'book.description' => 'required|string',
            'book.category' => 'required|integer|exists:book_categories,id',
            'book.number' => 'required|integer|min:1',
        ];
    }

    public function attributes(): array
    {
        return [
            'book' => 'book data',
            'book.title' => 'title',
            'book.author' => 'author',
            'book.description' => 'description',
            'book.category' => 'category',
            'book.number' => 'number of issues',
        ];
    }

    /** @return array{title: string, author: string, description: string, category: int, number: int} */
    public function book(): array
    {
        $book = $this->validated('book');

        return [
            'title' => $book['title'],
            'author' => $book['author'],
            'description' => $book['description'],
            'category' => (int) $book['category'],
            'number' => (int) $book['number'],
        ];
    }
}
