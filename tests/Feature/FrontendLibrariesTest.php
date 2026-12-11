<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FrontendLibrariesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            'layout do painel' => ['/', true],
            // As telas de visitante já usam o layout novo; a de aprovação de estudantes segue no antigo do painel.
            'aprovação de estudantes' => ['/students-for-approval', true],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_loads_the_current_front_libraries(string $uri, bool $signedIn): void
    {
        if ($signedIn) {
            $this->actingAsLibrarian();
        }

        $this->get($uri)
            ->assertOk()
            ->assertSee('static/scripts/jquery-3.8.0.min.js', false)
            ->assertSee('static/scripts/underscore-1.13.8.min.js', false)
            ->assertDontSee('jquery-1.9.1', false)
            ->assertDontSee('jquery-ui', false)
            ->assertDontSee('underscore-min.js', false);
    }

    /**
     * O layout novo (fase B) carrega o build do Vite. Os layouts antigos
     * não podem carregá-lo: DaisyUI e Bootstrap usam as mesmas classes.
     */
    #[DataProvider('pages')]
    public function test_page_does_not_load_the_vite_assets(string $uri, bool $signedIn): void
    {
        if ($signedIn) {
            $this->actingAsLibrarian();
        }

        $this->get($uri)
            ->assertOk()
            ->assertDontSee('build/assets', false)
            ->assertDontSee('@vite/client', false)
            ->assertDontSee('resources/js/app.js', false);
    }

    public function test_library_files_exist(): void
    {
        $this->assertFileExists(public_path('static/scripts/jquery-3.8.0.min.js'));
        $this->assertFileExists(public_path('static/scripts/underscore-1.13.8.min.js'));
    }
}
