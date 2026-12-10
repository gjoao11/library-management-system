<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\DomainNotFoundException;
use App\Models\Books;
use App\Models\Logs;
use App\Services\IssueBookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;

class LogController extends BaseController
{
    public function store(Request $request)
    {
        $validator = $this->validator($request, [
            'data.bookID' => ['required', 'integer'],
            'data.studentID' => ['required', 'integer'],
        ]);
        if ($validator->fails()) {
            return $this->backToForm()->withErrors($validator, 'issue')->withInput();
        }

        $validated = $validator->validated();

        try {
            (new IssueBookService)->issue(
                (int) $validated['data']['bookID'],
                (int) $validated['data']['studentID']
            );
        } catch (DomainNotFoundException|BusinessRuleException $e) {
            return $this->backToForm()->with('issue_error', $e->getMessage())->withInput();
        }

        return $this->backToForm()->with('issue_success', 'Successfully Issued');
    }

    public function returnCopy(Request $request)
    {
        $validator = $this->validator($request, [
            'data.bookID' => ['required', 'integer'],
        ]);
        if ($validator->fails()) {
            return $this->backToForm()->withErrors($validator, 'return')->withInput();
        }

        try {
            (new IssueBookService)->returnCopy((int) $validator->validated()['data']['bookID']);
        } catch (DomainNotFoundException|BusinessRuleException $e) {
            return $this->backToForm()->with('return_error', $e->getMessage())->withInput();
        }

        return $this->backToForm()->with('return_success', 'Successfully returned');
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

    private function validator(Request $request, array $rules): ValidationValidator
    {
        return Validator::make($request->all(), $rules, [], [
            'data.bookID' => 'Book ID',
            'data.studentID' => 'Student ID',
        ]);
    }

    private function backToForm(): RedirectResponse
    {
        return redirect()->route('issue-return');
    }
}
