<?php

namespace Tests\Feature;

use App\Filament\FieldStaff\Resources\CareRecords\Pages\ListCareRecords as FieldStaffListCareRecords;
use App\Filament\FieldStaff\Resources\GrowthObservations\Pages\ListGrowthObservations as FieldStaffListGrowthObservations;
use App\Filament\Manager\Resources\CarePlans\Pages\ListCarePlans;
use App\Filament\Manager\Resources\CareRecords\Pages\ListCareRecords as ManagerListCareRecords;
use App\Filament\Manager\Resources\GrowthObservations\Pages\ListGrowthObservations as ManagerListGrowthObservations;
use App\Filament\Manager\Resources\Plots\Pages\ListPlots;
use App\Filament\Manager\Resources\Programs\Pages\ListPrograms;
use App\Filament\Manager\Resources\Sites\Pages\ListSites;
use App\Models\CarePlan;
use App\Models\CareRecord;
use App\Models\GrowthObservation;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
use App\Models\Tree;
use App\Models\User;
use Database\Seeders\DemoWorkspaceSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SharedTableControlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_reset_search_and_filters_in_all_three_modules(): void
    {
        $this->seed(DemoWorkspaceSeeder::class);
        $this->actingAs(User::query()->where('email', 'pengelola@hijauku.test')->sole());
        Filament::setCurrentPanel('app');

        $program = Program::query()->sole();
        $site = Site::query()->sole();
        $plot = Plot::query()->sole();

        foreach ([
            [ListPrograms::class, 'status', 'active', $program],
            [ListSites::class, 'program_id', $program->getKey(), $site],
            [ListPlots::class, 'site_id', $site->getKey(), $plot],
        ] as [$page, $filter, $value, $record]) {
            $component = Livewire::test($page)
                ->assertCanSeeTableRecords([$record])
                ->filterTable($filter, $value)
                ->searchTable('no-match-hap83')
                ->assertCanNotSeeTableRecords([$record])
                ->callTableAction('reset')
                ->assertSet('tableSearch', '')
                ->assertSet("tableFilters.{$filter}.value", null)
                ->assertCanSeeTableRecords([$record]);

            $this->assertSame(20, $component->instance()->getTable()->getDefaultPaginationPageOption());
        }
    }

    public function test_manager_and_field_staff_can_reset_search_and_filters_in_m13_to_m15_tables(): void
    {
        $this->seed(DemoWorkspaceSeeder::class);

        $manager = User::query()->where('email', 'pengelola@hijauku.test')->sole();
        $fieldStaff = User::query()->where('email', 'petugas@hijauku.test')->sole();
        $plot = Plot::query()->sole();
        $tree = Tree::query()->first() ?? Tree::factory()->create(['plot_id' => $plot->id]);

        $plan = CarePlan::query()->create([
            'tree_id' => $tree->id,
            'planned_on' => '2026-11-20',
            'action' => 'Pemangkasan cabang kering untuk uji kontrol tabel.',
            'priority' => 'normal',
            'status' => 'published',
            'created_by' => $manager->id,
        ]);

        $record = CareRecord::query()->create([
            'tree_id' => $tree->id,
            'plan_id' => $plan->id,
            'performed_by' => $fieldStaff->id,
            'performed_on' => '2026-11-21',
            'action' => 'Penyiraman dan pembersihan gulma di sekitar pangkal.',
            'status' => 'submitted',
        ]);

        $observation = GrowthObservation::query()->create([
            'tree_id' => $tree->id,
            'observed_by' => $fieldStaff->id,
            'observed_on' => '2026-11-22',
            'height_cm' => 185.5,
            'diameter_cm' => 12.4,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'status' => 'submitted',
        ]);

        $this->actingAs($manager);
        Filament::setCurrentPanel('app');

        foreach ([
            [ListCarePlans::class, 'status', 'published', 'Pemangkasan cabang kering', $plan],
            [ManagerListCareRecords::class, 'status', 'submitted', $fieldStaff->name, $record],
            [ManagerListGrowthObservations::class, 'status', 'submitted', $fieldStaff->name, $observation],
        ] as [$page, $filter, $value, $matchingSearch, $model]) {
            $component = Livewire::test($page)
                ->assertCanSeeTableRecords([$model])
                ->filterTable($filter, $value)
                ->searchTable($matchingSearch)
                ->assertCanSeeTableRecords([$model])
                ->searchTable('no-match-hap83')
                ->assertCanNotSeeTableRecords([$model])
                ->callTableAction('reset')
                ->assertSet('tableSearch', '')
                ->assertSet("tableFilters.{$filter}.value", null)
                ->assertCanSeeTableRecords([$model]);

            $table = $component->instance()->getTable();
            $this->assertSame(20, $table->getDefaultPaginationPageOption());
            $this->assertSame([20, 50], $table->getPaginationPageOptions());
        }

        $this->actingAs($fieldStaff);
        Filament::setCurrentPanel('petugas');

        foreach ([
            [FieldStaffListCareRecords::class, 'status', 'submitted', 'Penyiraman dan pembersihan gulma', $record],
            [FieldStaffListGrowthObservations::class, 'status', 'submitted', $tree->code, $observation],
        ] as [$page, $filter, $value, $matchingSearch, $model]) {
            $component = Livewire::test($page)
                ->assertCanSeeTableRecords([$model])
                ->filterTable($filter, $value)
                ->searchTable($matchingSearch)
                ->assertCanSeeTableRecords([$model])
                ->searchTable('no-match-hap83')
                ->assertCanNotSeeTableRecords([$model])
                ->callTableAction('reset')
                ->assertSet('tableSearch', '')
                ->assertSet("tableFilters.{$filter}.value", null)
                ->assertCanSeeTableRecords([$model]);

            $table = $component->instance()->getTable();
            $this->assertSame(20, $table->getDefaultPaginationPageOption());
            $this->assertSame([20, 50], $table->getPaginationPageOptions());
        }
    }
}
