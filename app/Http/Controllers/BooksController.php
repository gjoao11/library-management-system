<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Models\Books;
use App\Services\AddBookService;
use App\Services\CopyDetailsService;
use App\Services\ReferenceLists;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BooksController extends BaseController
{
    public function store(StoreBookRequest $request, AddBookService $books)
    {
        $books->add($request->book(), Auth::id());

        return redirect()->route('add-books')
            ->with('global', 'Books Added successfully to Database');
    }

    public function show(string $string)
    {
        return Books::select('book_id', 'title', 'author', 'description', 'category_id')
            ->search($string)
            ->withExists(['copies as availability' => fn ($query) => $query->where('available_status', 1)])
            ->orderBy('book_id')
            ->get();
    }

    public function edit(CopyDetailsService $copies, string $id)
    {
        return $copies->show($id);
    }

    public function renderAddBooks()
    {
        return view('panel.addbook');
    }

    public function renderAllBooks(Request $request, ReferenceLists $lists)
    {
        $categories = $lists->bookCategories();
        // Sem categoria válida, vale a primeira da lista, como no select da tela antiga.
        $requested = $request->query('category_id');
        $category = (is_string($requested) ? $categories->firstWhere('id', $requested) : null) ?? $categories->first();

        $books = Books::select('book_id', 'title', 'author', 'description', 'category_id')
            ->withCount([
                'copies as total_books',
                'copies as available' => fn ($query) => $query->where('available_status', 1),
            ])
            ->where('category_id', $category?->id)
            ->orderBy('book_id')
            ->paginate(20)
            ->withQueryString();

        return view('panel.allbook', ['books' => $books, 'categories_list' => $categories, 'category' => $category]);
    }

    public function searchBook(Request $request)
    {
        // Busca vazia, só com espaços (o TrimStrings apara) ou que não é texto só mostra o formulário.
        $search = is_string($request->query('search')) ? $request->query('search') : '';
        $books = $search === '' ? null : Books::select('book_id', 'title', 'author', 'description', 'category_id')
            ->search($search)
            ->withExists(['copies as availability' => fn ($query) => $query->where('available_status', 1)])
            ->orderBy('book_id')
            ->paginate(20)
            ->withQueryString();

        return view('public.book-search', ['books' => $books, 'search' => $search]);
    }
}
