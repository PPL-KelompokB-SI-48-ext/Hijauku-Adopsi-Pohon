<?php

namespace Tests\Feature;

use App\Actions\Programs\ActivateProgram;
use App\Actions\Programs\ArchiveProgram;
use App\Actions\Programs\CompleteProgram;
use App\Enums\UserRole;
use App\Filament\Manager\Resources\Programs\Pages\ListPrograms;
use App\Models\Program;
use App\Models\Site;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ProgramStatusWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_activate_a_complete_draft_and_audit_the_transition(): void
    {
        $manager = $this->manager();
        $program = $this->program($manager);

        $activated = app(ActivateProgram::class)->handle(
            $manager,
            $program,
            'Data program sudah diperiksa.'
        );

        $this->assertSame('active', $activated->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $manager->getKey(),
            'action' => 'program.activated',
            'subject_type' => Program::class,
            'subject_id' => $program->getKey(),
            'from_status' => 'draft',
            'to_status' => 'active',
        ]);
        $this->assertSame(
            ['reason' => 'Data program sudah diperiksa.'],
            $program->activityLogs()->latest('id')->firstOrFail()->metadata
        );
    }

    public function test_program_with_an_incomplete_period_cannot_be_activated(): void
    {
        $manager = $this->manager();
        $program = $this->program($manager, ['ends_on' => null]);

        try {
            app(ActivateProgram::class)->handle($manager, $program, 'Data sudah dicek.');

            $this->fail('Program tanpa tanggal akhir seharusnya tidak dapat diaktifkan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('ends_on', $exception->errors());
        }

        $this->assertSame('draft', $program->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_program_with_an_invalid_period_cannot_be_activated(): void
    {
        $manager = $this->manager();
        $program = $this->program($manager, [
            'starts_on' => '2026-12-31',
            'ends_on' => '2026-12-01',
        ]);

        try {
            app(ActivateProgram::class)->handle($manager, $program, 'Periode perlu diperiksa.');

            $this->fail('Tanggal akhir sebelum tanggal mulai seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('ends_on', $exception->errors());
        }

        $this->assertSame('draft', $program->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_only_a_draft_program_can_be_activated_and_reason_is_required(): void
    {
        $manager = $this->manager();
        $activeProgram = $this->program($manager, ['status' => 'active']);

        try {
            app(ActivateProgram::class)->handle($manager, $activeProgram, 'Tidak boleh mengaktifkan ulang.');

            $this->fail('Program yang bukan draf seharusnya tidak dapat diaktifkan ulang.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $draftProgram = $this->program($manager);

        try {
            app(ActivateProgram::class)->handle($manager, $draftProgram, '   ');

            $this->fail('Alasan kosong seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reason', $exception->errors());
        }

        $this->assertSame('draft', $draftProgram->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_only_a_manager_can_activate_a_program(): void
    {
        $manager = $this->manager();
        $program = $this->program($manager);
        $fieldStaff = User::factory()->create([
            'role' => UserRole::FieldStaff,
            'is_active' => true,
        ]);

        $this->expectException(AuthorizationException::class);

        app(ActivateProgram::class)->handle($fieldStaff, $program, 'Tidak berwenang.');
    }

    public function test_manager_can_archive_a_completed_program_without_deleting_its_location(): void
    {
        $manager = $this->manager();
        $program = $this->program($manager, ['status' => 'completed']);
        $site = Site::query()->create([
            'program_id' => $program->getKey(),
            'name' => 'Taman RW 04',
            'address' => 'Jalan Melati',
        ]);

        $archived = app(ArchiveProgram::class)->handle(
            $manager,
            $program,
            'Program selesai dan datanya tetap disimpan.'
        );

        $this->assertSame('archived', $archived->fresh()->status);
        $this->assertDatabaseHas('sites', [
            'id' => $site->getKey(),
            'program_id' => $program->getKey(),
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $manager->getKey(),
            'action' => 'program.archived',
            'subject_type' => Program::class,
            'subject_id' => $program->getKey(),
            'from_status' => 'completed',
            'to_status' => 'archived',
        ]);
        $this->assertSame(
            ['reason' => 'Program selesai dan datanya tetap disimpan.'],
            $program->activityLogs()->latest('id')->firstOrFail()->metadata
        );
        $this->assertFalse($manager->can('delete', $program->fresh()));
    }

    public function test_manager_can_complete_an_active_program_on_its_end_date_and_audit_once(): void
    {
        $this->travelTo(today()->setTime(12, 30));
        $manager = $this->manager();
        $program = $this->program($manager, [
            'starts_on' => today()->subDay()->toDateString(),
            'ends_on' => today()->toDateString(),
            'status' => 'active',
        ]);

        $this->openManagerPanelAs($manager);

        Livewire::test(ListPrograms::class)
            ->assertTableActionVisible('complete', $program)
            ->assertTableActionHidden('archive', $program)
            ->callTableAction('complete', $program, data: [
                'reason' => '  Pelaksanaan program sudah selesai.  ',
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Program berhasil diselesaikan.');

        $this->assertSame('completed', $program->fresh()->status);
        $log = $program->activityLogs()->sole();

        $this->assertSame($manager->getKey(), $log->actor_id);
        $this->assertSame('program.completed', $log->action);
        $this->assertSame('active', $log->from_status);
        $this->assertSame('completed', $log->to_status);
        $this->assertSame(['reason' => 'Pelaksanaan program sudah selesai.'], $log->metadata);
        $this->assertTrue($log->created_at->equalTo(now()));

        try {
            app(CompleteProgram::class)->handle($manager, $program, 'Permintaan kedua dari tampilan lama.');
            $this->fail('Program yang sudah selesai seharusnya menolak permintaan kedua.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertDatabaseCount('activity_logs', 1);
    }

    public function test_completion_rejects_incomplete_future_and_invalid_periods(): void
    {
        $this->freezeTime();
        $manager = $this->manager();
        $this->openManagerPanelAs($manager);

        foreach ([null, today()->addDay()->toDateString(), today()->subDays(2)->toDateString()] as $endDate) {
            $program = $this->program($manager, [
                'starts_on' => today()->subDay()->toDateString(),
                'ends_on' => $endDate,
                'status' => 'active',
            ]);

            Livewire::test(ListPrograms::class)->assertTableActionHidden('complete', $program);

            try {
                app(CompleteProgram::class)->handle($manager, $program, 'Periode tidak sah.');
                $this->fail('Program dengan periode ini seharusnya belum dapat diselesaikan.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('ends_on', $exception->errors());
            }

            $this->assertSame('active', $program->fresh()->status);
        }

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_completion_requires_an_active_manager_and_valid_reason(): void
    {
        $this->freezeTime();
        $manager = $this->manager();
        $program = $this->program($manager, [
            'starts_on' => today()->subDays(3)->toDateString(),
            'ends_on' => today()->subDay()->toDateString(),
            'status' => 'active',
        ]);

        foreach ([
            User::factory()->create(['role' => UserRole::Manager, 'is_active' => false]),
            User::factory()->create(['role' => UserRole::FieldStaff, 'is_active' => true]),
        ] as $unauthorizedUser) {
            try {
                app(CompleteProgram::class)->handle($unauthorizedUser, $program, 'Tidak berwenang.');
                $this->fail('Pengguna tanpa hak penyelesaian seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->assertSame('active', $program->fresh()->status);
            }
        }

        foreach (['   ', str_repeat('a', 1001)] as $reason) {
            try {
                app(CompleteProgram::class)->handle($manager, $program, $reason);
                $this->fail('Alasan penyelesaian tidak sah seharusnya ditolak.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('reason', $exception->errors());
            }
        }

        $this->assertSame('active', $program->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_a_program_that_is_not_completed_cannot_be_archived(): void
    {
        $manager = $this->manager();
        $program = $this->program($manager, ['status' => 'active']);

        try {
            app(ArchiveProgram::class)->handle($manager, $program, 'Belum selesai.');

            $this->fail('Program aktif seharusnya tidak dapat diarsipkan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame('active', $program->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_archive_requires_a_reason_and_only_a_manager_can_archive(): void
    {
        $manager = $this->manager();
        $completedProgram = $this->program($manager, ['status' => 'completed']);

        try {
            app(ArchiveProgram::class)->handle($manager, $completedProgram, '  ');

            $this->fail('Alasan pengarsipan kosong seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reason', $exception->errors());
        }

        $fieldStaff = User::factory()->create([
            'role' => UserRole::FieldStaff,
            'is_active' => true,
        ]);

        try {
            app(ArchiveProgram::class)->handle($fieldStaff, $completedProgram, 'Tidak berwenang.');

            $this->fail('Petugas lapangan tidak boleh mengarsipkan program.');
        } catch (AuthorizationException) {
            $this->assertSame('completed', $completedProgram->fresh()->status);
        }

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_filament_exposes_only_the_transition_allowed_by_the_current_status(): void
    {
        $manager = $this->manager();
        $this->openManagerPanelAs($manager);
        $draft = $this->program($manager);
        $completed = $this->program($manager, [
            'name' => 'Program selesai',
            'status' => 'completed',
        ]);

        Livewire::test(ListPrograms::class)
            ->assertTableActionVisible('activate', $draft)
            ->assertTableActionHidden('archive', $draft)
            ->assertTableActionHidden('activate', $completed)
            ->assertTableActionVisible('archive', $completed)
            ->callTableAction('activate', $draft, data: [
                'reason' => 'Data program sudah diperiksa.',
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Program berhasil diaktifkan.');

        $this->assertSame('active', $draft->fresh()->status);

        Livewire::test(ListPrograms::class)
            ->callTableAction('archive', $completed, data: [
                'reason' => 'Program sudah selesai.',
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Program berhasil diarsipkan.');

        $this->assertSame('archived', $completed->fresh()->status);
    }

    public function test_manager_can_filter_programs_by_status(): void
    {
        $manager = $this->manager();
        $draft = $this->program($manager, ['name' => 'Program Draf']);
        $active = $this->program($manager, [
            'name' => 'Program Aktif',
            'status' => 'active',
        ]);
        $this->openManagerPanelAs($manager);

        Livewire::test(ListPrograms::class)
            ->assertCanSeeTableRecords([$draft, $active])
            ->filterTable('status', 'active')
            ->assertCanSeeTableRecords([$active])
            ->assertCanNotSeeTableRecords([$draft]);
    }

    private function manager(): User
    {
        return User::factory()->create([
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function program(User $creator, array $overrides = []): Program
    {
        return Program::query()->forceCreate(array_merge([
            'name' => 'Program Uji',
            'objective' => 'Memulihkan ruang hijau di lingkungan warga.',
            'starts_on' => '2026-11-01',
            'ends_on' => '2027-03-31',
            'status' => 'draft',
            'created_by' => $creator->getKey(),
        ], $overrides));
    }

    private function openManagerPanelAs(User $manager): void
    {
        $this->actingAs($manager);
        Filament::setCurrentPanel('app');
    }
}
