<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class PanelLayoutTest extends TestCase
{
    private string $hotFile;

    protected function setUp(): void
    {
        parent::setUp();

        // Mesmo hot file falso do NewLayoutTest: o @vite não depende do build.
        $this->hotFile = tempnam(sys_get_temp_dir(), 'vite-hot');
        file_put_contents($this->hotFile, 'http://vite.test');
        Vite::useHotFile($this->hotFile);

        $this->actingAs(User::factory()->make());
    }

    protected function tearDown(): void
    {
        @unlink($this->hotFile);

        parent::tearDown();
    }

    public function test_menu_has_the_items_of_the_old_sidebar_in_the_same_order(): void
    {
        $this->blade('<x-panel-menu />')
            ->assertSee('class="menu w-full"', false)
            ->assertSeeInOrder([
                'href="'.route('home').'"', 'Home',
                'href="'.route('students-for-approval').'"', 'Students for approval',
                'href="'.route('registered-students').'"', 'All Students Registered',
                'href="'.route('all-books').'"', 'All Books in Library',
                'href="'.route('add-books').'"', 'Add Books',
                'href="'.route('issue-return').'"', 'Issue / Return Books',
                'href="'.route('currently-issued').'"', 'View all books currently issued',
                'Logout',
            ], false);
    }

    public function test_each_menu_item_has_a_lucide_icon(): void
    {
        $html = (string) $this->blade('<x-panel-menu />');

        $this->assertSame(8, substr_count($html, '<svg'));
    }

    public function test_logout_is_a_post_form_with_csrf(): void
    {
        $this->blade('<x-panel-menu />')
            ->assertSee('<button type="submit" form="panel-sign-out">', false)
            ->assertSee('<form id="panel-sign-out" action="'.route('account-sign-out').'" method="POST" hidden>', false)
            ->assertSee('name="_token"', false);
    }

    public function test_menu_marks_the_current_page(): void
    {
        $route = Route::getRoutes()->getByName('all-books');
        request()->setRouteResolver(fn () => $route);

        $html = (string) $this->blade('<x-panel-menu />');

        $this->assertSame(1, substr_count($html, 'class="menu-active"'));
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        $this->blade('<x-panel-menu />')
            ->assertSeeInOrder(['href="'.route('all-books').'"', 'class="menu-active"', 'aria-current="page"', 'All Books in Library'], false);
    }

    public function test_menu_item_is_marked_by_its_extra_route_patterns(): void
    {
        $route = Route::getRoutes()->getByName('books.store');
        request()->setRouteResolver(fn () => $route);

        $this->blade('<x-panel-menu />')
            ->assertSeeInOrder(['href="'.route('all-books').'"', 'class="menu-active"', 'All Books in Library'], false);
    }

    public function test_menu_without_a_signed_in_user_has_no_admin_item(): void
    {
        $this->app['auth']->forgetGuards();

        $this->blade('<x-panel-menu />')
            ->assertSee('All Books in Library')
            ->assertDontSee('Create librarian account');
    }

    public function test_create_account_item_is_hidden_from_a_regular_librarian(): void
    {
        $this->blade('<x-panel-menu />')
            ->assertDontSee('Create librarian account')
            ->assertDontSee('href="'.route('account-create').'"', false);
    }

    public function test_create_account_item_is_shown_to_the_admin(): void
    {
        $this->actingAs(User::factory()->admin()->make());

        $this->blade('<x-panel-menu />')
            ->assertSeeInOrder([
                'View all books currently issued',
                'href="'.route('account-create').'"', 'Create librarian account',
                'Logout',
            ], false);
    }

    public function test_panel_layout_composes_the_app_layout_with_menu_and_drawer(): void
    {
        $this->withViewErrors([]);

        $this->blade('<x-layouts.panel title="All Books">conteúdo da tela</x-layouts.panel>')
            ->assertSee('http://vite.test/resources/css/app.css', false)
            ->assertSee('<title>All Books</title>', false)
            ->assertSee('class="drawer lg:drawer-open"', false)
            ->assertSee('<input id="panel-drawer" type="checkbox" class="drawer-toggle">', false)
            ->assertSee('<label for="panel-drawer" class="btn btn-ghost btn-square lg:hidden" aria-label="Open menu">', false)
            ->assertSee('<label for="panel-drawer" class="drawer-overlay" aria-label="Close menu"></label>', false)
            ->assertSee('class="menu w-full"', false)
            ->assertSee('Fork on Github')
            ->assertSee('conteúdo da tela')
            ->assertDontSee('jquery', false);
    }

    public function test_panel_layout_shows_the_session_message(): void
    {
        session()->flash('global', 'Saved.');

        $this->blade('<x-layouts.panel>conteúdo</x-layouts.panel>')
            ->assertSeeInOrder(['class="alert alert-success"', 'Saved.', 'conteúdo'], false);
    }

    public function test_panel_layout_uses_the_app_name_without_title(): void
    {
        $this->blade('<x-layouts.panel>conteúdo</x-layouts.panel>')
            ->assertSee('<title>'.config('app.name').'</title>', false);
    }

    public function test_panel_and_guest_layouts_render_the_same_footer(): void
    {
        $footer = [
            '&copy; '.date('Y').' - Automated Library Management System. All rights reserved.',
            '<a href="https://github.com/prabhakar267/library-management-system" target="_blank" rel="noopener" class="link">Fork on Github</a>',
            '</footer>',
        ];

        $this->blade('<x-layouts.panel>conteúdo</x-layouts.panel>')
            ->assertSeeInOrder(['conteúdo', '<footer class="p-4 text-sm text-base-content/70">', ...$footer], false);
        $this->blade('<x-layouts.guest>conteúdo</x-layouts.guest>')
            ->assertSeeInOrder(['conteúdo', '<footer class="p-4 text-sm text-base-content/70 mx-auto w-full max-w-4xl">', ...$footer], false);
    }
}
