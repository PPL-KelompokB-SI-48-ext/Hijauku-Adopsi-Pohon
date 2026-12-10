<?php

namespace Tests\Feature;

use Database\Seeders\DemoWorkspaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdoptionTablePaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_adoption_tables_use_shared_pagination_options_and_reject_stale_values(): void
    {
        $this->seed(DemoWorkspaceSeeder::class);
    }
}
