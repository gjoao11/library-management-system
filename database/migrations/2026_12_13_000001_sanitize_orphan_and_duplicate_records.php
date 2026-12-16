<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Ordem dos pais para os filhos, para que a remoção de um pai órfão
        // também limpe seus filhos na sequência.

        // 1. Remove estudantes órfãos (curso ou categoria inexistente).
        DB::table('students')
            ->whereNotIn('branch', DB::table('branches')->select('id'))
            ->orWhereNotIn('category', DB::table('student_categories')->select('cat_id'))
            ->delete();

        // 2. Remove livros órfãos (categoria ou usuário inexistente).
        DB::table('books')
            ->whereNotIn('category_id', DB::table('book_categories')->select('id'))
            ->orWhereNotIn('added_by', DB::table('users')->select('id'))
            ->delete();

        // 3. Remove exemplares órfãos (livro ou usuário inexistente).
        DB::table('book_issue')
            ->whereNotIn('book_id', DB::table('books')->select('book_id'))
            ->orWhereNotIn('added_by', DB::table('users')->select('id'))
            ->delete();

        // 4. Remove empréstimos órfãos (exemplar, estudante ou usuário inexistente).
        DB::table('book_issue_log')
            ->whereNotIn('book_issue_id', DB::table('book_issue')->select('issue_id'))
            ->orWhereNotIn('student_id', DB::table('students')->select('student_id'))
            ->orWhereNotIn('issue_by', DB::table('users')->select('id'))
            ->delete();

        // 5. Desduplica usernames repetidos em users, preservando o menor id.
        $duplicates = DB::table('users')
            ->select('username')
            ->groupBy('username')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('username');

        foreach ($duplicates as $username) {
            $ids = DB::table('users')
                ->where('username', $username)
                ->orderBy('id')
                ->pluck('id');

            foreach ($ids->skip(1) as $duplicateId) {
                DB::table('users')
                    ->where('id', $duplicateId)
                    ->update(['username' => $username.'_'.$duplicateId]);
            }
        }
    }

    public function down(): void
    {
        // Saneamento de dados não é reversível sem cópia de segurança.
    }
};
