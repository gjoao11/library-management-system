<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Student;
use App\Models\StudentCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_scope_returns_only_students_waiting_for_approval(): void
    {
        $pending = Student::factory()->pending()->create();
        Student::factory()->create();
        Student::factory()->rejected()->create();

        $this->assertSame([$pending->student_id], Student::pending()->pluck('student_id')->all());
    }

    public function test_approved_scope_returns_only_approved_students(): void
    {
        $approved = Student::factory()->create();
        Student::factory()->pending()->create();
        Student::factory()->rejected()->create();

        $this->assertSame([$approved->student_id], Student::approved()->pluck('student_id')->all());
    }

    public function test_student_belongs_to_branch_and_category(): void
    {
        $branch = Branch::factory()->create(['branch' => 'SI']);
        $category = StudentCategories::factory()->create(['category' => 'Graduacao']);
        $student = Student::factory()->create(['branch' => $branch->id, 'category' => $category->cat_id]);

        $this->assertTrue($student->studentBranch->is($branch));
        $this->assertTrue($student->studentCategory->is($category));
    }

    public function test_relations_do_not_replace_the_id_columns(): void
    {
        // O front lê "branch" e "category" como IDs no JSON das listagens.
        $student = Student::factory()->create()->load('studentBranch', 'studentCategory');

        $this->assertIsInt($student->branch);
        $this->assertIsInt($student->category);
    }
}
