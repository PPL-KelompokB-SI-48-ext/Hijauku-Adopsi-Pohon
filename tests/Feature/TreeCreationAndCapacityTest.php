<?php

namespace Tests\Feature;

use App\Actions\Trees\CreateTree;
use App\Enums\TreeCondition;
use App\Enums\UserRole;
use App\Models\PlantingBatch;
use App\Models\Plot;
use App\Models\Tree;
use App\Models\TreeSpecies;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TreeCreationAndCapacityTest extends TestCase
{
    use RefreshDatabase;

    private function fieldStaff(): User
    {
        return User::factory()->create([
            'role' => UserRole::FieldStaff,
            'is_active' => true,
        ]);
    }

    private function manager(): User
    {
        return User::factory()->create([
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);
    }

    private function citizen(): User
    {
        return User::factory()->create([
            'role' => UserRole::Citizen,
            'is_active' => true,
        ]);
    }

    public function test_field_staff_can_create_tree_with_valid_attributes(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::create([
            'name' => 'Trembesi Alami',
            'is_active' => true,
        ]);
        $plot = Plot::factory()->create([
            'capacity' => 5,
        ]);
        $batch = PlantingBatch::factory()->create([
            'plot_id' => $plot->getKey(),
        ]);

        $action = app(CreateTree::class);
        $tree = $action->handle($staff, [
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'batch_id' => $batch->getKey(),
            'code' => 'TRM-001',
            'planted_on' => now()->toDateString(),
            'initial_condition' => TreeCondition::SangatBaik->value,
        ]);

        $this->assertDatabaseHas('trees', [
            'id' => $tree->getKey(),
            'code' => 'TRM-001',
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'batch_id' => $batch->getKey(),
            'initial_condition' => 'sangat_baik',
        ]);
    }

    public function test_create_tree_fails_when_plot_capacity_is_reached(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::create([
            'name' => 'Akasia',
            'is_active' => true,
        ]);
        $plot = Plot::factory()->create([
            'capacity' => 2,
        ]);

        // Isi petak sampai penuh (2 pohon)
        Tree::factory()->count(2)->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
        ]);

        $action = app(CreateTree::class);

        $this->expectException(ValidationException::class);
        try {
            $action->handle($staff, [
                'species_id' => $species->getKey(),
                'plot_id' => $plot->getKey(),
                'code' => 'AKA-OVERFLOW',
                'planted_on' => now()->toDateString(),
                'initial_condition' => TreeCondition::Baik->value,
            ]);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('plot_id', $e->errors());
            $this->assertDatabaseMissing('trees', [
                'code' => 'AKA-OVERFLOW',
            ]);
            throw $e;
        }
    }

    public function test_create_tree_fails_when_plot_is_not_open(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::factory()->create(['is_active' => true]);
        $plot = Plot::factory()->create(['status' => 'closed']);

        $this->expectException(ValidationException::class);

        try {
            app(CreateTree::class)->handle($staff, [
                'species_id' => $species->getKey(),
                'plot_id' => $plot->getKey(),
                'code' => 'CLOSED-PLOT-TREE',
                'planted_on' => now()->toDateString(),
                'initial_condition' => TreeCondition::Baik->value,
            ]);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('plot_id', $exception->errors());
            $this->assertDatabaseMissing('trees', ['code' => 'CLOSED-PLOT-TREE']);

            throw $exception;
        }
    }

    public function test_create_tree_fails_when_code_is_not_globally_unique(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::create([
            'name' => 'Beringin',
            'is_active' => true,
        ]);
        $plot1 = Plot::factory()->create(['capacity' => 10]);
        $plot2 = Plot::factory()->create(['capacity' => 10]);

        Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot1->getKey(),
            'code' => 'DUPLICATE-CODE',
        ]);

        $action = app(CreateTree::class);

        $this->expectException(ValidationException::class);
        try {
            $action->handle($staff, [
                'species_id' => $species->getKey(),
                'plot_id' => $plot2->getKey(),
                'code' => 'DUPLICATE-CODE',
                'planted_on' => now()->toDateString(),
                'initial_condition' => TreeCondition::Baik->value,
            ]);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
            throw $e;
        }
    }

    public function test_database_rejects_duplicate_tree_code_across_different_plots(): void
    {
        $species = TreeSpecies::factory()->create(['is_active' => true]);
        $firstPlot = Plot::factory()->create();
        $secondPlot = Plot::factory()->create();

        Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $firstPlot->getKey(),
            'code' => 'GLOBAL-UNIQUE-CODE',
        ]);

        $this->expectException(QueryException::class);

        Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $secondPlot->getKey(),
            'code' => 'GLOBAL-UNIQUE-CODE',
        ]);
    }

    public function test_create_tree_fails_when_planted_on_is_in_the_future(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::create([
            'name' => 'Mahoni',
            'is_active' => true,
        ]);
        $plot = Plot::factory()->create(['capacity' => 10]);

        $action = app(CreateTree::class);

        $this->expectException(ValidationException::class);
        try {
            $action->handle($staff, [
                'species_id' => $species->getKey(),
                'plot_id' => $plot->getKey(),
                'code' => 'MHN-FUTURE',
                'planted_on' => now()->addDays(2)->toDateString(),
                'initial_condition' => TreeCondition::Baik->value,
            ]);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('planted_on', $e->errors());
            throw $e;
        }
    }

    public function test_create_tree_fails_when_planted_on_is_missing(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::create([
            'name' => 'Kenari',
            'is_active' => true,
        ]);
        $plot = Plot::factory()->create(['capacity' => 10]);

        $action = app(CreateTree::class);

        $this->expectException(ValidationException::class);
        try {
            $action->handle($staff, [
                'species_id' => $species->getKey(),
                'plot_id' => $plot->getKey(),
                'code' => 'KNR-NO-DATE',
                'planted_on' => null,
                'initial_condition' => TreeCondition::Baik->value,
            ]);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('planted_on', $e->errors());
            throw $e;
        }
    }

    public function test_create_tree_fails_when_initial_condition_is_missing(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::factory()->create(['is_active' => true]);
        $plot = Plot::factory()->create();

        $this->expectException(ValidationException::class);

        try {
            app(CreateTree::class)->handle($staff, [
                'species_id' => $species->getKey(),
                'plot_id' => $plot->getKey(),
                'code' => 'TREE-NO-CONDITION',
                'planted_on' => now()->toDateString(),
                'initial_condition' => null,
            ]);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('initial_condition', $exception->errors());
            $this->assertSame(
                'Kondisi awal pohon wajib diisi.',
                $exception->errors()['initial_condition'][0],
            );
            $this->assertDatabaseMissing('trees', ['code' => 'TREE-NO-CONDITION']);

            throw $exception;
        }
    }

    public function test_create_tree_fails_when_initial_condition_is_invalid(): void
    {
        $staff = $this->fieldStaff();
        $species = TreeSpecies::create([
            'name' => 'Sengon',
            'is_active' => true,
        ]);
        $plot = Plot::factory()->create(['capacity' => 10]);

        $action = app(CreateTree::class);

        $this->expectException(ValidationException::class);
        try {
            $action->handle($staff, [
                'species_id' => $species->getKey(),
                'plot_id' => $plot->getKey(),
                'code' => 'SNG-INVALID-COND',
                'planted_on' => now()->toDateString(),
                'initial_condition' => 'kondisi_ngawur',
            ]);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('initial_condition', $e->errors());
            throw $e;
        }
    }

    public function test_non_field_staff_cannot_create_tree(): void
    {
        $citizen = $this->citizen();
        $species = TreeSpecies::create([
            'name' => 'Pohon Terlarang',
            'is_active' => true,
        ]);
        $plot = Plot::factory()->create(['capacity' => 10]);

        $action = app(CreateTree::class);

        $this->expectException(AuthorizationException::class);
        $action->handle($citizen, [
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => 'UNAUTH-TREE',
            'planted_on' => now()->toDateString(),
            'initial_condition' => TreeCondition::Baik->value,
        ]);
    }

    public function test_manager_cannot_create_tree(): void
    {
        $manager = $this->manager();
        $species = TreeSpecies::factory()->create(['is_active' => true]);
        $plot = Plot::factory()->create();

        $this->expectException(AuthorizationException::class);

        app(CreateTree::class)->handle($manager, [
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => 'MANAGER-TREE',
            'planted_on' => now()->toDateString(),
            'initial_condition' => TreeCondition::Baik->value,
        ]);
    }
}
