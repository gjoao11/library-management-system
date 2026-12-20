<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Student;
use Illuminate\Support\Collection as SupportCollection;

class StudentService
{
    /**
     * Ficha do estudante como o painel espera: ano com 2 dígitos, curso e
     * categoria pelo nome, e só os campos que fazem sentido para a situação
     * dele (rejeitado, pendente ou aprovado, este com os livros emprestados).
     */
    public function show(int|string $id): ?Student
    {
        // books_issued é a contagem dos empréstimos em aberto (E7).
        $student = Student::withCount('openLoans as books_issued')->find($id);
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

        if ($student->status === 'rejected') {
            unset($student->status);
            unset($student->books_issued);
            $student->rejected = true;

            return $student;
        }

        if ($student->status === 'pending') {
            unset($student->status);
            unset($student->books_issued);
            $student->approved = false;

            return $student;
        }

        unset($student->status);

        $student->issued_books = $this->issuedBooks($id);

        return $student;
    }

    /**
     * Empréstimos em aberto do estudante, do mais recente para o mais antigo.
     * Até a fase A a consulta não filtrava os devolvidos e ordenava por
     * created_at, que é sempre nulo; até o E7 ela ainda era limitada ao
     * contador books_issued, que agora é a contagem desses mesmos empréstimos.
     * Se o exemplar ou o livro não existir mais, o nome fica nulo.
     */
    private function issuedBooks(int|string $id): SupportCollection
    {
        $issuedBooks = Loan::select('book_issue_id', 'issued_at')
            ->where('student_id', '=', $id)
            ->whereNull('return_time')
            ->orderBy('issued_at', 'desc')
            ->get();

        if ($issuedBooks->isEmpty()) {
            return $issuedBooks;
        }

        $bookIdByIssue = BookCopy::whereIn('issue_id', $issuedBooks->pluck('book_issue_id'))
            ->pluck('book_id', 'issue_id');
        $titleByBook = Book::whereIn('book_id', $bookIdByIssue->values())
            ->pluck('title', 'book_id');

        return $issuedBooks->map(function (Loan $issuedBook) use ($bookIdByIssue, $titleByBook) {
            return (object) [
                'book_issue_id' => $issuedBook->book_issue_id,
                'issued_at' => $issuedBook->issued_at->format('d-M'),
                'name' => $titleByBook[$bookIdByIssue[$issuedBook->book_issue_id] ?? null] ?? null,
            ];
        });
    }
}
