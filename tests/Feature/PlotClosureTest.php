<?php

namespace Tests\Feature;

use App\Actions\PlantingBatches\CreatePlantingBatch;
use App\Actions\PlantingBatches\UpdatePlantingBatch;
use App\Actions\Plots\ClosePlot;
use App\Actions\Trees\CreateTree;
use App\Enums\UserRole;
use App\Filament\Manager\Resources\Plots\Pages\ListPlots;
use App\Models\PlantingBatch;
use App\Models\Plot;
use App\Models\Tree;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PlotClosureTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_closes_an_occupied_plot_with_audit_and_keeps_existing_records(): void
    {
        $manager = $this->user(UserRole::Manager);
        $plot = Plot::factory()->create(['capacity' => 1]);
        $batch = PlantingBatch::factory()->create(['plot_id' => $plot->id]);
        $tree = Tree::factory()->create(['plot_id' => $plot->id, 'batch_id' => $batch->id]);

        $this->actingAs($manager);
        Filament::setCurrentPanel('app');

        $this->assertFalse(Gate::forUser($manager)->allows('delete', $plot));
        Livewire::test(ListPlots::class)
            ->assertTableActionVisible('close', $plot)
            ->callTableAction('close', $plot, ['reason' => '  Petak penuh.  '])
            ->assertHasNoTableActionErrors()
            ->assertSee('Ditutup')
            ->assertTableActionHidden('close', $plot->refresh());

        $this->assertSame('closed', $plot->status);
        $this->assertDatabaseHas('trees', ['id' => $tree->id, 'plot_id' => $plot->id, 'batch_id' => $batch->id]);
        $this->assertDatabaseHas('planting_batches', ['id' => $batch->id, 'plot_id' => $plot->id]);

        $log = $plot->activityLogs()->sole();
        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame('plot.closed', $log->action);
        $this->assertSame('open', $log->from_status);
        $this->assertSame('closed', $log->to_status);
        $this->assertSame(['reason' => 'Petak penuh.'], $log->metadata);
        $this->assertNotNull($log->created_at);
    }

    public function test_close_requires_a_reason_and_rejects_a_stale_repeat(): void
    {
        $manager = $this->user(UserRole::Manager);
        $plot = Plot::factory()->create();
        $action = app(ClosePlot::class);

        $this->assertValidationFailsFor('reason', fn () => $action->handle($manager, $plot, '   '));
        $this->assertValidationFailsFor('reason', fn () => $action->handle($manager, $plot, str_repeat('a', 1001)));
        $this->assertSame('open', $plot->refresh()->status);
        $this->assertSame(0, $plot->activityLogs()->count());

        $action->handle($manager, $plot, 'Area perawatan ditutup.');
        $this->assertSame('open', $plot->status);
        $this->assertValidationFailsFor('reason', fn () => $action->handle($manager, $plot, 'Penutupan kedua.'));
        $this->assertSame(1, $plot->activityLogs()->count());
    }

    public function test_only_active_managers_can_close_plots(): void
    {
        $plot = Plot::factory()->create();

        foreach ([
            $this->user(UserRole::FieldStaff),
            $this->user(UserRole::Citizen),
            $this->user(UserRole::Manager, active: false),
        ] as $user) {
            $this->assertFalse(Gate::forUser($user)->allows('close', $plot));
        }
    }

    public function test_closed_plots_reject_new_planting_and_keep_existing_batches_editable(): void
    {
        $manager = $this->user(UserRole::Manager);
        $staff = $this->user(UserRole::FieldStaff);
        $plot = Plot::factory()->create(['capacity' => 10]);
        $oldBatch = PlantingBatch::factory()->create(['plot_id' => $plot->id]);
        $otherBatch = PlantingBatch::factory()->create();
        $species = Tree::factory()->create(['plot_id' => $plot->id])->species;

        app(ClosePlot::class)->handle($manager, $plot, 'Lokasi sedang dipulihkan.');

        $this->assertValidationFailsFor('plot_id', fn () => app(CreateTree::class)->handle($staff, [
            'species_id' => $species->id,
            'plot_id' => $plot->id,
            'code' => 'CLOSED-NEW-TREE',
            'planted_on' => today()->toDateString(),
            'initial_condition' => 'baik',
        ]));
        $this->assertValidationFailsFor('plot_id', fn () => app(CreatePlantingBatch::class)->handle($staff, [
            'plot_id' => $plot->id,
            'code' => 'CLOSED-NEW-BATCH',
            'planted_on' => today()->toDateString(),
        ]));
        $this->assertValidationFailsFor('plot_id', fn () => app(UpdatePlantingBatch::class)->handle($manager, $otherBatch, [
            'plot_id' => $plot->id,
            'reason' => 'Koreksi petak.',
        ]));

        $updated = app(UpdatePlantingBatch::class)->handle($manager, $oldBatch, [
            'plot_id' => $plot->id,
            'notes' => 'Koreksi catatan historis.',
            'reason' => 'Perbaikan catatan.',
        ]);

        $this->assertSame($plot->id, $updated->plot_id);
        $this->assertSame('Koreksi catatan historis.', $updated->notes);
        $this->assertDatabaseMissing('trees', ['code' => 'CLOSED-NEW-TREE']);
        $this->assertDatabaseMissing('planting_batches', ['code' => 'CLOSED-NEW-BATCH']);
    }

    private function assertValidationFailsFor(string $field, callable $attempt): void
    {
        try {
            $attempt();
            $this->fail("Validasi {$field} seharusnya gagal.");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }

    private function user(UserRole $role, bool $active = true): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => $active]);
    }
}
