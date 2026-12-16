<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Student;
use App\Models\StudentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Telas de estudantes no layout novo: aprovação, aprovados e cadastro público. */
class StudentPagesTest extends TestCase
{
    use RefreshDatabase;

    // C8: a aprovação saiu do layout antigo do painel para o x-layouts.panel.
    public function test_approval_page_uses_the_new_layout_with_the_same_texts(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create(['branch' => 'SI']);
        $category = StudentCategory::factory()->create(['category' => 'Docente']);

        $this->get('/students-for-approval')
            ->assertOk()
            ->assertSee('<title>Automated Library Management System</title>', false)
            ->assertSeeInOrder(['href="'.route('students-for-approval').'"', 'class="menu-active"', 'Students for approval'], false)
            ->assertSee('Students waiting for their approval to access Library')
            ->assertSee('action="'.route('students-for-approval').'" method="GET" x-data', false)
            ->assertSeeInOrder([
                'Branch', 'name="branch"', 'x-on:change="$el.form.submit()"', '<option value="0" selected>All Branches</option>', '<option value="'.$branch->id.'" >SI</option>', '</select>',
                'Category', 'name="category"', 'x-on:change="$el.form.submit()"', '<option value="0" selected>All Categories</option>', '<option value="'.$category->cat_id.'" >Docente</option>', '</select>',
                'Year', 'name="year"', 'x-on:change="$el.form.submit()"', '<option value="0" selected>All Years</option>', '</select>',
            ], false)
            ->assertSeeInOrder(['<noscript>', '>Filter</button>', '</noscript>'], false)
            ->assertSeeInOrder(['<th>ID</th>', '<th>First Name</th>', '<th>Last Name</th>', '<th>Roll Number</th>', '<th>Branch</th>', '<th>Category</th>', '<th>Approve</th>'], false)
            ->assertSee('No Students for approval for these filters')
            ->assertDontSee('<th>Email ID</th>', false)
            ->assertDontSee('role="alert"', false)
            ->assertDontSee('script.student-approval.js', false)
            ->assertDontSee('script.student-list.js', false)
            ->assertDontSee('approvalstudents_show', false)
            ->assertDontSee('static/scripts/jquery', false);
    }

    public function test_approval_page_has_an_approve_and_a_reject_form_for_each_student(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $student = Student::factory()->pending()->create();
        $action = 'action="'.route('student.update', $student->student_id).'" method="POST"';

        $this->get('/students-for-approval')
            ->assertOk()
            ->assertSeeInOrder([
                '<td>'.$student->student_id.'</td>',
                '<div class="flex gap-2" x-data="{ sending: false }" x-on:pageshow.window="if ($event.persisted) sending = false">',
                $action.' x-on:submit="sending ? $event.preventDefault() : sending = true"', 'name="_token"', 'name="_method" value="PUT"', 'name="flag" value="1"',
                'class="btn btn-success" x-bind:disabled="sending">Approve</button>',
                $action.' x-on:submit="sending ? $event.preventDefault() : sending = true"', 'name="_token"', 'name="_method" value="PUT"', 'name="flag" value="0"',
                'class="btn btn-error" x-bind:disabled="sending">Reject</button>',
                '</div>',
            ], false);
    }

    public function test_approval_year_filter_lists_the_years_of_the_registered_students(): void
    {
        // A10 na tela nova: os anos vêm dos estudantes cadastrados, pendentes ou não.
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create();
        Student::factory()->create(['branch' => $branch->id, 'year' => 2024]);
        Student::factory()->pending()->create(['branch' => $branch->id, 'year' => 2026]);
        Student::factory()->rejected()->create(['branch' => $branch->id, 'year' => 2022]);

        $this->get('/students-for-approval')
            ->assertOk()
            ->assertSeeInOrder([
                'name="year"',
                '<option value="0" selected>All Years</option>',
                '<option value="2026" >2026</option>',
                '<option value="2024" >2024</option>',
                '<option value="2022" >2022</option>',
                '</select>',
            ], false)
            ->assertDontSee('<option value="2015"', false);
    }

