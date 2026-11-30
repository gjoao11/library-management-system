<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainNotFoundException;
use App\Models\Books;
use App\Models\Logs;
use App\Services\IssueBookService;
use Illuminate\Http\Request;

class LogController extends BaseController
{
    public function index()
    {
        // Eager loading: 3 queries no total (logs, exemplares, estudantes),
        // em vez de uma por linha (N+1 do legado). Os livros entram numa
        // quarta query indexada por book_id.
        $logs = Logs::with(['issue', 'student'])
            ->where('return_time', '=', 0)
            ->orderBy('issued_at', 'DESC')
            ->get();

        $books = Books::whereIn('book_id', $logs->pluck('issue.book_id')->filter()->unique())
            ->get()
            ->keyBy('book_id');

        // Datas formatadas num só lugar (o cálculo do return_at precisa
        // vir antes de issued_at virar texto: no legado, "27-Nov" + 1209600
        // dava sempre 15-Jan de 1970).
        return $logs->map(function (Logs $log) use ($books) {
            $issued_timestamp = (int) $log->issued_at;

            return [
                'id' => $log->id,
                'book_issue_id' => $log->book_issue_id,
                'student_id' => $log->student_id,
                'book_name' => $log->issue ? ($books[$log->issue->book_id]->title ?? null) : null,
                'student_name' => $log->student->first_name.' '.$log->student->last_name,
                'issued_at' => date('d-M', $issued_timestamp),
                'return_at' => date('d-M', $issued_timestamp + 1209600),
            ];
        });
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'data.bookID' => ['required', 'integer'],
            'data.studentID' => ['required', 'integer'],
        ]);

        (new IssueBookService)->issue(
            (int) $validated['data']['bookID'],
            (int) $validated['data']['studentID']
        );

        return 'Successfully Issued';
    }

    public function show($id)
    {
        //
    }

    public function returnCopy($id)
    {
        if (! ctype_digit((string) $id)) {
            throw new DomainNotFoundException('Invalid Book ID entered or book already returned');
        }

        (new IssueBookService)->returnCopy((int) $id);

        return 'Successfully returned';
    }

    public function update($id)
    {
        //
    }

    public function destroy($id)
    {
        //
    }

    public function renderLogs()
    {
        return view('panel.logs');
    }

    public function renderIssueReturn()
    {
        return view('panel.issue-return');
    }
}
