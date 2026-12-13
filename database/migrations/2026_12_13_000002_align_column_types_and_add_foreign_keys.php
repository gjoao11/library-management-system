<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Iguala os tipos das colunas relacionadas às chaves primárias (increments = unsignedInteger).
        Schema::table('book_issue', function (Blueprint $table) {
            $table->unsignedInteger('book_id')->change();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->unsignedInteger('branch')->change();
        });

        // Cria as chaves estrangeiras.
        Schema::table('books', function (Blueprint $table) {
            $table->foreign('category_id')->references('id')->on('book_categories');
            $table->foreign('added_by')->references('id')->on('users');
        });

        Schema::table('book_issue', function (Blueprint $table) {
            $table->foreign('book_id')->references('book_id')->on('books');
            $table->foreign('added_by')->references('id')->on('users');
        });

        Schema::table('book_issue_log', function (Blueprint $table) {
            $table->foreign('book_issue_id')->references('issue_id')->on('book_issue');
            $table->foreign('student_id')->references('student_id')->on('students');
            $table->foreign('issue_by')->references('id')->on('users');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreign('category')->references('cat_id')->on('student_categories');
            $table->foreign('branch')->references('id')->on('branches');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['category']);
            $table->dropForeign(['branch']);
        });

        Schema::table('book_issue_log', function (Blueprint $table) {
            $table->dropForeign(['book_issue_id']);
            $table->dropForeign(['student_id']);
            $table->dropForeign(['issue_by']);
        });

        Schema::table('book_issue', function (Blueprint $table) {
            $table->dropForeign(['book_id']);
            $table->dropForeign(['added_by']);
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['added_by']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->tinyInteger('branch')->default(0)->change();
        });

        Schema::table('book_issue', function (Blueprint $table) {
            $table->integer('book_id')->change();
        });
    }
};
