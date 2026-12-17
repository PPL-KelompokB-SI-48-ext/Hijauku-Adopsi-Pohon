<?php

namespace Tests\Feature;

use App\Actions\FieldAssignments\UpdateFieldAssignment;
use App\Enums\UserRole;
use App\Filament\Manager\Resources\FieldAssignments\Pages\ListFieldAssignments;
use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\FieldAssignment;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
use App\Models\Tree;
use App\Models\TreeSpecies;
use App\Models\User;
use App\Notifications\FieldAssignmentUpdatedNotification;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class FieldAssignmentUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_update_assignment_records_reason_actor_and_notifies_old_assignee(): void
    {
        $manager = $this->manager();
        $staffA = $this->fieldStaff('Petugas Lama');
        $staffB = $this->fieldStaff('Petugas Baru');
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);

        $assignment = $this->assignment($activity, $tree, $staffA, FieldAssignment::STATUS_CONFIRMED);
        $newDueAt = now()->addDays(5)->format('Y-m-d H:i:s');

        $this->openManagerPanelAs($manager);

        Livewire::test(ListFieldAssignments::class)
            ->callTableAction('edit', $assignment, [
                'activity_id' => $activity->getKey(),
                'tree_id' => $tree->getKey(),
                'assignee_id' => $staffB->getKey(),
                'due_at' => $newDueAt,
                'reason' => 'Petugas lama dialihkan ke blok lain.',
            ])
            ->assertHasNoTableActionErrors();

        $assignment->refresh();
        $this->assertSame($staffB->getKey(), $assignment->assignee_id);
        $this->assertSame(FieldAssignment::STATUS_ASSIGNED, $assignment->status);
        $this->assertSame($newDueAt, $assignment->due_at->format('Y-m-d H:i:s'));

        // AC 1: Perubahan tercatat (alasan + pelaksana)
        $log = ActivityLog::query()
            ->where('subject_type', FieldAssignment::class)
            ->where('subject_id', $assignment->getKey())
            ->where('action', 'field_assignment.updated')
            ->sole();

        $this->assertSame($manager->getKey(), $log->actor_id);
        $this->assertSame(FieldAssignment::STATUS_CONFIRMED, $log->from_status);
        $this->assertSame(FieldAssignment::STATUS_ASSIGNED, $log->to_status);
        $this->assertSame('Petugas lama dialihkan ke blok lain.', $log->metadata['reason'] ?? null);
        $this->assertSame($staffA->getKey(), $log->metadata['before']['assignee_id'] ?? null);
        $this->assertSame($staffB->getKey(), $log->metadata['after']['assignee_id'] ?? null);
        $this->assertTrue($log->metadata['old_assignee_notified'] ?? false);

        // AC 2: Petugas lama mendapat notifikasi status
        $notification = $staffA->notifications()->sole();
        $this->assertSame(FieldAssignmentUpdatedNotification::class, $notification->type);
        $this->assertSame($assignment->getKey(), $notification->data['assignment_id'] ?? null);
        $this->assertSame(FieldAssignment::STATUS_CONFIRMED, $notification->data['from_status'] ?? null);
        $this->assertSame(FieldAssignment::STATUS_ASSIGNED, $notification->data['to_status'] ?? null);
        $this->assertTrue($notification->data['reassigned'] ?? false);
        $this->assertSame('Petugas lama dialihkan ke blok lain.', $notification->data['reason'] ?? null);
        $this->assertCount(0, $staffB->notifications);
    }

    public function test_manager_can_reassign_rejected_assignment_and_audit_history_is_visible(): void
    {
        $manager = $this->manager('Pengelola Utama');
        $staffA = $this->fieldStaff('Petugas Pertama');
        $staffB = $this->fieldStaff('Petugas Pengganti');
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);

        $assignment = $this->assignment($activity, $tree, $staffA, FieldAssignment::STATUS_REJECTED);

        $updated = app(UpdateFieldAssignment::class)->handle($manager, $assignment, [
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staffB->getKey(),
            'due_at' => now()->addDays(4)->toDateTimeString(),
            'reason' => 'Menugaskan ulang setelah penolakan petugas pertama.',
        ]);

        $this->assertSame(FieldAssignment::STATUS_ASSIGNED, $updated->status);
        $this->assertSame($staffB->getKey(), $updated->assignee_id);
        $this->assertCount(1, $staffA->notifications);

        // AC 3: Riwayat penugasan bisa diaudit melalui UI
        $this->openManagerPanelAs($manager);

        Livewire::test(ListFieldAssignments::class)
            ->mountTableAction('history', $updated)
            ->assertHasNoErrors();

        $historyHtml = view('filament.manager.resources.field-assignments.history', [
            'record' => $updated->loadMissing(['activityLogs' => fn ($logs) => $logs->with('actor')->latest('id')]),
        ])->render();

        $this->assertStringContainsString('Penugasan diubah', $historyHtml);
        $this->assertStringContainsString('Pengelola Utama', $historyHtml);
        $this->assertStringContainsString('Menugaskan ulang setelah penolakan petugas pertama.', $historyHtml);
        $this->assertStringContainsString('rejected -> assigned', $historyHtml);
    }

    public function test_update_requires_reason(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);
        $assignment = $this->assignment($activity, $tree, $staff);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Alasan perubahan penugasan wajib diisi.');

        app(UpdateFieldAssignment::class)->handle($manager, $assignment, [
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staff->getKey(),
            'due_at' => now()->addDays(4)->toDateTimeString(),
            'reason' => '   ',
        ]);
    }

    public function test_cannot_update_completed_assignment(): void
    {
        $manager = $this->manager();
        $staffA = $this->fieldStaff('Petugas A');
        $staffB = $this->fieldStaff('Petugas B');
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);
        $assignment = $this->assignment($activity, $tree, $staffA, FieldAssignment::STATUS_COMPLETED);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Penugasan yang sudah selesai tidak dapat diubah.');

        app(UpdateFieldAssignment::class)->handle($manager, $assignment, [
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staffB->getKey(),
            'due_at' => now()->addDays(4)->toDateTimeString(),
            'reason' => 'Mencoba ubah tugas selesai.',
        ]);
    }

    public function test_non_manager_cannot_update_assignment(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $citizen = $this->citizen();
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);
        $assignment = $this->assignment($activity, $tree, $staff);

        try {
            app(UpdateFieldAssignment::class)->handle($staff, $assignment, [
                'activity_id' => $activity->getKey(),
                'tree_id' => $tree->getKey(),
                'assignee_id' => $staff->getKey(),
                'due_at' => now()->addDays(4)->toDateTimeString(),
                'reason' => 'Petugas mencoba ubah sendiri.',
            ]);
            $this->fail('Expected AuthorizationException for field staff.');
        } catch (AuthorizationException) {
            $this->assertSame($staff->getKey(), $assignment->fresh()->assignee_id);
        }

        $this->expectException(AuthorizationException::class);
        app(UpdateFieldAssignment::class)->handle($citizen, $assignment, [
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staff->getKey(),
            'due_at' => now()->addDays(4)->toDateTimeString(),
            'reason' => 'Warga mencoba ubah.',
        ]);
    }

    public function test_cannot_update_to_tree_outside_activity_location(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $siteA = $this->site($manager, 'Lokasi A');
        $siteB = $this->site($manager, 'Lokasi B');
        $activity = $this->activity($siteA);
        $treeA = $this->tree($siteA, 'PH-A');
        $treeB = $this->tree($siteB, 'PH-B');
        $assignment = $this->assignment($activity, $treeA, $staff);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Pohon yang dipilih harus berada di lokasi kegiatan yang sama.');

        app(UpdateFieldAssignment::class)->handle($manager, $assignment, [
            'activity_id' => $activity->getKey(),
            'tree_id' => $treeB->getKey(),
            'assignee_id' => $staff->getKey(),
            'due_at' => now()->addDays(4)->toDateTimeString(),
            'reason' => 'Pindah ke pohon lokasi lain.',
        ]);
    }

    public function test_update_rolls_back_assignment_and_audit_when_notification_storage_fails_and_can_be_retried(): void
    {
        $manager = $this->manager();
        $staffA = $this->fieldStaff('Petugas Lama');
        $staffB = $this->fieldStaff('Petugas Baru');
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);

        $assignment = $this->assignment($activity, $tree, $staffA, FieldAssignment::STATUS_CONFIRMED);
        $originalDueAt = $assignment->due_at->format('Y-m-d H:i:s');
        $newDueAt = now()->addDays(5)->format('Y-m-d H:i:s');

        $payload = [
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staffB->getKey(),
            'due_at' => $newDueAt,
            'reason' => 'Petugas lama dialihkan karena jadwal bentrok.',
        ];

        $this->mock(DatabaseChannel::class, function ($mock): void {
            $mock->shouldReceive('send')
                ->once()
                ->andThrow(new RuntimeException('Gagal menyimpan notifikasi database.'));
        });

        try {
            app(UpdateFieldAssignment::class)->handle($manager, $assignment, $payload);
            $this->fail('Expected RuntimeException when notification storage fails.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Gagal menyimpan notifikasi database.', $exception->getMessage());
        }

        $assignment->refresh();
        $this->assertSame($staffA->getKey(), $assignment->assignee_id);
        $this->assertSame(FieldAssignment::STATUS_CONFIRMED, $assignment->status);
        $this->assertSame($originalDueAt, $assignment->due_at->format('Y-m-d H:i:s'));
        $this->assertSame(0, ActivityLog::query()
            ->where('subject_type', FieldAssignment::class)
            ->where('subject_id', $assignment->getKey())
            ->where('action', 'field_assignment.updated')
            ->count());
        $this->assertCount(0, $staffA->notifications()->get());

        // Percobaan ulang dengan nilai yang sama harus berhasil penuh setelah notifikasi pulih
        $this->app->forgetInstance(DatabaseChannel::class);
        app(ChannelManager::class)->forgetDrivers();

        $retried = app(UpdateFieldAssignment::class)->handle($manager, $assignment, $payload);

        $this->assertSame($staffB->getKey(), $retried->assignee_id);
        $this->assertSame(FieldAssignment::STATUS_ASSIGNED, $retried->status);
        $this->assertSame($newDueAt, $retried->due_at->format('Y-m-d H:i:s'));
        $this->assertSame(1, ActivityLog::query()
            ->where('subject_type', FieldAssignment::class)
            ->where('subject_id', $assignment->getKey())
            ->where('action', 'field_assignment.updated')
            ->count());
        $this->assertCount(1, $staffA->notifications()->get());
    }

    public function test_notifications_migration_and_rollback_handle_all_three_table_conditions(): void
    {
        $migration = require base_path('database/migrations/2026_12_02_120000_create_notifications_table.php');

        // Kondisi 1: Tabel tidak ada -> up() membuat tabel, down() menghapusnya saat kosong
        Schema::dropIfExists('notifications_migration_ownership');
        Schema::dropIfExists('notifications');
        $this->assertFalse(Schema::hasTable('notifications'));

        $migration->up();
        $this->assertTrue(Schema::hasTable('notifications'));

        $migration->down();
        $this->assertFalse(Schema::hasTable('notifications'));

        // Kondisi 2: Tabel sudah ada tetapi kosong -> up() melewati, down() tetap mempertahankan tabel
        Schema::create('notifications', function ($table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        $this->assertTrue(Schema::hasTable('notifications'));
        $this->assertSame(0, DB::table('notifications')->count());

        $migration->up();
        $this->assertTrue(Schema::hasTable('notifications'));

        $migration->down();
        $this->assertTrue(Schema::hasTable('notifications'));

        // Kondisi 3: Tabel sudah ada dan berisi data -> up() melewati, down() mempertahankan tabel beserta datanya
        $staff = $this->fieldStaff('Petugas Notifikasi');
        $existingId = (string) Str::uuid();

        DB::table('notifications')->insert([
            'id' => $existingId,
            'type' => FieldAssignmentUpdatedNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $staff->getKey(),
            'data' => json_encode(['message' => 'Notifikasi sebelum migration'], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration->up();
        $this->assertTrue(Schema::hasTable('notifications'));
        $this->assertDatabaseHas('notifications', ['id' => $existingId]);

        $migration->down();
        $this->assertTrue(Schema::hasTable('notifications'));
        $this->assertDatabaseHas('notifications', ['id' => $existingId]);
    }

    private function openManagerPanelAs(User $manager): void
    {
        $this->actingAs($manager);
        Filament::setCurrentPanel('app');
    }

    private function manager(string $name = 'Pengelola'): User
    {
        return User::factory()->create([
            'name' => $name,
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);
    }

    private function fieldStaff(string $name = 'Petugas Lapangan'): User
    {
        return User::factory()->create([
            'name' => $name,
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

    private function site(User $manager, string $name = 'Taman Kota Utara'): Site
    {
        $program = Program::query()->forceCreate([
            'name' => 'Program Hijauku '.uniqid(),
            'objective' => 'Pemulihan lahan hijau.',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addMonths(6)->toDateString(),
            'created_by' => $manager->getKey(),
            'status' => 'active',
        ]);

        return Site::query()->create([
            'program_id' => $program->getKey(),
            'name' => $name,
            'address' => 'Jalan Merdeka No. 1',
        ]);
    }

    private function activity(Site $site): Activity
    {
        return Activity::query()->create([
            'site_id' => $site->getKey(),
            'title' => 'Perawatan Rutin Taman Kota',
            'kind' => 'care',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(3),
            'quota' => 20,
            'status' => 'open',
        ]);
    }

    private function tree(Site $site, string $code = 'PH-001'): Tree
    {
        $plot = Plot::query()->create([
            'site_id' => $site->getKey(),
            'code' => 'P-'.uniqid(),
            'capacity' => 50,
            'status' => 'open',
        ]);

        $species = TreeSpecies::query()->create([
            'name' => 'Ketapang Kencana '.uniqid(),
            'care_notes' => 'Siram rutin.',
            'is_active' => true,
        ]);

        return Tree::query()->create([
            'code' => $code.'-'.uniqid(),
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'planted_on' => now()->subMonths(2)->toDateString(),
            'initial_condition' => 'healthy',
        ]);
    }

    private function assignment(
        Activity $activity,
        Tree $tree,
        User $assignee,
        string $status = FieldAssignment::STATUS_ASSIGNED,
    ): FieldAssignment {
        return FieldAssignment::query()->create([
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $assignee->getKey(),
            'due_at' => now()->addDays(2),
            'status' => $status,
        ]);
    }
}
