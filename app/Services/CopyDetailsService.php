<?php

namespace App\Services;

use App\Exceptions\DomainNotFoundException;
use App\Models\BookCopy;
use App\Models\Student;
use Illuminate\Support\Arr;

class CopyDetailsService
{
    // Ficha do "Find Book Issue": exemplar, livro e, se emprestado, o estudante.
    public function show(int|string $issueId): array
    {
        $issue = BookCopy::with('book.category', 'currentLoan')->find($issueId);
        if ($issue === null || $issue->book === null) {
            throw new DomainNotFoundException('Invalid Book ID');
        }

        $details = $issue->attributesToArray();
        // Disponível = sem empréstimo em aberto (E7; antes era a coluna available_status).
        $details['available_status'] = $issue->currentLoan === null;
        $details['book_name'] = $issue->book->title;
        $details['author'] = $issue->book->author;
        $details['category'] = $issue->book->category?->category;

        if ($details['available_status']) {
            return $details;
        }

        $issue->currentLoan->load('student.studentBranch', 'student.studentCategory');
        $student = $issue->currentLoan->student;
        if ($student !== null) {
            $details['student'] = $this->studentSummary($student);
        }

        return $details;
    }

    // Só o que o template mostra; roll_num no formato matrícula/curso/ano (1001/ADS/24).
    private function studentSummary(Student $student): array
    {
        $summary = Arr::only($student->attributesToArray(), ['student_id', 'first_name', 'last_name', 'created_at', 'updated_at']);
        $summary['category'] = $student->studentCategory?->category;
        $summary['roll_num'] = $student->roll_num.'/'.$student->studentBranch?->branch.'/'.substr((string) $student->year, 2, 4);

        return $summary;
    }
}
