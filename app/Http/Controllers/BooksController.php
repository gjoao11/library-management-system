<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Models\Books;
use App\Services\AddBookService;
use App\Services\CopyDetailsService;
use Illuminate\Support\Facades\Auth;

class BooksController extends BaseController
{
    public function __construct()
    {
        $this->filter_params = ['category_id'];
    }

    public function index()
    {
        $book_list = Books::select('book_id', 'title', 'author', 'description', 'category_id')
            ->withCount([
                'copies as total_books',
                'copies as available' => fn ($query) => $query->where('available_status', 1),
            ])
            ->orderBy('book_id');

        $this->filterQuery($book_list);

        return $book_list->get();
    }

    public function store(StoreBookRequest $request, AddBookService $books)
    {
        $books->add($request->book(), Auth::id());

        return 'Books Added successfully to Database';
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

    public function renderAllBooks()
    {
        return view('panel.allbook');
    }

    public function searchBook()
    {
        return view('public.book-search');
    }
}
