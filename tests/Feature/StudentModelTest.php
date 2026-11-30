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
        Student::factory()->create(['approved' => 1, 'rejected' => 1]);

        $this->assertSame([$pending->student_id], Student::pending()->pluck('student_id')->all());
    }

    public function test_approved_scope_returns_only_approved_students(): void
    {
        // Aprovado e depois rejeitado não conta como aprovado, como no where antigo.
        $approved = Student::factory()->create();
        Student::factory()->pending()->create();
        Student::factory()->rejected()->create();
        Student::factory()->create(['approved' => 1, 'rejected' => 1]);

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

    public function test_loaded_relations_do_not_replace_the_id_columns_in_json(): void
    {
        // O front lê "branch" e "category" como IDs no JSON das listagens. Uma
        // relação carregada com o mesmo nome sobrescreveria essas chaves.
        $branch = Branch::factory()->create();
        $category = StudentCategories::factory()->create();
        $created = Student::factory()->create(['branch' => $branch->id, 'category' => $category->cat_id]);

        $json = Student::with('studentBranch', 'studentCategory')->find($created->student_id)->toArray();

        $this->assertSame($branch->id, $json['branch']);
        $this->assertSame($category->cat_id, $json['category']);
        $this->assertSame($branch->id, $json['student_branch']['id']);
        $this->assertSame($category->cat_id, $json['student_category']['cat_id']);
    }
}
