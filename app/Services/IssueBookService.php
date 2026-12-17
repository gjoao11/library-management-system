<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\DomainNotFoundException;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Student;
use App\Models\StudentCategory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class IssueBookService
{
    public function issue(int $issueId, int $studentId): void
    {
        DB::transaction(function () use ($issueId, $studentId) {
            // Guard: aluno existe e está aprovado
            $student = Student::lockForUpdate()->find($studentId);
            if (! $student) {
                throw new DomainNotFoundException('Invalid Student ID');
            }
            if (! $student->isApproved()) {
                throw new BusinessRuleException('Student still not approved by Admin Librarian');
            }

            // Guard: limite da categoria não excedido
            $category = StudentCategory::find($student->category);
            if (! $category) {
                throw new DomainNotFoundException('Invalid Student Category');
            }
            // A contagem vem dos empréstimos em aberto (E7). A linha do estudante
            // está travada, então dois empréstimos dele não contam ao mesmo tempo.
            if ($student->openLoans()->count() >= $category->max_allowed) {
                throw new BusinessRuleException('Student cannot issue any more books');
            }

            // Guard: exemplar existe e está disponível. A linha do exemplar fica
            // travada até o fim, então dois empréstimos dele não passam juntos.
            $copy = BookCopy::lockForUpdate()->find($issueId);
            if (! $copy) {
                throw new DomainNotFoundException('Invalid Book Issue ID');
            }
            if (! $copy->isAvailable()) {
                throw new BusinessRuleException('Book not available for issue');
            }

            // Emprestar: o registro do empréstimo é a única informação gravada.
            // O número de livros do estudante e a disponibilidade do exemplar
            // são calculados a partir dele.
            $log = new Loan;

            $log->book_issue_id = $issueId;
            $log->student_id = $studentId;
            $log->issue_by = Auth::id();
            $log->issued_at = now();
            $log->return_time = null;
            $log->save();
        });
    }

    public function returnCopy(int $issueId): void
    {
        DB::transaction(function () use ($issueId) {
            $log = Loan::where('book_issue_id', $issueId)
                ->whereNull('return_time')
                ->lockForUpdate()
                ->first();

            if (! $log) {
                throw new DomainNotFoundException('Invalid Book ID entered or book already returned');
            }

            // Fechar o empréstimo basta: o exemplar volta a ficar disponível e
            // sai da contagem do estudante, porque os dois vêm dos empréstimos.
            $log->return_time = now();
            $log->save();
        });
    }
}
