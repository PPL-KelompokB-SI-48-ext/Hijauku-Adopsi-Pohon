<?php

namespace Tests\Feature;

use App\Enums\TreeCondition;
use App\Enums\UserRole;
use App\Filament\FieldStaff\Resources\Trees\Pages\CreateTree;
use App\Filament\FieldStaff\Resources\Trees\Pages\ListTrees;
use App\Models\PlantingBatch;
use App\Models\Plot;
use App\Models\Tree;
use App\Models\TreeSpecies;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TreeFieldStaffInterfaceTest extends TestCase
{
    use RefreshDatabase;

    private function fieldStaff(): User
    {
        return User::factory()->create([
            'role' => UserRole::FieldStaff,
            'is_active' => true,
        ]);
    }

    private function openFieldStaffPanelAs(User $staff): void
    {
        $this->actingAs($staff);
        Filament::setCurrentPanel('petugas');
    }

    public function test_field_staff_can_view_create_tree_page(): void
    {
        $staff = $this->fieldStaff();
        $this->openFieldStaffPanelAs($staff);

        Livewire::test(CreateTree::class)
            ->assertSuccessful()
            ->assertSee('Catat Pohon Baru');
    }

    public function test_tree_list_renders_trees_without_a_planting_date(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::factory()->create(['is_active' => true]);
        $plot = Plot::factory()->create();
        $tree = Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => 'TREE-WITHOUT-PLANTED-DATE',
            'planted_on' => null,
        ]);

        $this->openFieldStaffPanelAs($staff);

        Livewire::test(ListTrees::class)
            ->assertSuccessful()
            ->assertSee($tree->code)
            ->assertSee('-');
    }

    public function test_field_staff_can_create_tree_via_filament_form(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::factory()->create(['name' => 'Trembesi Indah', 'is_active' => true]);
        $plot = Plot::factory()->create(['code' => 'PLT-UI-01', 'capacity' => 10]);
        $batch = PlantingBatch::factory()->create(['plot_id' => $plot->getKey(), 'code' => 'BTC-UI-01']);

        $this->openFieldStaffPanelAs($staff);

        Livewire::test(CreateTree::class)
            ->fillForm([
                'species_id' => $species->getKey(),
                'plot_id' => $plot->getKey(),
                'batch_id' => $batch->getKey(),
                'code' => 'POHON-UI-001',
                'planted_on' => now()->toDateString(),
                'initial_condition' => TreeCondition::SangatBaik->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('trees', [
            'code' => 'POHON-UI-001',
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'batch_id' => $batch->getKey(),
            'initial_condition' => 'sangat_baik',
        ]);
    }

    public function test_form_validation_rejects_missing_or_future_planted_on(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::factory()->create(['is_active' => true]);
        $plot = Plot::factory()->create(['capacity' => 10]);

        $this->openFieldStaffPanelAs($staff);

        // 1. Kosong
        Livewire::test(CreateTree::class)
            ->fillForm([
                'species_id' => $species->getKey(),
                'plot_id' => $plot->getKey(),
                'code' => 'POHON-EMPTY-DATE',
                'planted_on' => null,
                'initial_condition' => TreeCondition::Baik->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['planted_on' => 'required']);

        // 2. Masa depan
        Livewire::test(CreateTree::class)
            ->fillForm([
                'species_id' => $species->getKey(),
                'plot_id' => $plot->getKey(),
                'code' => 'POHON-FUTURE-DATE',
                'planted_on' => now()->addDays(5)->toDateString(),
                'initial_condition' => TreeCondition::Baik->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['planted_on' => 'before_or_equal']);
    }

    public function test_form_validation_rejects_a_missing_initial_condition(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::factory()->create(['is_active' => true]);
        $plot = Plot::factory()->create(['capacity' => 10]);

        $this->openFieldStaffPanelAs($staff);

        Livewire::test(CreateTree::class)
            ->fillForm([
                'species_id' => $species->getKey(),
                'plot_id' => $plot->getKey(),
                'code' => 'TREE-EMPTY-CONDITION',
                'planted_on' => now()->toDateString(),
                'initial_condition' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['initial_condition' => 'required']);

        $this->assertDatabaseMissing('trees', ['code' => 'TREE-EMPTY-CONDITION']);
    }

    public function test_form_validation_rejects_when_plot_capacity_is_full(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::factory()->create(['is_active' => true]);
        $plot = Plot::factory()->create(['capacity' => 1]);

        // Isi 1 pohon sehingga petak penuh
        Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => 'FIRST-TREE',
        ]);

        $this->openFieldStaffPanelAs($staff);

        Livewire::test(CreateTree::class)
            ->fillForm([
                'species_id' => $species->getKey(),
                'plot_id' => $plot->getKey(),
                'code' => 'OVERFLOW-TREE',
                'planted_on' => now()->toDateString(),
                'initial_condition' => TreeCondition::Baik->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['plot_id']);

        $this->assertDatabaseMissing('trees', ['code' => 'OVERFLOW-TREE']);
    }
}
