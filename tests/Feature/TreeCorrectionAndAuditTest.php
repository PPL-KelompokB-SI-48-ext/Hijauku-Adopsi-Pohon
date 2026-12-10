<?php

namespace Tests\Feature;

use App\Actions\Trees\UpdateTree;
use App\Enums\TreeCondition;
use App\Enums\UserRole;
use App\Filament\Manager\Resources\Trees\Pages\EditTree;
use App\Filament\Manager\Resources\Trees\Pages\ListTrees;
use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\AdoptionRequest;
use App\Models\CarePlan;
use App\Models\FieldAssignment;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
use App\Models\Tree;
use App\Models\TreeSpecies;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class TreeCorrectionAndAuditTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        return User::factory()->create([
            'name' => 'Pengelola Audit',
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);
    }

    private function fieldStaff(): User
    {
        return User::factory()->create([
            'role' => UserRole::FieldStaff,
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

    public function test_manager_can_correct_tree_and_record_audit_log_with_actor_reason_and_diff(): void
    {
        $manager = $this->manager();
        $oldSpecies = TreeSpecies::factory()->create(['name' => 'Mahoni Lama', 'is_active' => true]);
        $newSpecies = TreeSpecies::factory()->create(['name' => 'Trembesi Baru', 'is_active' => true]);
        $plot = Plot::factory()->create(['capacity' => 10, 'status' => 'open']);

        $tree = Tree::factory()->create([
            'species_id' => $oldSpecies->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => 'KOR-001',
            'planted_on' => now()->subDays(5)->toDateString(),
            'initial_condition' => TreeCondition::Baik->value,
        ]);

        $newDate = now()->subDays(2)->toDateString();
        $updated = app(UpdateTree::class)->handle($manager, $tree, [
            'species_id' => $newSpecies->getKey(),
            'code' => 'KOR-001-REV',
            'planted_on' => $newDate,
            'initial_condition' => TreeCondition::SangatBaik->value,
            'reason' => 'Verifikasi ulang jenis dan kondisi pohon di lapangan.',
        ]);

        $this->assertSame('KOR-001-REV', $updated->fresh()->code);
        $this->assertSame($newSpecies->getKey(), $updated->fresh()->species_id);
        $this->assertSame(TreeCondition::SangatBaik->value, $updated->fresh()->initial_condition);

        $log = ActivityLog::query()
            ->where('subject_type', Tree::class)
            ->where('subject_id', $tree->getKey())
            ->where('action', 'tree.updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($manager->getKey(), $log->actor_id);
        $this->assertSame('Verifikasi ulang jenis dan kondisi pohon di lapangan.', $log->metadata['reason'] ?? null);
        $this->assertSame('KOR-001', $log->metadata['old']['code'] ?? null);
        $this->assertSame('KOR-001-REV', $log->metadata['new']['code'] ?? null);
        $this->assertSame($oldSpecies->getKey(), $log->metadata['old']['species_id'] ?? null);
        $this->assertSame($newSpecies->getKey(), $log->metadata['new']['species_id'] ?? null);
        $this->assertSame(TreeCondition::Baik->value, $log->metadata['old']['initial_condition'] ?? null);
        $this->assertSame(TreeCondition::SangatBaik->value, $log->metadata['new']['initial_condition'] ?? null);
    }

    public function test_tree_correction_fails_without_reason(): void
    {
        $manager = $this->manager();
        $tree = Tree::factory()->create(['code' => 'NO-RSN-01']);

        $this->expectException(ValidationException::class);
        try {
            app(UpdateTree::class)->handle($manager, $tree, [
                'initial_condition' => TreeCondition::Cukup->value,
                'reason' => ' ',
            ]);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reason', $e->errors());
            throw $e;
        }
    }

    public function test_tree_code_cannot_be_changed_after_tree_has_adoption_or_care_transactions(): void
    {
        $manager = $this->manager();
        $citizen = $this->citizen();

        $treeWithAdoption = Tree::factory()->create(['code' => 'TRX-ADP-01']);
        AdoptionRequest::create([
            'tree_id' => $treeWithAdoption->getKey(),
            'requester_id' => $citizen->getKey(),
            'reason' => 'Permohonan adopsi.',
            'status' => 'draft',
        ]);

        try {
            app(UpdateTree::class)->handle($manager, $treeWithAdoption, [
                'code' => 'TRX-ADP-CHANGED',
                'reason' => 'Mencoba ubah kode setelah ada permohonan adopsi.',
            ]);
            $this->fail('Kode pohon seharusnya tidak bisa diubah setelah ada transaksi adopsi.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
            $this->assertSame('TRX-ADP-01', $treeWithAdoption->fresh()->code);
        }

        $treeWithCare = Tree::factory()->create(['code' => 'TRX-CARE-01']);
        CarePlan::create([
            'tree_id' => $treeWithCare->getKey(),
            'action' => 'Penyiraman rutin',
            'planned_on' => now()->addDays(2)->toDateString(),
            'status' => 'planned',
            'priority' => 'medium',
        ]);

        try {
            app(UpdateTree::class)->handle($manager, $treeWithCare, [
                'code' => 'TRX-CARE-CHANGED',
                'reason' => 'Mencoba ubah kode setelah ada rencana perawatan.',
            ]);
            $this->fail('Kode pohon seharusnya tidak bisa diubah setelah ada rencana perawatan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
            $this->assertSame('TRX-CARE-01', $treeWithCare->fresh()->code);
        }

        // Field lain tetap dapat dikoreksi meskipun kode terkunci
        $updated = app(UpdateTree::class)->handle($manager, $treeWithCare, [
            'code' => 'TRX-CARE-01',
            'initial_condition' => TreeCondition::KurangBaik->value,
            'reason' => 'Pembaruan kondisi pohon tetap diizinkan.',
        ]);
        $this->assertSame(TreeCondition::KurangBaik->value, $updated->fresh()->initial_condition);
    }

    public function test_moving_tree_to_full_plot_is_rejected(): void
    {
        $manager = $this->manager();
        $plotA = Plot::factory()->create(['capacity' => 5, 'status' => 'open']);
        $fullPlotB = Plot::factory()->create(['capacity' => 1, 'status' => 'open']);

        Tree::factory()->create(['plot_id' => $fullPlotB->getKey(), 'code' => 'FULL-OCC-01']);
        $tree = Tree::factory()->create(['plot_id' => $plotA->getKey(), 'code' => 'MOVE-TREE-01']);

        $this->expectException(ValidationException::class);
        try {
            app(UpdateTree::class)->handle($manager, $tree, [
                'plot_id' => $fullPlotB->getKey(),
                'reason' => 'Coba pindahkan ke petak yang sudah penuh.',
            ]);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('plot_id', $e->errors());
            $this->assertSame($plotA->getKey(), $tree->fresh()->plot_id);
            throw $e;
        }
    }

    public function test_non_manager_cannot_update_tree_or_access_manager_tree_pages(): void
    {
        $fieldStaff = $this->fieldStaff();
        $citizen = $this->citizen();
        $tree = Tree::factory()->create(['code' => 'AUTH-TREE-01']);

        $this->assertFalse(Gate::forUser($fieldStaff)->allows('update', $tree));
        $this->assertFalse(Gate::forUser($citizen)->allows('update', $tree));

        try {
            app(UpdateTree::class)->handle($fieldStaff, $tree, [
                'initial_condition' => TreeCondition::Cukup->value,
                'reason' => 'Coba koreksi dari petugas.',
            ]);
            $this->fail('Petugas tidak boleh mengoreksi inventaris.');
        } catch (AuthorizationException $e) {
            $this->assertTrue(true);
        }

        $this->actingAs($fieldStaff);
        $this->assertTrue(in_array($this->get('/app/trees')->status(), [403, 302]));

        $this->actingAs($citizen);
        $this->assertTrue(in_array($this->get('/app/trees')->status(), [403, 302]));
    }

    public function test_manager_can_correct_tree_and_view_change_history_in_filament_panel(): void
    {
        $manager = $this->manager();
        $tree = Tree::factory()->create([
            'code' => 'UI-TREE-01',
            'initial_condition' => TreeCondition::Baik->value,
        ]);

        $this->actingAs($manager);
        Filament::setCurrentPanel('app');

        Livewire::test(EditTree::class, ['record' => $tree->getKey()])
            ->assertSuccessful()
            ->fillForm([
                'initial_condition' => TreeCondition::SangatBaik->value,
                'reason' => 'Koreksi kondisi melalui antarmuka pengelola.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(TreeCondition::SangatBaik->value, $tree->fresh()->initial_condition);

        Livewire::test(ListTrees::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$tree])
            ->assertTableActionVisible('history', $tree)
            ->mountTableAction('history', $tree);

        $log = $tree->activityLogs()->with('actor')->latest('id')->firstOrFail();
        $this->assertSame('Pengelola Audit', $log->actor?->name);
        $this->assertSame('Koreksi kondisi melalui antarmuka pengelola.', $log->metadata['reason'] ?? null);
    }

    public function test_cross_site_plot_correction_is_rejected_while_tree_has_active_field_assignment(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $program = Program::factory()->create(['status' => 'active']);

        $siteA = Site::factory()->create(['program_id' => $program->getKey(), 'name' => 'Lokasi A']);
        $siteB = Site::factory()->create(['program_id' => $program->getKey(), 'name' => 'Lokasi B']);

        $plotA = Plot::factory()->create(['site_id' => $siteA->getKey(), 'code' => 'QA-A1', 'capacity' => 10, 'status' => 'open']);
        $plotB = Plot::factory()->create(['site_id' => $siteB->getKey(), 'code' => 'QA-B1-cross', 'capacity' => 10, 'status' => 'open']);

        $tree = Tree::factory()->create(['plot_id' => $plotA->getKey(), 'code' => 'M09-CROSS-01']);

        $activityA = Activity::create([
            'site_id' => $siteA->getKey(),
            'title' => 'Kegiatan Lokasi A',
            'kind' => 'care',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(2),
            'quota' => 10,
            'status' => 'open',
        ]);

        FieldAssignment::create([
            'activity_id' => $activityA->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staff->getKey(),
            'due_at' => now()->addDays(2),
            'status' => FieldAssignment::STATUS_ASSIGNED,
        ]);

        // 1. Tolak di level action
        try {
            app(UpdateTree::class)->handle($manager, $tree, [
                'plot_id' => $plotB->getKey(),
                'reason' => 'Coba pindah lintas lokasi saat penugasan masih aktif.',
            ]);
            $this->fail('Perpindahan lintas lokasi seharusnya ditolak selama penugasan masih aktif.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('plot_id', $e->errors());
            $this->assertSame($plotA->getKey(), $tree->fresh()->plot_id);
        }

        // 2. Tolak juga melalui form EditTree Livewire
        $this->actingAs($manager);
        Filament::setCurrentPanel('app');

        Livewire::test(EditTree::class, ['record' => $tree->getKey()])
            ->fillForm([
                'plot_id' => $plotB->getKey(),
                'reason' => 'Coba pindah lintas lokasi dari UI.',
            ])
            ->call('save')
            ->assertHasFormErrors(['plot_id']);

        $this->assertSame($plotA->getKey(), $tree->fresh()->plot_id);
    }

    public function test_same_site_plot_and_non_location_corrections_are_allowed_with_active_assignment(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $program = Program::factory()->create(['status' => 'active']);
        $siteA = Site::factory()->create(['program_id' => $program->getKey(), 'name' => 'Lokasi A']);

        $plotA1 = Plot::factory()->create(['site_id' => $siteA->getKey(), 'code' => 'QA-A1', 'capacity' => 10, 'status' => 'open']);
        $plotA2 = Plot::factory()->create(['site_id' => $siteA->getKey(), 'code' => 'QA-A2', 'capacity' => 10, 'status' => 'open']);

        $tree = Tree::factory()->create([
            'plot_id' => $plotA1->getKey(),
            'code' => 'M09-SAME-01',
            'initial_condition' => TreeCondition::Baik->value,
        ]);

        $activityA = Activity::create([
            'site_id' => $siteA->getKey(),
            'title' => 'Kegiatan Lokasi A',
            'kind' => 'care',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(2),
            'quota' => 10,
            'status' => 'open',
        ]);

        FieldAssignment::create([
            'activity_id' => $activityA->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staff->getKey(),
            'due_at' => now()->addDays(2),
            'status' => FieldAssignment::STATUS_CONFIRMED,
        ]);

        // 1. Pindah petak dalam lokasi yang sama tetap diizinkan
        $moved = app(UpdateTree::class)->handle($manager, $tree, [
            'plot_id' => $plotA2->getKey(),
            'reason' => 'Penyesuaian petak dalam lokasi yang sama.',
        ]);
        $this->assertSame($plotA2->getKey(), $moved->fresh()->plot_id);

        // 2. Edit nonlokasi tetap diizinkan
        $edited = app(UpdateTree::class)->handle($manager, $tree->fresh(), [
            'initial_condition' => TreeCondition::Cukup->value,
            'reason' => 'Pembaruan kondisi awal tanpa mengubah lokasi.',
        ]);
        $this->assertSame(TreeCondition::Cukup->value, $edited->fresh()->initial_condition);
    }

    public function test_cross_site_plot_correction_is_allowed_for_completed_assignment_without_altering_history(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $program = Program::factory()->create(['status' => 'active']);

        $siteA = Site::factory()->create(['program_id' => $program->getKey(), 'name' => 'Lokasi A']);
        $siteB = Site::factory()->create(['program_id' => $program->getKey(), 'name' => 'Lokasi B']);

        $plotA = Plot::factory()->create(['site_id' => $siteA->getKey(), 'code' => 'QA-A1', 'capacity' => 10, 'status' => 'open']);
        $plotB = Plot::factory()->create(['site_id' => $siteB->getKey(), 'code' => 'QA-B1', 'capacity' => 10, 'status' => 'open']);

        $tree = Tree::factory()->create(['plot_id' => $plotA->getKey(), 'code' => 'M09-DONE-01']);

        $activityA = Activity::create([
            'site_id' => $siteA->getKey(),
            'title' => 'Kegiatan Lokasi A',
            'kind' => 'care',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(2),
            'quota' => 10,
            'status' => 'open',
        ]);

        $completedAssignment = FieldAssignment::create([
            'activity_id' => $activityA->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staff->getKey(),
            'due_at' => now()->subDay(),
            'status' => FieldAssignment::STATUS_COMPLETED,
        ]);

        $updated = app(UpdateTree::class)->handle($manager, $tree, [
            'plot_id' => $plotB->getKey(),
            'reason' => 'Pindah lokasi setelah tugas sebelumnya selesai.',
        ]);

        $this->assertSame($plotB->getKey(), $updated->fresh()->plot_id);
        $this->assertSame(FieldAssignment::STATUS_COMPLETED, $completedAssignment->fresh()->status);
        $this->assertSame($activityA->getKey(), $completedAssignment->fresh()->activity_id);
    }
}
