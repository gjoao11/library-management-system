<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Student;
use App\Models\StudentCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Telas de estudantes do painel e do cadastro público: o que o HTML precisa
 * ter para o JavaScript funcionar (filtros, scripts na ordem certa e template).
 */
class StudentPagesTest extends TestCase
{
    use RefreshDatabase;

    public static function listPages(): array
    {
        return [
            'aprovação' => ['/students-for-approval', 'script.student-approval.js', 'approvalstudents_show', 'approval-table'],
            'aprovados' => ['/registered-students', 'script.students.js', 'allstudents_show', 'students-table'],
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

    public function test_approved_row_template_has_the_common_columns_email_and_books(): void
    {
        $this->actingAsLibrarian();

        $this->get('/registered-students')
            ->assertOk()
            ->assertSeeInOrder([
                '<tr data-student-id="<%- obj.student_id %>">',
                '<td><%- obj.first_name %></td>',
                '<td><%- obj.last_name %></td>',
                '<td><%- student_category %></td>',
                '<td><%- obj.email_id %></td>',
                '<td><%- obj.books_issued %></td>',
                '</tr>',
            ], false)
            ->assertDontSee('student-status', false);
    }

    public function test_registration_form_starts_without_a_selected_branch_or_category(): void
    {
        Branch::factory()->count(2)->create();
        StudentCategories::factory()->count(2)->create();

        $this->get('/student-registration')
            ->assertOk()
            ->assertSee('<select class="span4" style="margin-bottom: 0;" name="category">', false)
            ->assertSee('<option value="', false)
            ->assertDontSee('selected', false);
    }

    public function test_registration_form_keeps_the_chosen_branch_and_category_after_an_error(): void
    {
        // Mudança de propósito (M1): antes os dois selects voltavam para a primeira opção.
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
