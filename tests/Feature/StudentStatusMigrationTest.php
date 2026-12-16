<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\StudentCategory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentStatusMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_rejects_invalid_student_status(): void
    {
        $branch = Branch::factory()->create();
        $category = StudentCategory::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('students')->insert([
            'first_name' => 'Ana',
            'last_name' => 'Silva',
            'status' => 'invalid_status',
            'category' => $category->cat_id,
            'roll_num' => '1001',
            'branch' => $branch->id,
            'year' => 2024,
            'books_issued' => 0,
            'email_id' => 'ana@example.com',
        ]);
    }
}
