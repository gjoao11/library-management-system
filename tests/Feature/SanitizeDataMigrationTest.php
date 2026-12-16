<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SanitizeDataMigrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Sem transação em volta do teste: ele tira o índice único de username
     * (DDL), e o MySQL faz commit implícito em DDL. O banco é recriado no fim.
     */
    protected $connectionsToTransact = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->beforeApplicationDestroyed(fn () => $this->artisan('migrate:fresh'));
    }

    public function test_migration_removes_orphan_records_and_deduplicates_usernames(): void
    {
        // O E5 criou o índice único em username. Para simular o banco de antes
        // do saneamento, com usernames repetidos, o índice sai durante o teste.
        $uniqueUsername = require database_path('migrations/2026_12_13_000005_add_unique_index_to_users_username.php');
        $uniqueUsername->down();

        $userId = DB::table('users')->insertGetId([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => bcrypt('secret'),
            'is_admin' => 1,
        ]);

        $dupUserId = DB::table('users')->insertGetId([
            'name' => 'Admin 2',
            'username' => 'admin',
            'password' => bcrypt('secret'),
            'is_admin' => 0,
        ]);

        $branchId = DB::table('branches')->insertGetId(['branch' => 'ADS']);
        $studentCatId = DB::table('student_categories')->insertGetId([
            'category' => 'Graduacao',
            'max_allowed' => 3,
        ]);
        $bookCatId = DB::table('book_categories')->insertGetId(['category' => 'TI']);

        $validBookId = DB::table('books')->insertGetId([
            'title' => 'Clean Code',
            'author' => 'Robert Martin',
            'description' => 'Book',
            'category_id' => $bookCatId,
            'added_by' => $userId,
        ]);

        $validCopyId = DB::table('book_issue')->insertGetId([
            'book_id' => $validBookId,
            'available_status' => 1,
            'added_by' => $userId,
        ]);

        $validStudentId = DB::table('students')->insertGetId([
            'first_name' => 'Ana',
            'last_name' => 'Silva',
            'status' => 'approved',
            'category' => $studentCatId,
            'roll_num' => '1001',
            'branch' => $branchId,
            'year' => 2024,
            'books_issued' => 0,
            'email_id' => 'ana@example.com',
        ]);

        DB::table('book_issue_log')->insert([
            'book_issue_id' => $validCopyId,
            'student_id' => $validStudentId,
            'issue_by' => $userId,
            'issued_at' => now(),
            'return_time' => null,
        ]);

        Schema::withoutForeignKeyConstraints(function () use ($userId, $validCopyId, $validStudentId, $studentCatId) {
            $orphanBookId = DB::table('books')->insertGetId([
                'title' => 'Orphan Book',
                'author' => 'Unknown',
                'description' => 'Orphan',
                'category_id' => 99999,
                'added_by' => $userId,
            ]);

            $copyOfOrphanBookId = DB::table('book_issue')->insertGetId([
                'book_id' => $orphanBookId,
                'available_status' => 1,
                'added_by' => $userId,
            ]);
            DB::table('book_issue')->insert([
                'book_id' => 99999,
                'available_status' => 1,
                'added_by' => $userId,
            ]);

            $orphanStudentId = DB::table('students')->insertGetId([
                'first_name' => 'Orphan',
                'last_name' => 'Student',
                'status' => 'approved',
                'category' => $studentCatId,
                'roll_num' => '1002',
                'branch' => 127,
                'year' => 2024,
                'books_issued' => 0,
                'email_id' => 'orphan@example.com',
            ]);

            DB::table('book_issue_log')->insert([
                'book_issue_id' => $copyOfOrphanBookId,
                'student_id' => $validStudentId,
                'issue_by' => $userId,
                'issued_at' => now(),
                'return_time' => null,
            ]);
            DB::table('book_issue_log')->insert([
                'book_issue_id' => $validCopyId,
                'student_id' => $orphanStudentId,
                'issue_by' => $userId,
                'issued_at' => now(),
                'return_time' => null,
            ]);
            DB::table('book_issue_log')->insert([
                'book_issue_id' => 99999,
                'student_id' => $validStudentId,
                'issue_by' => $userId,
                'issued_at' => now(),
                'return_time' => null,
            ]);
        });

        $migration = require database_path('migrations/2026_12_13_000001_sanitize_orphan_and_duplicate_records.php');
        // Em produção esta migration roda antes das chaves estrangeiras (E2);
        // aqui as FKs já existem, então elas são desligadas durante a limpeza.
        Schema::withoutForeignKeyConstraints(fn () => $migration->up());

        $this->assertSame(1, DB::table('books')->count());
        $this->assertSame(1, DB::table('book_issue')->count());
        $this->assertSame(1, DB::table('students')->count());
        $this->assertSame(1, DB::table('book_issue_log')->count());
        $this->assertSame('admin', DB::table('users')->where('id', $userId)->value('username'));
        $this->assertSame('admin_'.$dupUserId, DB::table('users')->where('id', $dupUserId)->value('username'));

        // Depois do saneamento, o índice único do E5 volta sem erro.
        $uniqueUsername->up();
    }
}
