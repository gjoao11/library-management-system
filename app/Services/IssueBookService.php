<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\DomainNotFoundException;
use App\Models\BookCopy;
use App\Models\Logs;
use App\Models\Student;
use App\Models\StudentCategories;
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
            $category = StudentCategories::find($student->category);
            if (! $category) {
                throw new DomainNotFoundException('Invalid Student Category');
            }
            if ($student->books_issued >= $category->max_allowed) {
                throw new BusinessRuleException('Student cannot issue any more books');
            }

            // Guard: exemplar existe e está disponível
            $copy = BookCopy::lockForUpdate()->find($issueId);
            if (! $copy) {
                throw new DomainNotFoundException('Invalid Book Issue ID');
            }
            if ($copy->available_status !== 1) {
                throw new BusinessRuleException('Book not available for issue');
            }

            // Emprestar: criar log, mudar disponibilidade e incrementar contador
            $log = new Logs;

            $log->book_issue_id = $issueId;
            $log->student_id = $studentId;
            $log->issue_by = Auth::id();
            $log->issued_at = time();
            $log->return_time = 0;
            $log->save();

            // mudando a disponibilidade do exemplar
            $copy->available_status = 0;
            $copy->save();

            // aumentando número de livros emitidos pelo estudante
            $student->books_issued = $student->books_issued + 1;
            $student->save();
        });
    }

    public function returnCopy(int $issueId): void
    {
        DB::transaction(function () use ($issueId) {
            $log = Logs::where([
                'book_issue_id' => $issueId,
                'return_time' => 0,
            ])->lockForUpdate()->first();

            if (! $log) {
                throw new DomainNotFoundException('Invalid Book ID entered or book already returned');
            }

            $log->return_time = time();
            $log->save();

            $student = Student::lockForUpdate()->find($log->student_id);
            if ($student) {
                $student->books_issued = $student->books_issued - 1;
                $student->save();
            }

            $copy = BookCopy::lockForUpdate()->find($log->book_issue_id);
            if ($copy) {
                $copy->available_status = 1;
                $copy->save();
            }
        });
    }
}
