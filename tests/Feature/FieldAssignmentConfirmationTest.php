<?php

namespace Tests\Feature;

use App\Actions\FieldAssignments\ConfirmFieldAssignment;
use App\Actions\FieldAssignments\RejectFieldAssignment;
use App\Enums\UserRole;
use App\Filament\FieldStaff\Resources\FieldAssignments\Pages\ListFieldAssignments as FieldStaffListFieldAssignments;
use App\Filament\FieldStaff\Widgets\MyAssignmentsOverviewWidget;
use App\Filament\Manager\Resources\FieldAssignments\Pages\ListFieldAssignments as ManagerListFieldAssignments;
use App\Models\Activity;
use App\Models\ActivityLog;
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

class FieldAssignmentConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_field_staff_only_sees_own_assignments_on_petugas_panel(): void
    {
        $manager = $this->manager();
        $staffA = $this->fieldStaff('Petugas A');
        $staffB = $this->fieldStaff('Petugas B');
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);

        $assignmentA = $this->assignment($activity, $tree, $staffA);
        $assignmentB = $this->assignment($activity, $tree, $staffB);

        $this->openFieldStaffPanelAs($staffA);

        Livewire::test(FieldStaffListFieldAssignments::class)
            ->assertCanSeeTableRecords([$assignmentA])
            ->assertCanNotSeeTableRecords([$assignmentB]);
    }

    public function test_field_staff_can_confirm_own_assignment_with_timestamp_and_audit_log(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);
        $assignment = $this->assignment($activity, $tree, $staff);

        $this->openFieldStaffPanelAs($staff);

        Livewire::test(FieldStaffListFieldAssignments::class)
            ->callTableAction('confirm', $assignment, [
                'note' => 'Siap melakukan pemeliharaan sesuai jadwal.',
            ])
            ->assertHasNoTableActionErrors();

        $assignment->refresh();
        $this->assertSame(FieldAssignment::STATUS_CONFIRMED, $assignment->status);

        $log = ActivityLog::query()
            ->where('subject_type', FieldAssignment::class)
            ->where('subject_id', $assignment->getKey())
            ->where('action', 'field_assignment.confirmed')
            ->sole();

        $this->assertSame($staff->getKey(), $log->actor_id);
        $this->assertSame(FieldAssignment::STATUS_ASSIGNED, $log->from_status);
        $this->assertSame(FieldAssignment::STATUS_CONFIRMED, $log->to_status);
        $this->assertNotEmpty($log->metadata['confirmed_at'] ?? null);
        $this->assertSame('Siap melakukan pemeliharaan sesuai jadwal.', $log->metadata['note'] ?? null);
        $this->assertNotNull($log->created_at);
    }

    public function test_field_staff_can_reject_own_assignment_and_returns_to_manager(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);
        $assignment = $this->assignment($activity, $tree, $staff);

        $this->openFieldStaffPanelAs($staff);

        Livewire::test(FieldStaffListFieldAssignments::class)
            ->callTableAction('reject', $assignment, [
                'reason' => 'Jadwal bentrok dengan tugas di lokasi lain.',
            ])
            ->assertHasNoTableActionErrors();

        $assignment->refresh();
        $this->assertSame(FieldAssignment::STATUS_REJECTED, $assignment->status);

        $log = ActivityLog::query()
            ->where('subject_type', FieldAssignment::class)
            ->where('subject_id', $assignment->getKey())
            ->where('action', 'field_assignment.rejected')
            ->sole();

        $this->assertSame($staff->getKey(), $log->actor_id);
        $this->assertSame(FieldAssignment::STATUS_ASSIGNED, $log->from_status);
        $this->assertSame(FieldAssignment::STATUS_REJECTED, $log->to_status);
        $this->assertSame('Jadwal bentrok dengan tugas di lokasi lain.', $log->metadata['reason'] ?? null);
        $this->assertTrue($log->metadata['returned_to_manager'] ?? false);
        $this->assertNotEmpty($log->metadata['rejected_at'] ?? null);

        $this->openManagerPanelAs($manager);

        Livewire::test(ManagerListFieldAssignments::class)
            ->assertCanSeeTableRecords([$assignment])
            ->assertSee('Ditolak')
            ->assertSee('Jadwal bentrok dengan tugas di lokasi lain.');
    }

    public function test_reject_requires_reason(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);
        $assignment = $this->assignment($activity, $tree, $staff);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Alasan penolakan penugasan wajib diisi.');

        app(RejectFieldAssignment::class)->handle($staff, $assignment, '   ');
    }

    public function test_field_staff_cannot_confirm_or_reject_another_staff_assignment(): void
    {
        $manager = $this->manager();
        $staffA = $this->fieldStaff('Petugas A');
        $staffB = $this->fieldStaff('Petugas B');
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);
        $assignmentB = $this->assignment($activity, $tree, $staffB);

        $this->assertFalse(Gate::forUser($staffA)->allows('confirm', $assignmentB));
        $this->assertFalse(Gate::forUser($staffA)->allows('reject', $assignmentB));

        try {
            app(ConfirmFieldAssignment::class)->handle($staffA, $assignmentB);
            $this->fail('Expected AuthorizationException when confirming another staff assignment.');
        } catch (AuthorizationException) {
            $this->assertSame(FieldAssignment::STATUS_ASSIGNED, $assignmentB->fresh()->status);
        }

        $this->expectException(AuthorizationException::class);
        app(RejectFieldAssignment::class)->handle($staffA, $assignmentB, 'Tidak berhak');
    }

    public function test_manager_and_citizen_cannot_confirm_or_reject_assignment(): void
    {
        $manager = $this->manager();
        $citizen = $this->citizen();
        $staff = $this->fieldStaff();
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);
        $assignment = $this->assignment($activity, $tree, $staff);

        $this->assertFalse(Gate::forUser($manager)->allows('confirm', $assignment));
        $this->assertFalse(Gate::forUser($manager)->allows('reject', $assignment));
        $this->assertFalse(Gate::forUser($citizen)->allows('confirm', $assignment));
        $this->assertFalse(Gate::forUser($citizen)->allows('reject', $assignment));

        try {
            app(ConfirmFieldAssignment::class)->handle($manager, $assignment);
            $this->fail('Expected AuthorizationException for manager.');
        } catch (AuthorizationException) {
            $this->assertSame(FieldAssignment::STATUS_ASSIGNED, $assignment->fresh()->status);
        }

        $this->expectException(AuthorizationException::class);
        app(RejectFieldAssignment::class)->handle($citizen, $assignment, 'Bukan petugas');
    }

    public function test_cannot_confirm_or_reject_non_assigned_assignment(): void
    {
        $manager = $this->manager();
        $staff = $this->fieldStaff();
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);
        $assignment = $this->assignment($activity, $tree, $staff, FieldAssignment::STATUS_CONFIRMED);

        try {
            app(ConfirmFieldAssignment::class)->handle($staff, $assignment);
            $this->fail('Expected ValidationException for already confirmed assignment.');
        } catch (ValidationException $e) {
            $this->assertSame(
                'Hanya penugasan berstatus ditugaskan yang dapat dikonfirmasi.',
                $e->errors()['status'][0] ?? null
            );
        }

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Hanya penugasan berstatus ditugaskan yang dapat ditolak.');
        app(RejectFieldAssignment::class)->handle($staff, $assignment, 'Terlambat ditolak');
    }

    public function test_inactive_field_staff_cannot_confirm_assignment(): void
    {
        $manager = $this->manager();
        $staff = User::factory()->create([
            'role' => UserRole::FieldStaff,
            'is_active' => false,
        ]);
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);
        $assignment = $this->assignment($activity, $tree, $staff);

        $this->expectException(AuthorizationException::class);
        app(ConfirmFieldAssignment::class)->handle($staff, $assignment);
    }

    public function test_field_staff_overview_widget_and_table_filters_work_for_own_assignments(): void
    {
        $manager = $this->manager();
        $staffA = $this->fieldStaff('Petugas Ringkasan');
        $staffB = $this->fieldStaff('Petugas Lain');
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);

        $assigned = $this->assignment($activity, $tree, $staffA, FieldAssignment::STATUS_ASSIGNED);
        $confirmed = $this->assignment($activity, $tree, $staffA, FieldAssignment::STATUS_CONFIRMED);
        $this->assignment($activity, $tree, $staffB, FieldAssignment::STATUS_ASSIGNED);

        $this->openFieldStaffPanelAs($staffA);

        Livewire::test(MyAssignmentsOverviewWidget::class)
            ->assertSee('Total Tugas Saya')
            ->assertSee('2')
            ->assertSee('Menunggu Konfirmasi')
            ->assertSee('1');

        Livewire::test(FieldStaffListFieldAssignments::class)
            ->assertTableFilterExists('status')
            ->filterTable('status', FieldAssignment::STATUS_CONFIRMED)
            ->assertCanSeeTableRecords([$confirmed])
            ->assertCanNotSeeTableRecords([$assigned]);
    }

    public function test_field_staff_overview_widget_due_soon_card_respects_24_hour_window_and_boundaries(): void
    {
        $this->travelTo(now()->startOfMinute());

        $manager = $this->manager();
        $staffA = $this->fieldStaff('Petugas Batas Waktu');
        $staffB = $this->fieldStaff('Petugas Lainnya');
        $site = $this->site($manager);
        $activity = $this->activity($site);
        $tree = $this->tree($site);

        // 1. Terlambat (sebelum sekarang) -> tidak dihitung sebagai Mendekati Batas
        FieldAssignment::query()->create([
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staffA->getKey(),
            'due_at' => now()->subDays(7),
            'status' => FieldAssignment::STATUS_ASSIGNED,
        ]);

        // 2. Aktif dalam +12 jam -> dihitung (1)
        FieldAssignment::query()->create([
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staffA->getKey(),
            'due_at' => now()->addHours(12),
            'status' => FieldAssignment::STATUS_ASSIGNED,
        ]);

        // 3. Aktif tepat batas +24 jam -> dihitung (2)
        FieldAssignment::query()->create([
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staffA->getKey(),
            'due_at' => now()->addHours(24),
            'status' => FieldAssignment::STATUS_CONFIRMED,
        ]);

        // 4. Sesudah +24 jam (+25 jam) -> tidak dihitung
        FieldAssignment::query()->create([
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staffA->getKey(),
            'due_at' => now()->addHours(25),
            'status' => FieldAssignment::STATUS_ASSIGNED,
        ]);

        // 5. Status selesai meski dalam 24 jam -> tidak dihitung
        FieldAssignment::query()->create([
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staffA->getKey(),
            'due_at' => now()->addHours(6),
            'status' => FieldAssignment::STATUS_COMPLETED,
        ]);

        // 6. Milik petugas lain dalam 24 jam -> tidak dihitung
        FieldAssignment::query()->create([
            'activity_id' => $activity->getKey(),
            'tree_id' => $tree->getKey(),
            'assignee_id' => $staffB->getKey(),
            'due_at' => now()->addHours(6),
            'status' => FieldAssignment::STATUS_ASSIGNED,
        ]);

        $this->openFieldStaffPanelAs($staffA);

        Livewire::test(MyAssignmentsOverviewWidget::class)
            ->assertSeeInOrder(['Total Tugas Saya', '5'])
            ->assertSeeInOrder(['Menunggu Konfirmasi', '3'])
            ->assertSeeInOrder(['Dikonfirmasi', '1'])
            ->assertSeeInOrder(['Mendekati Batas', '2', 'Jatuh tempo <= 24 jam ke depan']);
    }

    private function openFieldStaffPanelAs(User $staff): void
    {
        $this->actingAs($staff);
        Filament::setCurrentPanel('petugas');
    }

    private function openManagerPanelAs(User $manager): void
    {
        $this->actingAs($manager);
        Filament::setCurrentPanel('app');
    }

    private function manager(): User
    {
        return User::factory()->create([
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

    private function site(User $manager): Site
    {
        $program = Program::query()->forceCreate([
            'name' => 'Program Hijauku',
            'objective' => 'Pemulihan lahan hijau.',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addMonths(6)->toDateString(),
            'created_by' => $manager->getKey(),
            'status' => 'active',
        ]);

        return Site::query()->create([
            'program_id' => $program->getKey(),
            'name' => 'Taman Kota Utara',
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

    private function tree(Site $site): Tree
    {
        $plot = Plot::query()->create([
            'site_id' => $site->getKey(),
            'code' => 'P-01',
            'capacity' => 50,
            'status' => 'open',
        ]);

        $species = TreeSpecies::query()->create([
            'name' => 'Ketapang Kencana',
            'care_notes' => 'Siram rutin.',
            'is_active' => true,
        ]);

        return Tree::query()->create([
            'code' => 'PH-001',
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
