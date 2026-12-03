<?php

namespace Tests\Feature;

use App\Filament\Manager\Resources\Plots\Pages\ListPlots;
use App\Filament\Manager\Resources\Programs\Pages\ListPrograms;
use App\Filament\Manager\Resources\Sites\Pages\ListSites;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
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
}
