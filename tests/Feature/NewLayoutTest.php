<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class NewLayoutTest extends TestCase
{
    private string $hotFile;

    protected function setUp(): void
    {
        parent::setUp();

        // Um hot file falso faz o @vite apontar para um servidor de
        // desenvolvimento fictício. Assim o teste confere as entradas do
        // layout sem depender do build (public/build) nem do `npm run dev`.
        $this->hotFile = tempnam(sys_get_temp_dir(), 'vite-hot');
        file_put_contents($this->hotFile, 'http://vite.test');
        Vite::useHotFile($this->hotFile);
    }

    protected function tearDown(): void
    {
        @unlink($this->hotFile);

        parent::tearDown();
    }

    public function test_layout_loads_the_vite_entrypoints_and_renders_the_slot(): void
    {
        $this->blade('<x-layouts.app title="Título da página">conteúdo da tela</x-layouts.app>')
            ->assertSee('http://vite.test/resources/css/app.css', false)
            ->assertSee('http://vite.test/resources/js/app.js', false)
            ->assertSee('<title>Título da página</title>', false)
            ->assertSee('conteúdo da tela');
    }

    public function test_layout_does_not_load_the_old_front_libraries(): void
    {
        $this->blade('<x-layouts.app>conteúdo</x-layouts.app>')
            ->assertDontSee('jquery', false)
            ->assertDontSee('underscore', false)
            ->assertDontSee('static/', false);
    }
}
