<?php

namespace Tests\Feature;

use App\Filament\Citizen\Pages\MyAdoptions;
use App\Models\AdoptionAgreement;
use App\Models\Program;
use App\Models\Tree;
use App\Models\TreeIssue;
use App\Models\User;
use Database\Seeders\DemoWorkspaceSeeder;
use Database\Seeders\SprintReviewSeeder;
use Filament\Facades\Filament;
use Filament\Tables\Enums\FiltersLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SprintReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        $this->seed(DemoWorkspaceSeeder::class);
    }

    public function test_review_is_additive_repeatable_and_keeps_role_specific_examples(): void
    {
        $original = Tree::query()->sole()->getAttributes();
        $this->seed(SprintReviewSeeder::class);
        $this->seed(SprintReviewSeeder::class);

        $this->assertDatabaseHas('trees', $original);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('trees', 10);
        $this->assertDatabaseHas('programs', ['name' => 'Kebun Sekolah (Simulasi)', 'status' => 'draft']);
        $this->assertTrue(Program::query()->where('name', 'Taman Baca (Simulasi)')->sole()->canBeCompleted());
        $this->assertDatabaseCount('adoption_requests', 4);
        $this->assertDatabaseHas('adoption_agreements', ['status' => 'active']);
        $this->assertDatabaseHas('adoption_agreements', ['status' => 'awaiting_acceptance']);
        $this->assertDatabaseHas('field_assignments', ['status' => 'assigned']);
        $this->assertDatabaseHas('field_assignments', ['status' => 'confirmed']);
        $this->assertDatabaseHas('care_records', ['status' => 'submitted']);
        $this->assertDatabaseCount('growth_observations', 3);
        $this->assertDatabaseCount('tree_issues', 3);
        foreach (TreeIssue::all() as $issue) {
            Storage::disk('private')->assertExists($issue->evidence_path);
        }
        $this->assertCount(3, Storage::disk('private')->allFiles());
    }

    public function test_citizen_can_find_an_agreement_by_its_display_number_and_tree_code(): void
    {
        $this->seed(SprintReviewSeeder::class);
        Filament::setCurrentPanel('warga');
        $this->actingAs(User::query()->where('email', 'warga@hijauku.test')->sole());
        $agreement = AdoptionAgreement::query()->where('status', 'active')->sole();

        Livewire::test(MyAdoptions::class)
            ->call('switchTab', 'agreements')
            ->searchTable(sprintf('AGR-%s-%03d', $agreement->starts_on->format('Y'), $agreement->id))
            ->assertCountTableRecords(1)
            ->assertCanSeeTableRecords([$agreement])
            ->searchTable('CEM-01')
            ->assertCountTableRecords(1)
            ->assertCanSeeTableRecords([$agreement])
            ->searchTable('AGR-2000-001')
            ->assertCountTableRecords(0)
            ->callTableAction('reset')
            ->assertCountTableRecords(2);
    }

    public function test_lists_offer_immediate_filters_search_and_reset_across_roles(): void
    {
        $this->seed(SprintReviewSeeder::class);
        foreach ([
            ['app', 'pengelola', 'Manager', ['Programs', 'Sites', 'Plots', 'Trees', 'PlantingBatches', 'TreeSpecies', 'Activities', 'Registrations', 'FieldAssignments', 'AdoptionRequests', 'AdoptionAgreements', 'TreeIssues', 'CarePlans', 'CareRecords', 'GrowthObservations']],
            ['petugas', 'petugas', 'FieldStaff', ['Trees', 'PlantingBatches', 'FieldAssignments', 'TreeIssues', 'CareRecords', 'GrowthObservations']],
            ['warga', 'warga', 'Citizen', ['Trees', 'Activities', 'Registrations', 'TreeIssues', 'MyAdoptions']],
        ] as [$panel, $name, $role, $resources]) {
            Filament::setCurrentPanel($panel);
            $this->actingAs(User::query()->where('email', $name.'@hijauku.test')->sole());
            foreach ($resources as $resource) {
                $page = $resource === 'MyAdoptions' ? MyAdoptions::class
                    : "App\\Filament\\{$role}\\Resources\\{$resource}\\Pages\\List{$resource}";
                $component = Livewire::test($page)->assertSuccessful();
                $table = $component->instance()->getTable();
                $this->assertSame([20, 50], $table->getPaginationPageOptions(), $page);
                $this->assertSame(FiltersLayout::AboveContent, $table->getFiltersLayout(), $page);
                $this->assertFalse($table->hasDeferredFilters(), $page);
                $this->assertNotEmpty($table->getFilters(), $page);
                $this->assertTrue($table->isStackedOnMobile(), $page);
                $this->assertStringStartsWith('Cari ', $table->getSearchPlaceholder(), $page);
                $component->assertSee('Atur Ulang')
                    ->searchTable('no-match-cempaka-1234')
                    ->assertCountTableRecords(0)
                    ->callTableAction('reset');
                $this->assertNotEmpty($component->instance()->getTableRecords(), $page);
            }
        }
    }
}
