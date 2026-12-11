<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Tests\TestCase;

class FrontComponentsTest extends TestCase
{
    private function flashOldInput(array $input): void
    {
        // Sem requisição HTTP, o old() só lê a sessão se ela estiver presa ao request.
        session()->flashInput($input);
        request()->setLaravelSession(session()->driver());
    }

    public function test_field_renders_label_input_and_old_value(): void
    {
        $this->withViewErrors([]);
        $this->flashOldInput(['username' => 'maria']);

        $this->blade('<x-field name="username" label="Username" required />')
            ->assertSee('<label class="fieldset-legend" for="username">Username</label>', false)
            ->assertSee('type="text"', false)
            ->assertSee('name="username"', false)
            ->assertSee('value="maria"', false)
            ->assertSee('class="input w-full"', false)
            ->assertSee('required="required"', false)
            ->assertSee('<div class="fieldset">', false)
            ->assertDontSee('input-error', false)
            ->assertDontSee('aria-invalid', false)
            ->assertDontSee('aria-describedby', false);
    }

    public function test_field_uses_the_given_value_without_old_input(): void
    {
        $this->withViewErrors([]);

        $this->blade('<x-field name="title" label="Title" value="Dom Casmurro" />')
            ->assertSee('value="Dom Casmurro"', false);
    }

