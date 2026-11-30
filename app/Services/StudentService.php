<?php

namespace App\Services;

use App\Models\Books;
use App\Models\Issue;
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
        // saem do model para não aparecerem no JSON.
        $categoryName = $student->studentCategory->category;
        $branchName = $student->studentBranch->branch;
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
     * N empréstimos do estudante, sendo N o books_issued.
     *
     * A consulta pede os mais recentes por created_at, mas essa coluna fica
     * nula (Logs não grava timestamps). Na prática saem os N primeiros que o
     * banco devolver, inclusive empréstimos já devolvidos. É um defeito
     * herdado do legado, mantido de propósito: a consulta é a mesma de antes,
     * porque trocá-la (por um JOIN, por exemplo) poderia mudar a ordem dos
     * empates e, com ela, os livros mostrados. O que muda é o título do
     * livro, que antes custava duas consultas por empréstimo e agora custa
     * duas no total.
     */
    private function issuedBooks(int|string $id, int $booksIssued): Collection
    {
        $issuedBooks = Logs::select('book_issue_id', 'issued_at')
            ->where('student_id', '=', $id)
            ->orderBy('created_at', 'desc')
            ->take($booksIssued)
            ->get();

        if ($issuedBooks->isEmpty()) {
            return $issuedBooks;
        }

        $bookIdByIssue = Issue::whereIn('issue_id', $issuedBooks->pluck('book_issue_id'))
            ->pluck('book_id', 'issue_id');
        $titleByBook = Books::whereIn('book_id', $bookIdByIssue->values())
            ->pluck('title', 'book_id');

        foreach ($issuedBooks as $issuedBook) {
            $issuedBook->name = $titleByBook[$bookIdByIssue[$issuedBook->book_issue_id]];
            $issuedBook->issued_at = date('d-M', $issuedBook->issued_at);
        }

        return $issuedBooks;
    }
}
