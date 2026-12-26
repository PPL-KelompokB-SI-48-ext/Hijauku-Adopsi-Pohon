<?php

namespace Tests\Feature;

use App\Actions\Adoptions\TerminateAdoptionAgreementAction;
use App\Enums\UserRole;
use App\Models\AdoptionAgreement;
use App\Models\AdoptionRequest;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
use App\Models\Tree;
use App\Models\TreeAdoptionAllocation;
use App\Models\TreeSpecies;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EndAdoptionAgreementTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_terminate_active_agreement_and_release_tree(): void
    {
        $agreement = $this->activeAgreement();
        $manager = User::factory()->create([
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);

        $result = app(TerminateAdoptionAgreementAction::class)->handle(
            $manager,
            $agreement,
            ['reason' => 'Pengadopsi tidak menjalankan kewajibannya.']
        );

        $this->assertSame('terminated', $result->status);

        $this->assertDatabaseHas('tree_adoption_allocations', [
            'agreement_id' => $agreement->id,
            'status' => 'released',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => AdoptionAgreement::class,
            'subject_id' => $agreement->id,
            'actor_id' => $manager->id,
            'action' => 'adoption_agreement.terminated',
            'from_status' => 'active',
            'to_status' => 'terminated',
        ]);
    }

    public function test_termination_does_not_release_a_different_trees_allocation(): void
    {
        $agreement = $this->activeAgreement(now()->addMonth()->toDateString());
        $manager = User::factory()->create(['role' => UserRole::Manager, 'is_active' => true]);
        $other = Tree::factory()->create();
        $allocation = TreeAdoptionAllocation::where('agreement_id', $agreement->id)->sole();
        $allocation->update(['tree_id' => $other->id]);

        try {
            app(TerminateAdoptionAgreementAction::class)->handle($manager, $agreement, ['reason' => 'Koreksi adopsi']);
            $this->fail('Alokasi pohon lain tidak boleh dilepas.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame('active', $agreement->refresh()->status);
        $this->assertSame('active', $allocation->refresh()->status);
        $this->assertFalse($agreement->activityLogs()->where('action', 'adoption_agreement.terminated')->exists());
    }

    public function test_citizen_cannot_terminate_agreement(): void
    {
        $agreement = $this->activeAgreement();
        $citizen = User::query()->findOrFail($agreement->adopter_id);

        try {
            app(TerminateAdoptionAgreementAction::class)->handle(
                $citizen,
                $agreement,
                ['reason' => 'Alasan pengujian penghentian.']
            );
        } catch (AuthorizationException) {
            $this->assertSame('active', $agreement->fresh()->status);

            return;
        }

        $this->fail('Warga tidak boleh menghentikan kesepakatan.');
    }

    public function test_termination_requires_a_reason(): void
    {
        $agreement = $this->activeAgreement();
        $manager = User::factory()->create([
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);

        try {
            app(TerminateAdoptionAgreementAction::class)->handle(
                $manager,
                $agreement,
                ['reason' => '   ']
            );
        } catch (ValidationException) {
            $this->assertSame('active', $agreement->fresh()->status);

            return;
        }

        $this->fail('Alasan penghentian wajib diisi.');
    }

    public function test_expired_agreement_is_completed_automatically(): void
    {
        $agreement = $this->activeAgreement('2026-11-18');

        $this->travelTo('2026-11-19 01:00:00');

        Artisan::call('adoptions:complete-expired');

        $this->assertSame('completed', $agreement->fresh()->status);

        $this->assertDatabaseHas('tree_adoption_allocations', [
            'agreement_id' => $agreement->id,
            'status' => 'released',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => AdoptionAgreement::class,
            'subject_id' => $agreement->id,
            'action' => 'adoption_agreement.completed',
            'from_status' => 'active',
            'to_status' => 'completed',
        ]);
    }

    public function test_expired_pending_agreement_is_completed_without_changing_other_reservations(): void
    {
        $this->travelTo('2026-11-19 01:00:00');

        $expired = $this->pendingAgreement('2026-11-18', 'EXPIRED');
        $endingToday = $this->pendingAgreement('2026-11-19', 'TODAY');
        $future = $this->pendingAgreement('2026-11-20', 'FUTURE');

        Artisan::call('adoptions:complete-expired');

        $this->assertSame('completed', $expired->fresh()->status);
        $this->assertDatabaseHas('tree_adoption_allocations', [
            'agreement_id' => $expired->id,
            'status' => 'released',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => AdoptionAgreement::class,
            'subject_id' => $expired->id,
            'action' => 'adoption_agreement.completed',
            'from_status' => 'awaiting_acceptance',
            'to_status' => 'completed',
        ]);

        foreach ([$endingToday, $future] as $untouchedAgreement) {
            $this->assertSame('awaiting_acceptance', $untouchedAgreement->fresh()->status);
            $this->assertDatabaseHas('tree_adoption_allocations', [
                'agreement_id' => $untouchedAgreement->id,
                'status' => 'awaiting_acceptance',
            ]);
            $this->assertDatabaseMissing('activity_logs', [
                'subject_type' => AdoptionAgreement::class,
                'subject_id' => $untouchedAgreement->id,
                'action' => 'adoption_agreement.completed',
            ]);
        }

        $this->assertSame(
            '1 kesepakatan berhasil diselesaikan.',
            trim(Artisan::output())
        );
    }

    private function pendingAgreement(string $endsOn, string $suffix): AdoptionAgreement
    {
        $agreement = $this->activeAgreement($endsOn, $suffix);

        $agreement->forceFill([
            'status' => 'awaiting_acceptance',
            'accepted_at' => null,
        ])->save();

        $agreement->allocation()->update(['status' => 'awaiting_acceptance']);

        return $agreement;
    }

    private function activeAgreement(
        string $endsOn = '2027-11-20',
        string $suffix = 'DEFAULT'
    ): AdoptionAgreement {
        $citizen = User::factory()->create([
            'role' => UserRole::Citizen,
            'is_active' => true,
        ]);

        $manager = User::factory()->create([
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);

        $program = Program::query()->create([
            'name' => 'Program Tes HAP-39 '.$suffix,
            'objective' => 'Pengujian penghentian adopsi.',
            'starts_on' => '2026-11-01',
            'ends_on' => '2027-11-01',
            'status' => 'active',
            'created_by' => $manager->id,
        ]);

        $site = Site::query()->create([
            'program_id' => $program->id,
            'name' => 'Lokasi Tes HAP-39 '.$suffix,
            'address' => 'Lokasi pengujian.',
        ]);

        $plot = Plot::query()->create([
            'site_id' => $site->id,
            'code' => 'PLOT-HAP39-'.$suffix,
            'capacity' => 10,
            'status' => 'open',
        ]);

        $species = TreeSpecies::query()->create([
            'name' => 'Pohon Tes HAP-39 '.$suffix,
            'care_notes' => 'Perawatan rutin.',
            'is_active' => true,
        ]);

        $tree = Tree::query()->create([
            'species_id' => $species->id,
            'plot_id' => $plot->id,
            'code' => 'TREE-HAP39-'.$suffix,
            'initial_condition' => 'healthy',
        ]);

        $request = AdoptionRequest::query()->create([
            'tree_id' => $tree->id,
            'requester_id' => $citizen->id,
            'reason' => 'Saya ingin merawat pohon.',
            'status' => 'approved',
        ]);

        $agreement = AdoptionAgreement::query()->create([
            'request_id' => $request->id,
            'tree_id' => $tree->id,
            'adopter_id' => $citizen->id,
            'terms' => 'Pengadopsi wajib merawat pohon.',
            'starts_on' => '2026-11-01',
            'ends_on' => $endsOn,
            'status' => 'active',
            'accepted_at' => now(),
        ]);

        TreeAdoptionAllocation::query()->create([
            'tree_id' => $tree->id,
            'request_id' => $request->id,
            'agreement_id' => $agreement->id,
            'status' => 'active',
            'reserved_at' => now(),
        ]);

        return $agreement;
    }
}
