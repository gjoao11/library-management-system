<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DropCmsUserApisMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cms_user_apis_table_no_longer_exists(): void
    {
        $this->assertFalse(Schema::hasTable('cms_user_apis'));
    }
}
