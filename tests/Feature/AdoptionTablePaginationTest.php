<?php

namespace Tests\Feature;

use App\Models\AdoptionAgreement;
use App\Models\AdoptionRequest;
use App\Models\Tree;
use App\Models\User;
use Database\Seeders\DemoWorkspaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdoptionTablePaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_adoption_tables_use_shared_pagination_options_and_reject_stale_values(): void
    {
        $this->seed(DemoWorkspaceSeeder::class);

        $manager = User::query()->where('email', 'pengelola@hijauku.test')->sole();
        $citizen = User::query()->where('email', 'warga@hijauku.test')->sole();
        $sourceTree = Tree::query()->where('code', 'POHON-DEMO-001')->sole();
        $requests = [];
        $agreements = [];
    }
}