    public function test_approval_page_filters_by_category_and_year(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create();
        $category = StudentCategory::factory()->create();
        $wanted = Student::factory()->pending()->create(['branch' => $branch->id, 'category' => $category->cat_id, 'year' => 2023, 'first_name' => 'Procurada']);
        Student::factory()->pending()->create(['branch' => $branch->id, 'category' => $category->cat_id, 'year' => 2024, 'first_name' => 'Outroano']);
        Student::factory()->pending()->create(['branch' => $branch->id, 'year' => 2023, 'first_name' => 'Outracategoria']);

        $this->get('/students-for-approval?category='.$category->cat_id)
            ->assertOk()
            ->assertSee('<option value="'.$category->cat_id.'" selected>', false)
            ->assertSee('Procurada')
            ->assertSee('Outroano')
            ->assertDontSee('Outracategoria');

        $this->get('/students-for-approval?year=2023')
            ->assertOk()
            ->assertSee('<option value="2023" selected>2023</option>', false)
            ->assertSee('Procurada')
            ->assertSee('Outracategoria')
            ->assertDontSee('Outroano');

        $this->get('/students-for-approval?branch=0&category='.$category->cat_id.'&year=2023')
            ->assertOk()
            ->assertSee('<option value="0" selected>All Branches</option>', false)
            ->assertSee('<td>'.$wanted->student_id.'</td>', false)
            ->assertDontSee('Outroano')
            ->assertDontSee('Outracategoria');
    }

    public function test_approval_page_with_all_filters_at_zero_lists_everyone(): void
    {
        // "All" (valor 0) não filtra, como na tela antiga, que nem mandava o filtro.
        $this->withoutVite();
        $this->actingAsLibrarian();
        $students = Student::factory()->pending()->count(3)->sequence(['year' => 2022], ['year' => 2023], ['year' => 2024])->create(['branch' => Branch::factory()->create()->id]);

        $response = $this->get('/students-for-approval?branch=0&category=0&year=0')
            ->assertOk()
            ->assertSee('<option value="0" selected>All Branches</option>', false)
            ->assertSee('<option value="0" selected>All Categories</option>', false)
            ->assertSee('<option value="0" selected>All Years</option>', false);
        foreach ($students as $student) {
            $response->assertSee('<td>'.$student->student_id.'</td>', false);
        }
    }

    public function test_approval_page_with_malformed_or_unknown_filters_lists_everyone(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $student = Student::factory()->pending()->create(['year' => 2024]);
        $other = Student::factory()->pending()->create(['branch' => $student->branch, 'year' => 2023]);

        foreach ([
            'branch[]='.$student->branch, 'category[]='.$student->category, 'year[]=2024', 'page[]=2',
            'branch=999', 'category=abc', 'year=1999', 'branch='.$student->branch.'abc', 'year=2024abc',
            'branch=0'.$student->branch, 'branch='.$student->branch.'.0', 'category=0'.$student->category,
        ] as $query) {
            $this->get('/students-for-approval?'.$query)
                ->assertOk()
                ->assertSee('<td>'.$student->student_id.'</td>', false)
                ->assertSee('<td>'.$other->student_id.'</td>', false)
                ->assertSee('<option value="0" selected>All Branches</option>', false)
                ->assertSee('<option value="0" selected>All Categories</option>', false)
                ->assertSee('<option value="0" selected>All Years</option>', false)
                ->assertDontSee('<option value="'.$student->branch.'" selected>', false)
                ->assertDontSee('<option value="'.$student->category.'" selected>', false)
                ->assertDontSee('<option value="'.$other->category.'" selected>', false)
                ->assertDontSee('<option value="2024" selected>', false);
        }
    }

    public function test_approval_page_shows_the_empty_message_when_no_student_matches(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create();
        Student::factory()->pending()->create(['first_name' => 'Outrocurso']);
        Student::factory()->create(['branch' => $branch->id, 'first_name' => 'Aprovado']);

        $this->get('/students-for-approval?branch='.$branch->id)
            ->assertOk()
            ->assertSee('No Students for approval for these filters')
            ->assertDontSee('Outrocurso')
            ->assertDontSee('Aprovado');
    }

    public function test_approval_page_without_reference_lists_shows_only_the_all_options(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();

        $this->get('/students-for-approval')
            ->assertOk()
            ->assertSeeInOrder(['<option value="0" selected>All Branches</option>', '</select>'], false)
            ->assertSeeInOrder(['<option value="0" selected>All Categories</option>', '</select>'], false)
            ->assertSeeInOrder(['<option value="0" selected>All Years</option>', '</select>'], false)
            ->assertSee('No Students for approval for these filters');
    }

