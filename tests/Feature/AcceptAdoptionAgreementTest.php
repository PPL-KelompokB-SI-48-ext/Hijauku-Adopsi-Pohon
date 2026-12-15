<?php

namespace Tests\Feature;

use App\Actions\Adoptions\AcceptAdoptionAgreementAction;
use App\Actions\Adoptions\CreateAdoptionAgreementAction;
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
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AcceptAdoptionAgreementTest extends TestCase
{
    use RefreshDatabase;

    public function test_citizen_can_accept_their_own_agreement(): void
    {
        $this->travelTo('2026-11-20 12:00:00');

        $agreement = $this->agreement('2026-11-01', '2026-11-20');
        $citizen = User::query()->findOrFail($agreement->adopter_id);
        $allocation = $agreement->allocation()->firstOrFail();
        $reservedAt = $allocation->reserved_at?->toDateTimeString();

        $this->assertSame('awaiting_acceptance', $allocation->status);
        $this->assertNotNull($reservedAt);

        $accepted = app(AcceptAdoptionAgreementAction::class)
            ->handle($citizen, $agreement);

        $this->assertSame('active', $accepted->status);
        $this->assertNotNull($accepted->accepted_at);

        $this->assertDatabaseHas('tree_adoption_allocations', [
            'id' => $allocation->id,
            'tree_id' => $agreement->tree_id,
            'request_id' => $agreement->request_id,
            'agreement_id' => $agreement->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseCount('tree_adoption_allocations', 1);

        $updatedAllocation = TreeAdoptionAllocation::query()->findOrFail($allocation->id);

        $this->assertSame(
            $reservedAt,
            $updatedAllocation->reserved_at?->toDateTimeString()
        );

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $citizen->id,
            'action' => 'adoption_agreement.accepted',
            'from_status' => 'awaiting_acceptance',
            'to_status' => 'active',
        ]);
    }

    public function test_citizen_cannot_accept_an_expired_agreement(): void
    {
        $this->travelTo('2026-11-20 12:00:00');

        $agreement = $this->agreement('2026-11-01', '2026-11-19');
        $citizen = User::query()->findOrFail($agreement->adopter_id);

        try {
            app(AcceptAdoptionAgreementAction::class)->handle($citizen, $agreement);
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Masa kesepakatan telah berakhir dan tidak dapat diterima.'],
                $exception->errors()['agreement']
            );

            $this->assertSame('awaiting_acceptance', $agreement->fresh()->status);
            $this->assertNull($agreement->fresh()->accepted_at);
            $this->assertDatabaseHas('tree_adoption_allocations', [
                'agreement_id' => $agreement->id,
                'status' => 'awaiting_acceptance',
            ]);
            $this->assertDatabaseMissing('activity_logs', [
                'subject_type' => AdoptionAgreement::class,
                'subject_id' => $agreement->id,
                'action' => 'adoption_agreement.accepted',
            ]);

            return;
        }

        $this->fail('Kesepakatan yang periodenya telah berakhir tidak boleh diterima.');
    }

    public function test_citizen_cannot_accept_an_agreement_before_its_start_date(): void
    {
        $this->travelTo('2026-11-20 12:00:00');

        $agreement = $this->agreement('2026-11-21', '2027-11-20');
        $citizen = User::query()->findOrFail($agreement->adopter_id);

        try {
            app(AcceptAdoptionAgreementAction::class)->handle($citizen, $agreement);
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Periode kesepakatan belum dimulai dan belum dapat diterima.'],
                $exception->errors()['agreement']
            );

            $this->assertSame('awaiting_acceptance', $agreement->fresh()->status);
            $this->assertNull($agreement->fresh()->accepted_at);
            $this->assertDatabaseHas('tree_adoption_allocations', [
                'agreement_id' => $agreement->id,
                'status' => 'awaiting_acceptance',
            ]);

            return;
        }

        $this->fail('Kesepakatan yang periodenya belum dimulai tidak boleh diterima.');
    }

    public function test_other_citizen_cannot_accept_the_agreement(): void
    {
        $agreement = $this->agreement();

        $otherCitizen = User::factory()->create([
            'role' => UserRole::Citizen,
            'is_active' => true,
        ]);

        $this->assertAuthorizationDenied($otherCitizen, $agreement);

        $this->assertSame(
            'awaiting_acceptance',
            $agreement->fresh()->status
        );

        $this->assertDatabaseCount('tree_adoption_allocations', 1);

        $this->assertDatabaseHas('tree_adoption_allocations', [
            'agreement_id' => $agreement->id,
            'status' => 'awaiting_acceptance',
        ]);
    }

    public function test_manager_cannot_accept_citizen_agreement(): void
    {
        $agreement = $this->agreement();

        $manager = User::factory()->create([
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);

        $this->assertAuthorizationDenied($manager, $agreement);

        $this->assertDatabaseCount('tree_adoption_allocations', 1);

        $this->assertDatabaseHas('tree_adoption_allocations', [
            'agreement_id' => $agreement->id,
            'status' => 'awaiting_acceptance',
        ]);
    }

    public function test_agreement_cannot_be_accepted_twice(): void
    {
        $this->travelTo('2026-11-20 12:00:00');

        $agreement = $this->agreement();
        $citizen = User::query()->findOrFail($agreement->adopter_id);

        app(AcceptAdoptionAgreementAction::class)->handle(
            $citizen,
            $agreement
        );

        $this->assertAuthorizationDenied($citizen, $agreement->fresh());

        $this->assertDatabaseCount('tree_adoption_allocations', 1);
    }

    public function test_tree_with_pending_reservation_cannot_have_another_agreement(): void
    {
        $firstAgreement = $this->agreement();

        $secondCitizen = User::factory()->create([
            'role' => UserRole::Citizen,
            'is_active' => true,
        ]);

        $secondRequest = AdoptionRequest::query()->create([
            'tree_id' => $firstAgreement->tree_id,
            'requester_id' => $secondCitizen->id,
            'reason' => 'Saya ingin merawat pohon.',
            'status' => 'approved',
        ]);

        $manager = User::factory()->create([
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);

        try {
            app(CreateAdoptionAgreementAction::class)->handle($manager, [
                'request_id' => $secondRequest->id,
                'starts_on' => '2026-11-20',
                'ends_on' => '2027-11-20',
                'terms' => 'Pengadopsi wajib merawat pohon secara rutin.',
            ]);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('request_id', $exception->errors());
            $this->assertDatabaseCount('adoption_agreements', 1);
            $this->assertDatabaseCount('tree_adoption_allocations', 1);

            return;
        }

        $this->fail('Pohon yang sedang direservasi tidak boleh dibuatkan kesepakatan kedua.');
    }

    private function assertAuthorizationDenied(
        User $actor,
        AdoptionAgreement $agreement
    ): void {
        try {
            app(AcceptAdoptionAgreementAction::class)
                ->handle($actor, $agreement);
        } catch (AuthorizationException) {
            return;
        }

        $this->fail('Pengguna tersebut seharusnya tidak memiliki akses.');
    }

    private function assertValidationError(
        User $actor,
        AdoptionAgreement $agreement
    ): void {
        try {
            app(AcceptAdoptionAgreementAction::class)
                ->handle($actor, $agreement);
        } catch (ValidationException) {
            return;
        }

        $this->fail('Penerimaan kesepakatan seharusnya ditolak.');
    }

    private function agreement(
        string $startsOn = '2026-11-20',
        string $endsOn = '2027-11-20'
    ): AdoptionAgreement {
        $citizen = User::factory()->create([
            'role' => UserRole::Citizen,
            'is_active' => true,
        ]);

        $request = AdoptionRequest::query()->create([
            'tree_id' => $this->tree()->id,
            'requester_id' => $citizen->id,
            'reason' => 'Saya ingin membantu merawat pohon.',
            'status' => 'approved',
        ]);

        return $this->createAgreement($request, $startsOn, $endsOn);
    }

    private function createAgreement(
        AdoptionRequest $request,
        string $startsOn,
        string $endsOn
    ): AdoptionAgreement {
        $agreement = AdoptionAgreement::query()->create([
            'request_id' => $request->id,
            'tree_id' => $request->tree_id,
            'adopter_id' => $request->requester_id,
            'terms' => 'Pengadopsi wajib merawat pohon secara rutin.',
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'status' => 'awaiting_acceptance',
        ]);

        TreeAdoptionAllocation::query()->create([
            'tree_id' => $request->tree_id,
            'request_id' => $request->id,
            'agreement_id' => $agreement->id,
            'status' => 'awaiting_acceptance',
            'reserved_at' => now(),
        ]);

        return $agreement;
    }

    private function tree(): Tree
    {
        $manager = User::factory()->create([
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);

        $program = Program::query()->create([
            'name' => 'Program Tes Adopsi',
            'objective' => 'Pengujian penerimaan adopsi.',
            'starts_on' => '2026-11-01',
            'ends_on' => '2027-11-01',
            'status' => 'active',
            'created_by' => $manager->id,
        ]);

        $site = Site::query()->create([
            'program_id' => $program->id,
            'name' => 'Lokasi Tes',
            'address' => 'Lokasi pengujian.',
        ]);

        $plot = Plot::query()->create([
            'site_id' => $site->id,
            'code' => 'PLOT-TEST',
            'capacity' => 10,
            'status' => 'open',
        ]);

        $species = TreeSpecies::query()->create([
            'name' => 'Pohon Tes',
            'care_notes' => 'Perawatan rutin.',
            'is_active' => true,
        ]);

        return Tree::query()->create([
            'species_id' => $species->id,
            'plot_id' => $plot->id,
            'code' => 'TREE-TEST',
            'initial_condition' => 'healthy',
        ]);
    }
}
