<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A1: o primeiro administrador vem do seeder ou do comando app:make-admin.
 */
class MakeAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_promotes_an_existing_librarian(): void
    {
        $user = User::factory()->create(['username' => 'bibliotecaria']);

        $this->artisan('app:make-admin', ['username' => 'bibliotecaria'])
            ->expectsOutput('bibliotecaria is now an administrator.')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->is_admin);
    }

    public function test_revoke_option_removes_the_role(): void
    {
        $user = User::factory()->admin()->create(['username' => 'bibliotecaria']);

        $this->artisan('app:make-admin', ['username' => 'bibliotecaria', '--revoke' => true])
            ->expectsOutput('bibliotecaria is no longer an administrator.')
            ->assertSuccessful();

        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_fails_for_unknown_username(): void
    {
        $this->artisan('app:make-admin', ['username' => 'ninguem'])
            ->expectsOutput('User ninguem not found.')
            ->assertFailed();
    }

    public function test_seeded_librarian_is_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::where('username', 'bibliotecario')->firstOrFail()->is_admin);
    }
}