    public function test_field_shows_the_validation_error(): void
    {
        $this->withViewErrors(['username' => 'The username field is required.']);

        $this->blade('<x-field name="username" label="Username" />')
            ->assertSee('input-error', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="username-error"', false)
            ->assertSee('<p id="username-error" class="text-error">The username field is required.</p>', false);
    }

    public function test_field_joins_its_error_with_a_given_aria_describedby(): void
    {
        $this->withViewErrors(['username' => 'The username field is required.']);

        $this->blade('<x-field name="username" label="Username" aria-describedby="username-hint" />')
            ->assertSee('aria-describedby="username-error username-hint"', false);
    }

    public function test_field_with_array_name_uses_dot_notation_for_old_and_errors(): void
    {
        $this->withViewErrors(['book.title' => 'Title is required.']);
        $this->flashOldInput(['book' => ['title' => 'Iracema']]);

        $this->blade('<x-field name="book[title]" label="Title" />')
            ->assertSee('name="book[title]"', false)
            ->assertSee('id="book-title"', false)
            ->assertSee('value="Iracema"', false)
            ->assertSee('Title is required.');
    }

    public function test_password_field_never_repeats_the_old_value(): void
    {
        $this->withViewErrors([]);
        $this->flashOldInput(['password' => 'segredo']);

        $this->blade('<x-field name="password" label="Password" type="password" />')
            ->assertSee('type="password"', false)
            ->assertDontSee('segredo')
            ->assertDontSee('value=', false);
    }

    public function test_field_reads_the_error_from_the_given_bag(): void
    {
        // C10: dois formulários na mesma tela com o mesmo nome de campo, cada um com seu error bag.
        $this->withViewErrors(['data.bookID' => 'The Book ID field must be an integer.'], 'return');

        $this->blade('<x-field name="data[bookID]" id="return-book-id" label="Book ID" bag="return" />')
            ->assertSee('<p id="return-book-id-error" class="text-error">The Book ID field must be an integer.</p>', false)
            ->assertSee('aria-describedby="return-book-id-error"', false);

        $this->blade('<x-field name="data[bookID]" id="issue-book-id" label="Book ID" bag="issue" />')
            ->assertDontSee('text-error', false)
            ->assertDontSee('aria-invalid', false);

        $this->blade('<x-field name="data[bookID]" label="Book ID" />')
            ->assertDontSee('text-error', false);
    }

    public function test_field_can_ignore_the_old_input(): void
    {
        $this->withViewErrors([]);
        $this->flashOldInput(['data' => ['bookID' => '7']]);

        $this->blade('<x-field name="data[bookID]" label="Book ID" :keep-old="false" />')
            ->assertSee('value=""', false)
            ->assertDontSee('value="7"', false);

        $this->blade('<x-field name="data[bookID]" label="Book ID" />')
            ->assertSee('value="7"', false);
    }

    public function test_field_with_a_list_as_old_input_renders_empty(): void
    {
        // Um POST forjado com data[bookID][]=1 não pode quebrar a página que mostra o erro.
        $this->withViewErrors([]);
        $this->flashOldInput(['data' => ['bookID' => ['1']]]);

        $this->blade('<x-field name="data[bookID]" label="Book ID" />')
            ->assertSee('value=""', false);
    }

    public function test_select_renders_label_and_options_without_a_selected_one(): void
    {
        $this->withViewErrors([]);

        $this->blade('<x-select name="branch" label="Branch" :options="[1 => \'SI\', 2 => \'ADS\']" />')
            ->assertSee('<label class="fieldset-legend" for="branch">Branch</label>', false)
            ->assertSee('<select id="branch" name="branch" class="select w-full">', false)
            ->assertSeeInOrder(['<option value="1"', '>SI</option>', '<option value="2"', '>ADS</option>'], false)
            ->assertDontSee('selected', false)
            ->assertDontSee('aria-invalid', false);
    }

    public function test_select_marks_the_old_value(): void
    {
        $this->withViewErrors([]);
        $this->flashOldInput(['branch' => '2']);

        $this->blade('<x-select name="branch" label="Branch" :options="[1 => \'SI\', 2 => \'ADS\']" value="1" />')
            ->assertSee('<option value="2" selected>ADS</option>', false)
            ->assertSeeInOrder(['<option value="1"', '>SI</option>'], false)
            ->assertDontSee('<option value="1" selected>', false);
    }

    public function test_select_marks_the_given_value_without_old_input(): void
    {
        $this->withViewErrors([]);

        $this->blade('<x-select name="branch" label="Branch" :options="[1 => \'SI\', 2 => \'ADS\']" value="2" />')
            ->assertSee('<option value="2" selected>ADS</option>', false)
            ->assertDontSee('<option value="1" selected>', false);
    }

    public function test_select_shows_the_validation_error(): void
    {
        $this->withViewErrors(['branch' => 'The branch field is required.']);

        $this->blade('<x-select name="branch" label="Branch" :options="[1 => \'SI\']" />')
            ->assertSee('select-error', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="branch-error"', false)
            ->assertSee('<p id="branch-error" class="text-error">The branch field is required.</p>', false);
    }

    public function test_button_is_a_primary_submit_by_default(): void
    {
        $this->blade('<x-button>Save</x-button>')
            ->assertSee('<button type="submit" class="btn btn-primary">Save</button>', false);
    }

    public function test_button_accepts_variant_type_and_extra_classes(): void
    {
        $this->blade('<x-button variant="error" type="button" class="btn-sm">Reject</x-button>')
            ->assertSee('<button type="button" class="btn btn-error btn-sm">Reject</button>', false);
    }

    public function test_button_has_a_success_variant(): void
    {
        // C8: o "Approve" da aprovação de estudantes continua verde.
        $this->blade('<x-button variant="success">Approve</x-button>')
            ->assertSee('<button type="submit" class="btn btn-success">Approve</button>', false);
    }

    public function test_button_with_href_is_a_link(): void
    {
        $this->blade('<x-button variant="ghost" href="/all-books">Back</x-button>')
            ->assertSee('<a href="/all-books" class="btn btn-ghost">Back</a>', false)
            ->assertDontSee('<button', false);
    }

    public function test_alert_renders_each_type(): void
    {
        foreach (['success', 'error', 'warning', 'info'] as $type) {
            $this->blade('<x-alert :type="$type">Message</x-alert>', ['type' => $type])
                ->assertSee('role="alert"', false)
                ->assertSee('class="alert alert-'.$type.'"', false)
                ->assertSee('<svg', false)
                ->assertSee('<div>Message</div>', false);
        }
    }

    public function test_alert_escapes_the_message(): void
    {
        $this->blade('<x-alert type="error">{{ $message }}</x-alert>', ['message' => '<b>x</b>'])
            ->assertSee('&lt;b&gt;x&lt;/b&gt;', false)
            ->assertDontSee('<b>x</b>', false);
    }

    public function test_session_alert_shows_the_global_message(): void
    {
        session()->flash('global', 'Your request has been raised, you will be soon approved!');

        $this->blade('<x-session-alert />')
            ->assertSee('class="alert alert-success"', false)
            ->assertSee('Your request has been raised, you will be soon approved!');
    }

    public function test_session_alert_accepts_another_key_and_type(): void
    {
        session()->flash('error', 'Wrong username or password');

        $this->blade('<x-session-alert key="error" type="error" />')
            ->assertSee('class="alert alert-error"', false)
            ->assertSee('Wrong username or password');
    }

    public function test_session_alert_renders_nothing_without_a_message(): void
    {
        $this->assertSame('', trim((string) $this->blade('<x-session-alert />')));
    }

    public function test_table_renders_headers_and_rows(): void
    {
        $this->blade(
            '<x-table :headers="[\'Title\', \'Author\']"><tr><td>Iracema</td><td>José de Alencar</td></tr></x-table>'
        )
            ->assertSee('class="table"', false)
            ->assertSeeInOrder(['<thead>', '<th>Title</th>', '<th>Author</th>', '</thead>'], false)
            ->assertSeeInOrder(['<tbody>', '<td>Iracema</td>', '<td>José de Alencar</td>', '</tbody>'], false);
    }

    public function test_table_shows_the_empty_message_without_rows(): void
    {
        $this->blade('<x-table :headers="[\'Title\', \'Author\']" empty="No such books found in library"></x-table>')
            ->assertSee('<td colspan="2" class="text-center">No such books found in library</td>', false);
    }

    public function test_pagination_renders_pages_with_the_current_one_active(): void
    {
        $paginator = new LengthAwarePaginator(range(1, 10), 50, 10, 2, ['path' => '/all-books']);

        $this->blade('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator])
            ->assertSee('class="join"', false)
            ->assertSee('<a href="/all-books?page=1" rel="prev" class="join-item btn" aria-label="Previous">', false)
            ->assertSee('<span class="join-item btn btn-active" aria-current="page">2</span>', false)
            ->assertSee('<a href="/all-books?page=3" class="join-item btn">3</a>', false)
            ->assertSee('<a href="/all-books?page=5" class="join-item btn">5</a>', false)
            ->assertSee('<a href="/all-books?page=3" rel="next" class="join-item btn" aria-label="Next">', false);
    }

    public function test_pagination_disables_previous_on_the_first_page_and_marks_gaps(): void
    {
        $paginator = new LengthAwarePaginator([], 300, 10, 1, ['path' => '/all-books']);

        $this->blade('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator])
            ->assertSee('<span class="join-item btn btn-disabled" aria-disabled="true" aria-label="Previous">', false)
            ->assertSee('<span class="join-item btn btn-disabled" aria-disabled="true">...</span>', false)
            ->assertSee('<a href="/all-books?page=30" class="join-item btn">30</a>', false);
    }

    public function test_pagination_keeps_the_query_string(): void
    {
        $paginator = (new LengthAwarePaginator([], 30, 10, 1, ['path' => '/all-books']))
            ->appends(['category_id' => 2]);

        $this->blade('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator])
            ->assertSee('/all-books?category_id=2&amp;page=2', false);
    }

    public function test_simple_pagination_has_only_previous_and_next(): void
    {
        $paginator = new Paginator(range(1, 11), 10, 1, ['path' => '/all-books']);

        $this->blade('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator])
            ->assertSee('<a href="/all-books?page=2" rel="next" class="join-item btn" aria-label="Next">', false)
            ->assertDontSee('aria-current', false);
    }

    public function test_pagination_renders_nothing_with_a_single_page(): void
    {
        $paginator = new LengthAwarePaginator(range(1, 5), 5, 10, 1);

        $this->assertSame('', trim((string) $this->blade('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator])));
    }
}
