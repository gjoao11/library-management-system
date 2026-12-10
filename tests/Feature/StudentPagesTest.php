<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Student;
use App\Models\StudentCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Telas de estudantes: o HTML das telas novas e o que a aprovação antiga precisa para o JavaScript. */
class StudentPagesTest extends TestCase
{
    use RefreshDatabase;

    public static function listPages(): array
    {
        return [
            'aprovação' => ['/students-for-approval', 'script.student-approval.js', 'approvalstudents_show', 'approval-table'],
        ];
    }

    #[DataProvider('listPages')]
    public function test_list_page_has_filters_scripts_and_row_template(string $uri, string $pageScript, string $templateId, string $tableId): void
    {
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create(['branch' => 'SI']);
        $category = StudentCategories::factory()->create(['category' => 'Docente']);

        $this->get($uri)
            ->assertOk()
            ->assertSee('<select class="span3" id="branch_select">', false)
            ->assertSee('<option value="'.$branch->id.'">SI</option>', false)
            ->assertSee('<option value="'.$category->cat_id.'">Docente</option>', false)
            ->assertSee('<option value="0">All Branches</option>', false)
            ->assertSee('<option value="0">All Years</option>', false)
            ->assertSee('<tbody id="'.$tableId.'">', false)
            // a listagem comum precisa vir antes do script da página, e o template depois dos dois
            ->assertSeeInOrder([
                'static/custom/js/script.common.js',
                'var branches_list',
                'static/custom/js/script.student-list.js',
                'static/custom/js/'.$pageScript,
                '<script type="text/template" id="'.$templateId.'">',
            ], false);
    }

    #[DataProvider('listPages')]
    public function test_year_filter_lists_the_years_of_the_registered_students(string $uri, string $pageScript, string $templateId, string $tableId): void
    {
        // A10: antes o filtro tinha só 2011 a 2015, fixos na view.
        $this->actingAsLibrarian();
        Student::factory()->create(['year' => 2024]);
        Student::factory()->pending()->create(['year' => 2026]);
        Student::factory()->rejected()->create(['year' => 2024]);

        $this->get($uri)
            ->assertOk()
            ->assertSeeInOrder([
                '<option value="0">All Years</option>',
                '<option value="2026">2026</option>',
                '<option value="2024">2024</option>',
                '</select>',
            ], false)
            ->assertDontSee('<option>2015</option>', false);
    }

    public function test_approval_row_template_has_the_common_columns_and_the_buttons(): void
    {
        $this->actingAsLibrarian();

        $this->get('/students-for-approval')
            ->assertOk()
            ->assertSeeInOrder([
                '<tr data-student-id="<%- obj.student_id %>">',
                '<td><%- obj.first_name %></td>',
                '<td><%- obj.last_name %></td>',
                '<td><%- obj.roll_num %>/<%- student_branch %>/<%- student_year %></td>',
                '<td><%- student_category %></td>',
                'data-status="1">Approve</a>',
                'data-status="0">Reject</a>',
                '</tr>',
            ], false);
    }

    // C7: a lista de aprovados saiu do layout antigo do painel para o x-layouts.panel.
    public function test_registered_students_page_uses_the_new_layout_with_the_same_texts(): void
    {
        $this->withoutVite();
        $this->actingAsLibrarian();
        $branch = Branch::factory()->create(['branch' => 'SI']);
        $category = StudentCategories::factory()->create(['category' => 'Docente']);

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
        $category = StudentCategories::factory()->create();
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
        Branch::whereKey($student->branch)->delete();
        StudentCategories::whereKey($student->category)->delete();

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
        $category = StudentCategories::factory()->create(['category' => 'Graduacao']);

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
        $category = StudentCategories::factory()->create();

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
        StudentCategories::factory()->count(2)->create();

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
        $categories = StudentCategories::factory()->count(3)->create();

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
