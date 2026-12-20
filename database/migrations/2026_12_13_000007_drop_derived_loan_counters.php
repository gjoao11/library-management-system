<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remove os contadores students.books_issued e book_issue.available_status
 * (E7 do plano de evolução). Os dois repetiam o que os empréstimos já dizem:
 * quantos livros o estudante tem e se o exemplar está emprestado. Agora os
 * dois são calculados a partir dos empréstimos em aberto (return_time nulo),
 * e não há mais um segundo lugar para ficar fora de sincronia.
 *
 * Nada se perde: os empréstimos são a fonte. O down() recria as colunas e
 * as preenche a partir deles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('books_issued');
        });

        Schema::table('book_issue', function (Blueprint $table) {
            $table->dropColumn('available_status');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->tinyInteger('books_issued')->default(0)->after('year');
        });

        Schema::table('book_issue', function (Blueprint $table) {
            $table->tinyInteger('available_status')->default(1)->after('book_id');
        });

        DB::statement(
            'UPDATE students SET books_issued = ('
            .'SELECT COUNT(*) FROM book_issue_log'
            .' WHERE book_issue_log.student_id = students.student_id'
            .' AND book_issue_log.return_time IS NULL)'
        );

        DB::table('book_issue')
            ->whereIn('issue_id', DB::table('book_issue_log')->whereNull('return_time')->select('book_issue_id'))
            ->update(['available_status' => 0]);
    }
};
