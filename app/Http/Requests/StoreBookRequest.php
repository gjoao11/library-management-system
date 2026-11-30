<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// O script.addbook.js manda o livro como JSON em "add_book_data"; ele é aberto no campo "book".
class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $book = json_decode((string) $this->input('add_book_data'), true);

        $this->merge(['book' => is_array($book) ? $book : null]);
    }

    public function rules(): array
    {
        return [
            'book' => 'required|array',
            'book.title' => 'required|string|max:1000',
            'book.author' => 'required|string|max:1000',
            'book.description' => 'required|string',
            'book.category' => 'required|integer|exists:book_categories,id',
            'book.number' => 'nullable|integer|min:0',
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
            'number' => (int) ($book['number'] ?? 0),
        ];
    }
}