    public function test_approval_page_keeps_the_row_when_branch_and_category_no_longer_exist(): void
    {
        // Como o template antigo, que deixava os nomes em branco.
        $this->withoutVite();
        $this->actingAsLibrarian();
        $student = Student::factory()->pending()->create(['roll_num' => '77', 'year' => 2025]);
        Schema::withoutForeignKeyConstraints(function () use ($student) {
            Branch::whereKey($student->branch)->delete();
            StudentCategory::whereKey($student->category)->delete();
        });

        $this->get('/students-for-approval')
            ->assertOk()
            ->assertSeeInOrder(['<td>'.$student->student_id.'</td>', '<td>77//25</td>', '<td></td>', '<td></td>', '>Approve</button>'], false);
    }

    public function test_approval_page_is_paginated_keeping_the_filters(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create();
        $students = Student::factory()->pending()->count(21)->create(['branch' => $branch->id, 'year' => 2024]);
        $last = $students->last();

        $this->get('/students-for-approval?branch='.$branch->id.'&category=0&year=2024')
            ->assertOk()
            ->assertSee('<td>'.$students[19]->student_id.'</td>', false)
            ->assertDontSee('<td>'.$last->student_id.'</td>', false)
            ->assertSee('/students-for-approval?branch='.$branch->id.'&amp;category=0&amp;year=2024&amp;page=2', false);

        $this->get('/students-for-approval?branch='.$branch->id.'&category=0&year=2024&page=2')
            ->assertOk()
            ->assertSee('<option value="'.$branch->id.'" selected>', false)
            ->assertSee('<option value="2024" selected>2024</option>', false)
            ->assertSee('<td>'.$last->student_id.'</td>', false)
            ->assertDontSee('<td>'.$students[0]->student_id.'</td>', false);
    }

    public static function decisions(): array
    {
        return [
            'aprovar' => ['1', ['approved' => 1, 'rejected' => 0]],
            'rejeitar' => ['0', ['approved' => 0, 'rejected' => 1]],
        ];
    }

    #[DataProvider('decisions')]
    public function test_deciding_from_the_page_returns_to_the_same_filters_with_the_success_message(string $flag, array $status): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create();
        $student = Student::factory()->pending()->create(['branch' => $branch->id, 'year' => 2024, 'first_name' => 'Decidido']);
        $other = Student::factory()->pending()->create(['branch' => $branch->id, 'year' => 2024]);

