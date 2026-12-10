<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainNotFoundException;
use App\Models\Books;
use App\Services\CopyDetailsService;
use App\Services\StudentService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class HomeController extends BaseController
{
    private const MODULES = ['book', 'issue', 'student'];

    public function home(Request $request, CopyDetailsService $copies, StudentService $students)
    {
        // O módulo aberto é o do parâmetro presente (o primeiro na ordem book, issue, student, se vierem vários); sem nenhum, nenhum abre.
        $open = Arr::first(self::MODULES, fn (string $module) => $request->query->has($module));
        $value = $open === null ? null : $request->query($open);
        $term = is_string($value) ? $value : '';
        $data = ['open' => $open, 'term' => $term, 'books' => null, 'copy' => null, 'student' => null, 'error' => null];

        // Busca vazia, só com espaços (o TrimStrings apara) ou que não é texto só abre o módulo, como antes.
        if ($term === '') {
            return view('panel.index', $data);
        }

        if ($open === 'book') {
            $data['books'] = Books::select('book_id', 'title', 'author', 'description', 'category_id')
                ->search($term)
                ->withExists(['copies as availability' => fn ($query) => $query->where('available_status', 1)])
                ->orderBy('book_id')
                ->paginate(20)
                ->withQueryString();
        } elseif ($open === 'issue') {
            try {
                // Só dígitos: "7abc" não pode virar o exemplar 7 pela conversão do MySQL.
                $data['copy'] = ctype_digit($term) ? $copies->show($term) : throw new DomainNotFoundException('Invalid Book ID');
            } catch (DomainNotFoundException $e) {
                $data['error'] = $e->getMessage();
            }
        } else {
            $data['student'] = ctype_digit($term) ? $students->show($term) : null;
            $data['error'] = $data['student'] === null ? 'Invalid Student ID' : null;
        }

        return view('panel.index', $data);
    }
}
