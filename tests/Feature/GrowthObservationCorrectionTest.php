<?php

namespace Tests\Feature;

use App\Actions\GrowthObservations\CorrectGrowthObservation;
use App\Enums\UserRole;
use App\Filament\FieldStaff\Resources\GrowthObservations\Pages\ListGrowthObservations as FieldStaffListGrowthObservations;
use App\Filament\Manager\Resources\GrowthObservations\Pages\ListGrowthObservations as ManagerListGrowthObservations;
use App\Models\GrowthObservation;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
use App\Models\Tree;
use App\Models\TreeSpecies;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class GrowthObservationCorrectionTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        return User::factory()->create([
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

    private function createTree(string $code): Tree
    {
        $program = Program::query()->firstOrCreate(
            ['name' => 'Program Koreksi Pertumbuhan'],
            [
                'objective' => 'Pemantauan pertumbuhan pohon',
                'starts_on' => '2026-01-01',
                'ends_on' => '2026-12-31',
                'status' => 'active',
            ],
        );

        $site = Site::query()->firstOrCreate(
            ['program_id' => $program->id, 'name' => 'Taman Koreksi'],
            ['address' => 'Jl. Koreksi No. 1'],
        );

        $plot = Plot::query()->firstOrCreate(
            ['site_id' => $site->id, 'code' => 'KOR-01'],
            ['capacity' => 100],
        );

        $species = TreeSpecies::query()->firstOrCreate(
            ['name' => 'Ketapang Koreksi'],
            ['care_notes' => 'Pemantauan tajuk berkala'],
        );

        return Tree::query()->create([
            'species_id' => $species->id,
            'plot_id' => $plot->id,
            'code' => $code,
            'planted_on' => '2026-02-01',
            'initial_condition' => 'good',
        ]);
    }

    private function createObservation(
        User $observer,
        Tree $tree,
        string $observedOn,
        string $status = 'verified',
        string $condition = GrowthObservation::CONDITION_HEALTHY,
        float $height = 180.0,
        float $diameter = 12.0,
    ): GrowthObservation {
        return GrowthObservation::query()->create([
            'tree_id' => $tree->id,
            'observed_by' => $observer->id,
            'observed_on' => $observedOn,
            'height_cm' => $height,
            'diameter_cm' => $diameter,
            'condition' => $condition,
            'status' => $status,
        ]);
    }

    private function openManagerPanelAs(User $manager): void
    {
        $this->actingAs($manager);
        Filament::setCurrentPanel('app');
    }

    // ─── AC 1: Koreksi via keputusan tercatat ────────────────────────────────

    /** @test */
    public function test_manager_can_correct_verified_observation_with_reason(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-01');
        $observation = $this->createObservation($staff, $tree, '2026-06-01', 'verified');

        $result = app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'reason' => 'Penyesuaian tinggi pohon sesuai catatan ulang lapangan.',
            'height_cm' => 185.5,
            'diameter_cm' => 12.0,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-01',
        ]);

        $this->assertSame((float) $result->height_cm, 185.5);
        $this->assertSame($result->status, 'verified'); // status tidak berubah
        $this->assertSame($result->id, $observation->id);
    }

    /** @test */
    public function test_non_verified_observations_cannot_be_corrected(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();

        foreach (['draft', 'submitted', 'returned'] as $index => $status) {
            $tree = $this->createTree("KOR-02-{$index}");
            $observation = $this->createObservation($staff, $tree, '2026-06-02', $status);

            $this->assertFalse($manager->can('update', $observation));

            try {
                app(CorrectGrowthObservation::class)->handle($manager, $observation, [
                    'reason' => 'Percobaan koreksi status selain terverifikasi.',
                    'diameter_cm' => 14.0,
                    'height_cm' => 180.0,
                    'condition' => GrowthObservation::CONDITION_HEALTHY,
                    'observed_on' => '2026-06-02',
                ]);
                $this->fail("Seharusnya menolak koreksi untuk status {$status}.");
            } catch (AuthorizationException) {
                $this->assertTrue(true);
            }
        }
    }

    /** @test */
    public function test_manager_can_correct_condition_field(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-03');
        $observation = $this->createObservation($staff, $tree, '2026-06-03', 'verified', GrowthObservation::CONDITION_HEALTHY);

        $result = app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'reason' => 'Kondisi sebenarnya perlu pemulihan berdasarkan foto terbaru.',
            'condition' => GrowthObservation::CONDITION_NEEDS_RECOVERY,
            'height_cm' => 180.0,
            'diameter_cm' => 12.0,
            'observed_on' => '2026-06-03',
        ]);

        $this->assertSame($result->condition, GrowthObservation::CONDITION_NEEDS_RECOVERY);
    }

    // ─── AC 2: Riwayat koreksi bisa diaudit ──────────────────────────────────

    /** @test */
    public function test_correction_logs_audit_entry_with_reason_and_changes(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-04');
        $observation = $this->createObservation($staff, $tree, '2026-06-04', 'verified', GrowthObservation::CONDITION_HEALTHY, 180.0, 12.0);

        app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'reason' => 'Tinggi dan diameter dikoreksi sesuai ukuran ulang.',
            'height_cm' => 190.0,
            'diameter_cm' => 14.5,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-04',
        ]);

        $log = $observation->activityLogs()->where('action', 'growth_observation.corrected')->latest()->first();

        $this->assertNotNull($log);
        $this->assertSame((int) $log->actor_id, (int) $manager->getKey());
        $this->assertSame($log->metadata['decision_reason'], 'Tinggi dan diameter dikoreksi sesuai ukuran ulang.');
        $this->assertSame($log->from_status, 'verified');
        $this->assertSame($log->to_status, 'verified');

        $changes = $log->metadata['changes'];
        $this->assertArrayHasKey('height_cm', $changes);
        $this->assertSame((float) $changes['height_cm']['from'], 180.0);
        $this->assertSame((float) $changes['height_cm']['to'], 190.0);
        $this->assertArrayHasKey('diameter_cm', $changes);
        $this->assertSame((float) $changes['diameter_cm']['from'], 12.0);
        $this->assertSame((float) $changes['diameter_cm']['to'], 14.5);
    }

    /** @test */
    public function test_correction_audit_records_only_changed_fields(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-05');
        $observation = $this->createObservation($staff, $tree, '2026-06-05', 'verified', GrowthObservation::CONDITION_FAIR, 170.0, 10.0);

        app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'reason' => 'Hanya kondisi yang dikoreksi.',
            'height_cm' => 170.0,   // tidak berubah
            'diameter_cm' => 10.0,  // tidak berubah
            'condition' => GrowthObservation::CONDITION_NEEDS_RECOVERY,
            'observed_on' => '2026-06-05',
        ]);

        $log = $observation->activityLogs()->where('action', 'growth_observation.corrected')->latest()->first();

        $this->assertNotNull($log);
        $changes = $log->metadata['changes'];
        $this->assertArrayHasKey('condition', $changes);
        $this->assertArrayNotHasKey('height_cm', $changes);
        $this->assertArrayNotHasKey('diameter_cm', $changes);
    }

    // ─── AC 3: Nilai tetap divalidasi positif ────────────────────────────────

    /** @test */
    public function test_height_cm_zero_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-06');
        $observation = $this->createObservation($staff, $tree, '2026-06-06', 'verified');

        app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'reason' => 'Koreksi tinggi pohon.',
            'height_cm' => 0,
            'diameter_cm' => 12.0,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-06',
        ]);
    }

    /** @test */
    public function test_negative_height_cm_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-07');
        $observation = $this->createObservation($staff, $tree, '2026-06-07', 'verified');

        app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'reason' => 'Koreksi tidak valid.',
            'height_cm' => -5.0,
            'diameter_cm' => 12.0,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-07',
        ]);
    }

    /** @test */
    public function test_negative_diameter_cm_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-08');
        $observation = $this->createObservation($staff, $tree, '2026-06-08', 'verified');

        app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'reason' => 'Koreksi tidak valid.',
            'height_cm' => 180.0,
            'diameter_cm' => -1.0,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-08',
        ]);
    }

    /** @test */
    public function test_reason_is_required(): void
    {
        $this->expectException(ValidationException::class);

        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-09');
        $observation = $this->createObservation($staff, $tree, '2026-06-09', 'verified');

        app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'height_cm' => 185.0,
            'diameter_cm' => 12.0,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-09',
        ]);
    }

    /** @test */
    public function test_reason_shorter_than_5_chars_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-10');
        $observation = $this->createObservation($staff, $tree, '2026-06-10', 'verified');

        app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'reason' => 'Ok',
            'height_cm' => 185.0,
            'diameter_cm' => 12.0,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-10',
        ]);
    }

    // ─── Batas role / ownership ───────────────────────────────────────────────

    /** @test */
    public function test_observer_cannot_correct_own_observation(): void
    {
        // Policy::update menolak observer === actor; AuthorizationException dilempar Gate sebelum Action berjalan.
        $this->expectException(AuthorizationException::class);

        $manager = $this->manager();
        $tree = $this->createTree('KOR-11');
        $observation = $this->createObservation($manager, $tree, '2026-06-11', 'verified');

        app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'reason' => 'Pengoreksi adalah pengirim sendiri.',
            'height_cm' => 185.0,
            'diameter_cm' => 12.0,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-11',
        ]);
    }

    /** @test */
    public function test_field_staff_cannot_correct_observation(): void
    {
        $this->expectException(AuthorizationException::class);

        $staff = $this->fieldStaff();
        $anotherStaff = $this->fieldStaff();
        $tree = $this->createTree('KOR-12');
        $observation = $this->createObservation($staff, $tree, '2026-06-12', 'verified');

        app(CorrectGrowthObservation::class)->handle($anotherStaff, $observation, [
            'reason' => 'Petugas tidak diizinkan mengoreksi.',
            'height_cm' => 185.0,
            'diameter_cm' => 12.0,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-12',
        ]);
    }

    /** @test */
    public function test_citizen_cannot_correct_observation(): void
    {
        $this->expectException(AuthorizationException::class);

        $staff = $this->fieldStaff();
        $citizen = $this->citizen();
        $tree = $this->createTree('KOR-13');
        $observation = $this->createObservation($staff, $tree, '2026-06-13', 'verified');

        app(CorrectGrowthObservation::class)->handle($citizen, $observation, [
            'reason' => 'Warga tidak diizinkan mengoreksi.',
            'height_cm' => 185.0,
            'diameter_cm' => 12.0,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-13',
        ]);
    }

    /** @test */
    public function test_draft_observation_cannot_be_corrected(): void
    {
        $this->expectException(AuthorizationException::class);

        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-14');
        $observation = $this->createObservation($staff, $tree, '2026-06-14', 'draft');

        app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'reason' => 'Draf belum boleh dikoreksi.',
            'height_cm' => 185.0,
            'diameter_cm' => 12.0,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-14',
        ]);
    }

    // ─── Duplikasi tanggal ────────────────────────────────────────────────────

    /** @test */
    public function test_correcting_observed_on_to_existing_date_on_same_tree_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-15');

        $observation1 = $this->createObservation($staff, $tree, '2026-06-15', 'verified');
        $observation2 = $this->createObservation($staff, $tree, '2026-06-20', 'verified');

        // mencoba memindahkan tanggal observation2 ke tanggal yang sudah ada (2026-06-15)
        app(CorrectGrowthObservation::class)->handle($manager, $observation2, [
            'reason' => 'Perbaikan tanggal yang duplikat.',
            'height_cm' => 180.0,
            'diameter_cm' => 12.0,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'observed_on' => '2026-06-15',
        ]);
    }

    // ─── UI - aksi koreksi muncul di panel manager ────────────────────────────

    /** @test */
    public function test_correct_action_visible_on_manager_panel_only_for_verified_observation(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-16');

        $verified = $this->createObservation($staff, $tree, '2026-06-16', 'verified');
        $submitted = $this->createObservation($staff, $tree, '2026-06-15', 'submitted');
        $returned = $this->createObservation($staff, $tree, '2026-06-14', 'returned');
        $draft = $this->createObservation($staff, $tree, '2026-06-13', 'draft');

        $this->openManagerPanelAs($manager);

        Livewire::test(ManagerListGrowthObservations::class)
            ->assertSuccessful()
            ->assertTableActionVisible('correct', $verified)
            ->assertTableActionHidden('correct', $submitted)
            ->assertTableActionHidden('correct', $returned)
            ->assertTableActionHidden('correct', $draft)
            ->callTableAction('correct', $verified, [
                'observed_on' => '2026-06-16',
                'height_cm' => 191.25,
                'diameter_cm' => 13.10,
                'condition' => GrowthObservation::CONDITION_HEALTHY,
                'reason' => 'Koreksi melalui aksi tabel UI pengelola.',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(191.25, (float) $verified->fresh()->height_cm);
    }

    /** @test */
    public function test_minimum_precision_001_is_accepted_on_correction(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-17');
        $observation = $this->createObservation($staff, $tree, '2026-06-17', 'verified');

        $updated = app(CorrectGrowthObservation::class)->handle($manager, $observation, [
            'reason' => 'Koreksi nilai batas minimum 0.01 cm.',
            'height_cm' => 0.01,
            'diameter_cm' => 0.01,
        ]);

        $this->assertSame('0.01', (string) $updated->height_cm);
        $this->assertSame('0.01', (string) $updated->diameter_cm);
    }

    /** @test */
    public function test_sub_centimeter_values_that_round_to_zero_are_rejected_on_correction(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-18');
        $observation = $this->createObservation($staff, $tree, '2026-06-18', 'verified');

        foreach ([0, 0.001, 0.004, 0.009] as $invalidValue) {
            try {
                app(CorrectGrowthObservation::class)->handle($manager, $observation, [
                    'reason' => 'Percobaan nilai di bawah 0.01.',
                    'height_cm' => $invalidValue,
                ]);
                $this->fail('Seharusnya menolak height_cm di bawah 0.01.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('height_cm', $e->errors());
            }

            try {
                app(CorrectGrowthObservation::class)->handle($manager, $observation, [
                    'reason' => 'Percobaan diameter di bawah 0.01.',
                    'diameter_cm' => $invalidValue,
                ]);
                $this->fail('Seharusnya menolak diameter_cm di bawah 0.01.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('diameter_cm', $e->errors());
            }
        }
    }

    /** @test */
    public function test_correction_reloads_latest_record_inside_transaction_for_audit_diff(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $tree = $this->createTree('KOR-19');
        $staleObservation = $this->createObservation($staff, $tree, '2026-06-19', 'verified');

        // Simulasikan perubahan terbaru di DB sebelum transaksi koreksi berjalan
        GrowthObservation::query()
            ->whereKey($staleObservation->getKey())
            ->update(['height_cm' => 188.00]);

        $updated = app(CorrectGrowthObservation::class)->handle($manager, $staleObservation, [
            'reason' => 'Koreksi setelah ada pembaruan nilai sebelumnya.',
            'height_cm' => 195.00,
        ]);

        $this->assertSame(195.0, (float) $updated->height_cm);

        $log = $updated->activityLogs()
            ->where('action', 'growth_observation.corrected')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(188.0, (float) $log->metadata['changes']['height_cm']['from']);
        $this->assertSame(195.0, (float) $log->metadata['changes']['height_cm']['to']);
    }

    public function test_growth_observation_filters_keep_role_scopes_and_condition_sorting(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $otherStaff = $this->fieldStaff();
        $treeA = $this->createTree('KOR-KONTROL-A');
        $treeB = $this->createTree('KOR-KONTROL-B');

        $ownHealthy = $this->createObservation($staff, $treeA, '2026-06-21');
        $otherHealthy = $this->createObservation($otherStaff, $treeA, '2026-06-22');
        $ownRecovery = $this->createObservation($staff, $treeB, '2026-06-23', condition: GrowthObservation::CONDITION_NEEDS_RECOVERY);

        $this->openManagerPanelAs($manager);
        $managerTable = Livewire::test(ManagerListGrowthObservations::class)
            ->assertCanSeeTableRecords([$ownHealthy, $otherHealthy, $ownRecovery])
            ->filterTable('tree_id', $treeA->id)
            ->filterTable('condition', GrowthObservation::CONDITION_HEALTHY)
            ->assertCanSeeTableRecords([$ownHealthy, $otherHealthy])
            ->assertCanNotSeeTableRecords([$ownRecovery]);

        $this->assertTrue($managerTable->instance()->getTable()->getColumn('condition')->isSortable());

        $this->actingAs($staff);
        Filament::setCurrentPanel('petugas');
        $staffTable = Livewire::test(FieldStaffListGrowthObservations::class)
            ->assertCanSeeTableRecords([$ownHealthy, $ownRecovery])
            ->assertCanNotSeeTableRecords([$otherHealthy])
            ->filterTable('tree_id', $treeA->id)
            ->filterTable('condition', GrowthObservation::CONDITION_HEALTHY)
            ->assertCanSeeTableRecords([$ownHealthy])
            ->assertCanNotSeeTableRecords([$otherHealthy, $ownRecovery]);

        $this->assertFalse($staffTable->instance()->getTable()->getColumn('condition')->isSortable());
    }
}