        $this->from('/students-for-approval?year=2024')
            ->followingRedirects()
            ->put(route('student.update', $student->student_id), ['flag' => $flag])
            ->assertOk()
            ->assertSee('class="alert alert-success"', false)
            ->assertSee('Student&#039;s approval/rejection status successfully changed.', false)
            ->assertSee('<option value="2024" selected>2024</option>', false)
            ->assertSee('<td>'.$other->student_id.'</td>', false)
            ->assertDontSee('Decidido')
            ->assertDontSee('alert-error', false);

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id] + $status);
    }

    public function test_deciding_a_student_already_decided_shows_the_error_on_the_page(): void
    {
        // A5 na tela nova: o erro aparece na lista, não numa página de erro.
        $this->withoutVite();
        $this->actingAsLibrarian();
        $student = Student::factory()->create();

        $this->from('/students-for-approval')
            ->followingRedirects()
            ->put(route('student.update', $student->student_id), ['flag' => '0'])
            ->assertOk()
            ->assertSee('class="alert alert-error"', false)
            ->assertSee('Student is not waiting for approval')
            ->assertSee('Students waiting for their approval to access Library')
            ->assertDontSee('alert-success', false);

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'approved' => 1, 'rejected' => 0]);
    }

    public function test_deciding_an_unknown_or_non_numeric_student_shows_the_error_on_the_page(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();

        foreach (['/student/999', '/student/abc'] as $uri) {
            $this->from('/students-for-approval')
                ->followingRedirects()
                ->put($uri, ['flag' => '1'])
                ->assertOk()
                ->assertSee('class="alert alert-error"', false)
                ->assertSee('Invalid Student ID')
                ->assertSee('Students waiting for their approval to access Library');
        }
    }

    public function test_deciding_with_an_invalid_flag_shows_the_error_on_the_page(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $student = Student::factory()->pending()->create();

        $this->from('/students-for-approval')
            ->followingRedirects()
            ->put(route('student.update', $student->student_id), ['flag' => '2'])
            ->assertOk()
            ->assertSee('class="alert alert-error"', false)
            ->assertSee('The selected flag is invalid.')
            ->assertSee('<td>'.$student->student_id.'</td>', false)
            ->assertDontSee('alert-success', false);

        $this->assertDatabaseHas('students', ['student_id' => $student->student_id, 'approved' => 0, 'rejected' => 0]);
    }

    // C7: a lista de aprovados saiu do layout antigo do painel para o x-layouts.panel.
    public function test_registered_students_page_uses_the_new_layout_with_the_same_texts(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create(['branch' => 'SI']);
        $category = StudentCategory::factory()->create(['category' => 'Docente']);

        $this->get('/registered-students')
            ->assertOk()
            ->assertSee('<title>Automated Library Management System</title>', false)
            ->assertSeeInOrder(['href="'.route('registered-students').'"', 'class="menu-active"', 'All Students Registered'], false)
            ->assertSee('All Students Approved')
            ->assertSee('action="'.route('registered-students').'" method="GET" x-data', false)
            ->assertSeeInOrder([
                'Branch', 'name="branch"', 'x-on:change="$el.form.submit()"', '<option value="0" selected>All Branches</option>', '<option value="'.$branch->id.'" >SI</option>', '</select>',
                'Category', 'name="category"', 'x-on:change="$el.form.submit()"', '<option value="0" selected>All Categories</option>', '<option value="'.$category->cat_id.'" >Docente</option>', '</select>',
                'Year', 'name="year"', 'x-on:change="$el.form.submit()"', '<option value="0" selected>All Years</option>', '</select>',
            ], false)
            ->assertSeeInOrder(['<noscript>', '>Filter</button>', '</noscript>'], false)
            ->assertSeeInOrder(['<th>ID</th>', '<th>First Name</th>', '<th>Last Name</th>', '<th>Roll Number</th>', '<th>Branch</th>', '<th>Category</th>', '<th>Email ID</th>', '<th>Books Issued</th>'], false)
            ->assertSee('No Students for these filters')
            ->assertDontSee('script.students.js', false)
            ->assertDontSee('script.student-list.js', false)
            ->assertDontSee('allstudents_show', false)
            ->assertDontSee('static/scripts/jquery', false);
    }

    public function test_registered_students_year_filter_lists_the_years_of_the_registered_students(): void
    {
        // A10 na tela nova: os anos vêm dos estudantes cadastrados, aprovados ou não.
        $this->withoutVite();
        $this->actingAsLibrarian();
        Student::factory()->create(['year' => 2024]);
        Student::factory()->pending()->create(['year' => 2026]);
        Student::factory()->rejected()->create(['year' => 2024]);

        $this->get('/registered-students')
            ->assertOk()
            ->assertSeeInOrder([
                'name="year"',
                '<option value="0" selected>All Years</option>',
                '<option value="2026" >2026</option>',
                '<option value="2024" >2024</option>',
                '</select>',
            ], false)
            ->assertDontSee('<option value="2015"', false);
    }

    public function test_registered_students_page_filters_by_category_and_year(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $category = StudentCategory::factory()->create();
        $wanted = Student::factory()->create(['category' => $category->cat_id, 'year' => 2023, 'first_name' => 'Procurada']);
        Student::factory()->create(['category' => $category->cat_id, 'year' => 2024, 'first_name' => 'Outroano']);
        Student::factory()->create(['year' => 2023, 'first_name' => 'Outracategoria']);

        $this->get('/registered-students?category='.$category->cat_id)
            ->assertOk()
            ->assertSee('<option value="'.$category->cat_id.'" selected>', false)
            ->assertSee('Procurada')
            ->assertSee('Outroano')
            ->assertDontSee('Outracategoria');

        $this->get('/registered-students?year=2023')
            ->assertOk()
            ->assertSee('<option value="2023" selected>2023</option>', false)
            ->assertSee('Procurada')
            ->assertSee('Outracategoria')
            ->assertDontSee('Outroano');

        $this->get('/registered-students?branch=0&category='.$category->cat_id.'&year=2023')
            ->assertOk()
            ->assertSee('<option value="0" selected>All Branches</option>', false)
            ->assertSee('<td>'.$wanted->student_id.'</td>', false)
            ->assertDontSee('Outroano')
            ->assertDontSee('Outracategoria');
    }

    public function test_registered_students_page_with_all_filters_at_zero_lists_everyone(): void
    {
        // "All" (valor 0) não filtra, como na tela antiga, que nem mandava o filtro.
        $this->withoutVite();
        $this->actingAsLibrarian();
        $students = Student::factory()->count(3)->sequence(['year' => 2022], ['year' => 2023], ['year' => 2024])->create();

        $response = $this->get('/registered-students?branch=0&category=0&year=0')
            ->assertOk()
            ->assertSee('<option value="0" selected>All Branches</option>', false)
            ->assertSee('<option value="0" selected>All Categories</option>', false)
            ->assertSee('<option value="0" selected>All Years</option>', false);
        foreach ($students as $student) {
            $response->assertSee('<td>'.$student->student_id.'</td>', false);
        }
    }

    public function test_registered_students_page_with_malformed_or_unknown_filters_lists_everyone(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $student = Student::factory()->create(['year' => 2024]);
        $other = Student::factory()->create(['year' => 2023]);

        foreach ([
            'branch[]='.$student->branch, 'category[]='.$student->category, 'year[]=2024', 'page[]=2',
            'branch=999', 'category=abc', 'year=1999', 'branch='.$student->branch.'abc', 'year=2024abc',
            'branch=0'.$student->branch, 'branch='.$student->branch.'.0', 'category=0'.$student->category,
        ] as $query) {
            $this->get('/registered-students?'.$query)
                ->assertOk()
                ->assertSee('<td>'.$student->student_id.'</td>', false)
                ->assertSee('<td>'.$other->student_id.'</td>', false)
                ->assertSee('<option value="0" selected>All Branches</option>', false)
                ->assertSee('<option value="0" selected>All Categories</option>', false)
                ->assertSee('<option value="0" selected>All Years</option>', false)
                ->assertDontSee('<option value="'.$student->branch.'" selected>', false)
                ->assertDontSee('<option value="'.$student->category.'" selected>', false)
                ->assertDontSee('<option value="'.$other->category.'" selected>', false)
                ->assertDontSee('<option value="2024" selected>', false);
        }
    }

    public function test_registered_students_page_shows_the_empty_message_when_no_student_matches(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create();
        Student::factory()->create(['first_name' => 'Outrocurso']);
        Student::factory()->pending()->create(['branch' => $branch->id, 'first_name' => 'Pendente']);

        $this->get('/registered-students?branch='.$branch->id)
            ->assertOk()
            ->assertSee('No Students for these filters')
            ->assertDontSee('Outrocurso')
            ->assertDontSee('Pendente');
    }

    public function test_registered_students_page_without_reference_lists_shows_only_the_all_options(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();

        $this->get('/registered-students')
            ->assertOk()
            ->assertSeeInOrder(['<option value="0" selected>All Branches</option>', '</select>'], false)
            ->assertSeeInOrder(['<option value="0" selected>All Categories</option>', '</select>'], false)
            ->assertSeeInOrder(['<option value="0" selected>All Years</option>', '</select>'], false)
            ->assertSee('No Students for these filters');
    }

    public function test_registered_students_page_keeps_the_row_when_branch_and_category_no_longer_exist(): void
    {
        // Como o template antigo, que deixava os nomes em branco.
        $this->withoutVite();
        $this->actingAsLibrarian();
        $student = Student::factory()->create(['roll_num' => '77', 'year' => 2025]);
        Schema::withoutForeignKeyConstraints(function () use ($student) {
            Branch::whereKey($student->branch)->delete();
            StudentCategory::whereKey($student->category)->delete();
        });

        $this->get('/registered-students')
            ->assertOk()
            ->assertSeeInOrder(['<td>'.$student->student_id.'</td>', '<td>77//25</td>', '<td></td>', '<td></td>', '<td>'.$student->email_id.'</td>'], false);
    }

    public function test_registered_students_page_is_paginated_keeping_the_filters(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create();
        $students = Student::factory()->count(21)->create(['branch' => $branch->id, 'year' => 2024]);
        $last = $students->last();

        $this->get('/registered-students?branch='.$branch->id.'&category=0&year=2024')
            ->assertOk()
            ->assertSee('<td>'.$students[19]->student_id.'</td>', false)
            ->assertDontSee('<td>'.$last->student_id.'</td>', false)
            ->assertSee('/registered-students?branch='.$branch->id.'&amp;category=0&amp;year=2024&amp;page=2', false);

        $this->get('/registered-students?branch='.$branch->id.'&category=0&year=2024&page=2')
            ->assertOk()
            ->assertSee('<option value="'.$branch->id.'" selected>', false)
            ->assertSee('<option value="2024" selected>2024</option>', false)
            ->assertSee('<td>'.$last->student_id.'</td>', false)
            ->assertDontSee('<td>'.$students[0]->student_id.'</td>', false);
    }

    // C3: o cadastro saiu do layout antigo das contas para o x-layouts.guest.
    public function test_registration_form_uses_the_new_layout_with_the_same_fields_and_texts(): void
    {
        $this->withoutVite();
        $branch = Branch::factory()->create(['branch' => 'SI']);
        $category = StudentCategory::factory()->create(['category' => 'Graduacao']);

        $this->get('/student-registration')
            ->assertOk()
            ->assertSee('<title>Automated Library Management System</title>', false)
            ->assertSee('Student Registration Form')
            ->assertSee('action="'.route('student-registration-post').'" method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSeeInOrder([
                'name="first"', 'placeholder="First Name"',
                'name="last"', 'placeholder="Last Name"',
                'type="number"', 'name="rollnumber"', 'placeholder="Roll number"',
                'name="branch"', '<option value="'.$branch->id.'"', '>SI</option>',
                'type="number"', 'name="year"', 'placeholder="Year"',
                'type="email"', 'name="email"', 'placeholder="Email ID"',
                'name="category"', '<option value="'.$category->cat_id.'"', '>Graduacao</option>',
            ], false)
            ->assertSee('>Register for Library</button>', false)
            ->assertSee('href="'.route('account-sign-in').'"', false)
            ->assertSee('Go Back!')
            ->assertDontSee('static/scripts/jquery', false)
            ->assertDontSee('role="alert"', false);
    }

    public function test_registration_shows_the_success_alert_on_the_form(): void
    {
        $this->withoutVite();
        $branch = Branch::factory()->create();
        $category = StudentCategory::factory()->create();

        $this->followingRedirects()
            ->post('/student-registration', [
                'first' => 'Ana',
                'last' => 'Souza',
                'rollnumber' => '1001',
                'branch' => $branch->id,
                'year' => '2024',
                'email' => 'ana@example.com',
                'category' => $category->cat_id,
            ])
            ->assertOk()
            ->assertSee('class="alert alert-success"', false)
            ->assertSee('Your request has been raised, you will be soon approved!')
            ->assertDontSee('value="Ana"', false);
    }

    public function test_invalid_registration_shows_the_errors_under_the_fields_with_the_typed_input(): void
    {
        $this->withoutVite();

        $this->followingRedirects()
            ->post('/student-registration', ['last' => 'Souza', 'email' => 'ana@example.com'])
            ->assertOk()
            ->assertSee('<p id="first-error" class="text-error">The first field is required.</p>', false)
            ->assertSee('<p id="rollnumber-error" class="text-error">The rollnumber field is required.</p>', false)
            ->assertSee('<p id="branch-error" class="text-error">The branch field is required.</p>', false)
            ->assertSee('<p id="year-error" class="text-error">The year field is required.</p>', false)
            ->assertSee('<p id="category-error" class="text-error">The category field is required.</p>', false)
            ->assertSee('value="Souza"', false)
            ->assertSee('value="ana@example.com"', false)
            ->assertDontSee('last-error', false)
            ->assertDontSee('email-error', false)
            ->assertDontSee('role="alert"', false);
    }

    public function test_registration_form_starts_without_a_selected_branch_or_category(): void
    {
        $this->withoutVite();
        Branch::factory()->count(2)->create();
        StudentCategory::factory()->count(2)->create();

        $this->get('/student-registration')
            ->assertOk()
            ->assertSee('<select id="category" name="category" class="select w-full">', false)
            ->assertSee('<option value="', false)
            ->assertDontSee('selected', false);
    }

    public function test_registration_form_keeps_the_chosen_branch_and_category_after_an_error(): void
    {
        // Mudança de propósito (M1): antes os dois selects voltavam para a primeira opção.
        $this->withoutVite();
        $branches = Branch::factory()->count(3)->create();
        $categories = StudentCategory::factory()->count(3)->create();

        $html = $this->followingRedirects()
            ->post('/student-registration', [
                'first' => 'Ana Maria',
                'branch' => (string) $branches[1]->id,
                'category' => (string) $categories[2]->cat_id,
            ])
            ->assertOk()
            ->getContent();

        $this->assertSame([(string) $branches[1]->id], $this->selectedValues($html, 'branch'));
        $this->assertSame([(string) $categories[2]->cat_id], $this->selectedValues($html, 'category'));
    }

    /**
     * Valores das opções marcadas como selected dentro do <select name="...">.
     */
    private function selectedValues(string $html, string $name): array
    {
        $this->assertSame(1, preg_match('/<select[^>]*name="'.$name.'"[^>]*>(.*?)<\/select>/s', $html, $select));
        preg_match_all('/<option value="([^"]*)"\s+selected>/', $select[1], $selected);

        return $selected[1];
    }
}
