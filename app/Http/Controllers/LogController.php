<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainNotFoundException;
use App\Models\Books;
use App\Models\Logs;
use App\Services\IssueBookService;
use Illuminate\Http\Request;

class LogController extends BaseController
{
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

    public function returnCopy($id)
    {
        if (! ctype_digit((string) $id)) {
            throw new DomainNotFoundException('Invalid Book ID entered or book already returned');
        }

        (new IssueBookService)->returnCopy((int) $id);

        return 'Successfully returned';
    }

    public function renderLogs()
    {
        // Logs, exemplares e estudantes em 3 consultas, e os livros numa quarta, sem o N+1 do legado.
        $logs = Logs::with(['issue', 'student'])
            ->where('return_time', '=', 0)
            ->orderBy('issued_at', 'DESC')
            // Desempate para empréstimos do mesmo segundo não pularem nem repetirem entre as páginas.
            ->orderBy('id', 'DESC')
            ->paginate(20)
            ->withQueryString();

        $books = Books::whereIn('book_id', $logs->pluck('issue.book_id')->filter()->unique())
            ->get()
            ->keyBy('book_id');

        // O return_at sai do timestamp, não do texto (no legado, "27-Nov" + 14 dias dava sempre 15-Jan).
        $logs->through(function (Logs $log) use ($books) {
            $issued_timestamp = (int) $log->issued_at;

            return [
                'id' => $log->id,
                'book_issue_id' => $log->book_issue_id,
                'student_id' => $log->student_id,
                'book_name' => $log->issue ? ($books[$log->issue->book_id]->title ?? null) : null,
                'student_name' => $log->student ? $log->student->first_name.' '.$log->student->last_name : null,
                'issued_at' => date('d-M', $issued_timestamp),
                'return_at' => date('d-M', $issued_timestamp + 1209600),
            ];
        });

        return view('panel.logs', ['logs' => $logs]);
    }

    public function renderIssueReturn()
    {
        return view('panel.issue-return');
    }
}
