<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UniqueUsernameMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_rejects_repeated_username(): void
    {
        User::factory()->create(['username' => 'bibliotecario']);

        $this->expectException(QueryException::class);

        DB::table('users')->insert([
            'name' => 'Outro',
            'username' => 'bibliotecario',
            'password' => bcrypt('secret'),
        ]);
    }

    public function test_database_accepts_different_usernames(): void
    {
        User::factory()->create(['username' => 'bibliotecario']);
        User::factory()->create(['username' => 'bibliotecaria']);

        $this->assertSame(2, DB::table('users')->count());
    }
}
