<?php

namespace Tests\Feature;

use App\Filament\Manager\Resources\AdoptionAgreements\Pages\ListAdoptionAgreements;
use App\Filament\Manager\Resources\AdoptionRequests\Pages\ListAdoptionRequests;
use App\Models\AdoptionAgreement;
use App\Models\AdoptionRequest;
use App\Models\Tree;
use App\Models\User;
use Database\Seeders\DemoWorkspaceSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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

        foreach (range(1, 21) as $index) {
            $tree = Tree::query()->create([
                'species_id' => $sourceTree->species_id,
                'plot_id' => $sourceTree->plot_id,
                'batch_id' => null,
                'code' => 'HAP83-PAGINATION-'.$index,
                'initial_condition' => $sourceTree->initial_condition,
            ]);

            $createdAt = now()->startOfDay()->addSeconds($index);
            $request = AdoptionRequest::query()->create([
                'tree_id' => $tree->getKey(),
                'requester_id' => $citizen->getKey(),
                'reviewer_id' => $manager->getKey(),
                'reason' => 'Permohonan uji paginasi '.$index,
                'status' => 'approved',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $requests[] = $request;
            $agreements[] = AdoptionAgreement::query()->create([
                'request_id' => $request->getKey(),
                'tree_id' => $tree->getKey(),
                'adopter_id' => $citizen->getKey(),
                'terms' => 'Ketentuan uji paginasi.',
                'starts_on' => '2026-12-01',
                'ends_on' => '2026-12-31',
                'status' => 'active',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $this->actingAs($manager);
        Filament::setCurrentPanel('app');

        foreach ([
            [ListAdoptionRequests::class, $requests],
            [ListAdoptionAgreements::class, $agreements],
        ] as [$page, $records]) {
            $component = Livewire::test($page)
                ->assertSet('tableRecordsPerPage', 20)
                ->assertCanSeeTableRecords(array_slice($records, 1))
                ->assertCanNotSeeTableRecords([$records[0]]);

            $table = $component->instance()->getTable();
            $this->assertSame([20, 50], $table->getPaginationPageOptions());
            $this->assertSame(20, $table->getDefaultPaginationPageOption());

            $sessionKey = $component->instance()->getTablePerPageSessionKey();

            $component->set('tableRecordsPerPage', 50)
                ->assertSet('tableRecordsPerPage', 50)
                ->assertCanSeeTableRecords($records);

            Livewire::test($page)
                ->assertSet('tableRecordsPerPage', 50)
                ->assertCanSeeTableRecords($records);

            session()->put($sessionKey, 10);

            Livewire::test($page)
                ->assertSet('tableRecordsPerPage', 20)
                ->assertCanSeeTableRecords(array_slice($records, 1))
                ->assertCanNotSeeTableRecords([$records[0]]);
        }
    }
}
