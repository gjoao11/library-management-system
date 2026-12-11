<?php

namespace App\Services;

use App\Models\BookCopy;
use App\Models\Books;
use App\Models\Logs;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;

class StudentService
{
    /**
     * Ficha do estudante como o painel espera: ano com 2 dígitos, curso e
     * categoria pelo nome, e só os campos que fazem sentido para a situação
     * dele (rejeitado, pendente ou aprovado, este com os livros emprestados).
     */
    public function show(int|string $id): ?Student
    {
        $student = Student::find($id);
        if ($student === null) {
            return null;
        }

        $student->year = (int) substr($student->year, 2, 4);

        // As colunas guardam os IDs; a resposta troca pelo nome. As relações
        // saem do model para não aparecerem no JSON. Sem o curso ou a
        // categoria no banco, o nome fica nulo em vez de dar erro 500.
        $categoryName = $student->studentCategory?->category;
        $branchName = $student->studentBranch?->branch;
        $student->unsetRelation('studentCategory')->unsetRelation('studentBranch');
        $student->category = $categoryName;
        $student->branch = $branchName;

        if ($student->rejected == 1) {
            unset($student->approved);
            unset($student->books_issued);
            $student->rejected = (bool) $student->rejected;

            return $student;
        }

        if ($student->approved == 0) {
            unset($student->rejected);
            unset($student->books_issued);
            $student->approved = (bool) $student->approved;

            return $student;
        }

        unset($student->rejected);
        unset($student->approved);

        $student->issued_books = $this->issuedBooks($id, $student->books_issued);

        return $student;
    }

    /**
     * Empréstimos em aberto do estudante, do mais recente para o mais antigo,
     * limitados ao books_issued. Até a fase A a consulta não filtrava os
     * devolvidos e ordenava por created_at, que é sempre nulo. Se o exemplar
     * ou o livro não existir mais, o nome fica nulo.
     */
    private function issuedBooks(int|string $id, int $booksIssued): Collection
    {
        $issuedBooks = Logs::select('book_issue_id', 'issued_at')
            ->where('student_id', '=', $id)
            ->where('return_time', '=', 0)
            ->orderBy('issued_at', 'desc')
            ->take($booksIssued)
            ->get();

        if ($issuedBooks->isEmpty()) {
            return $issuedBooks;
        }

        $bookIdByIssue = BookCopy::whereIn('issue_id', $issuedBooks->pluck('book_issue_id'))
            ->pluck('book_id', 'issue_id');
        $titleByBook = Books::whereIn('book_id', $bookIdByIssue->values())
            ->pluck('title', 'book_id');

        foreach ($issuedBooks as $issuedBook) {
            $issuedBook->name = $titleByBook[$bookIdByIssue[$issuedBook->book_issue_id] ?? null] ?? null;
            $issuedBook->issued_at = date('d-M', $issuedBook->issued_at);
        }

        return $issuedBooks;
    }
}
