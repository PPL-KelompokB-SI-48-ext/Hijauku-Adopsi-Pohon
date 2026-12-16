<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Citizen\Resources\AdoptionRequests\Pages\CreateAdoptionRequest;
use App\Filament\Citizen\Resources\Trees\Pages\ListTrees;
use App\Models\AdoptionAgreement;
use App\Models\AdoptionRequest;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
use App\Models\Tree;
use App\Models\TreeAdoptionAllocation;
use App\Models\TreeSpecies;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class TreeAdoptionCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function citizen(): User
    {
        return User::factory()->create([
            'role' => UserRole::Citizen,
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

    private function manager(): User
    {
        return User::factory()->create([
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);
    }

    private function createAllocation(Tree $tree, User $requester, string $status): TreeAdoptionAllocation
    {
        $request = AdoptionRequest::create([
            'tree_id' => $tree->getKey(),
            'requester_id' => $requester->getKey(),
            'reason' => 'Ingin merawat pohon ini.',
            'status' => 'approved',
        ]);

        $agreement = AdoptionAgreement::create([
            'request_id' => $request->getKey(),
            'tree_id' => $tree->getKey(),
            'adopter_id' => $requester->getKey(),
            'terms' => 'Komitmen perawatan berkala.',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addYear()->toDateString(),
            'status' => $status === 'active' ? 'active' : 'awaiting_acceptance',
        ]);

        return TreeAdoptionAllocation::create([
            'tree_id' => $tree->getKey(),
            'request_id' => $request->getKey(),
            'agreement_id' => $agreement->getKey(),
            'status' => $status,
            'reserved_at' => now(),
        ]);
    }

    public function test_catalog_shows_only_available_trees_and_hides_allocated_trees(): void
    {
        $citizen = $this->citizen();
        $otherCitizen = $this->citizen();

        $species = TreeSpecies::factory()->create(['name' => 'Trembesi Katalog', 'is_active' => true]);
        $plot = Plot::factory()->create();

        $availableTree = Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => 'KAT-AVAIL-01',
        ]);

        $releasedTree = Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => 'KAT-REL-01',
        ]);
        $this->createAllocation($releasedTree, $otherCitizen, TreeAdoptionAllocation::RELEASED_STATUS);

        $awaitingTree = Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => 'KAT-WAIT-01',
        ]);
        $this->createAllocation($awaitingTree, $otherCitizen, 'awaiting_acceptance');

        $activeTree = Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => 'KAT-ACTV-01',
        ]);
        $this->createAllocation($activeTree, $otherCitizen, 'active');

        $plot->site->program()->update(['status' => 'active']);
        $this->get('/')->assertOk()->assertSee('Trembesi Katalog')
            ->assertSee('2 pohon')->assertDontSee('KAT-ACTV-01')->assertDontSee('KAT-WAIT-01');

        $this->actingAs($citizen);
        Filament::setCurrentPanel('warga');

        Livewire::test(ListTrees::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$availableTree, $releasedTree])
            ->assertCanNotSeeTableRecords([$awaitingTree, $activeTree]);
    }

    public function test_catalog_filters_trees_by_location_and_species(): void
    {
        $citizen = $this->citizen();
        $program = Program::factory()->create(['status' => 'active']);

        $siteBandung = Site::factory()->create(['program_id' => $program->getKey(), 'name' => 'Lokasi Bandung']);
        $siteBogor = Site::factory()->create(['program_id' => $program->getKey(), 'name' => 'Lokasi Bogor']);

        $plotBandung = Plot::factory()->create(['site_id' => $siteBandung->getKey()]);
        $plotBogor = Plot::factory()->create(['site_id' => $siteBogor->getKey()]);

        $mahoni = TreeSpecies::factory()->create(['name' => 'Mahoni Filter', 'is_active' => true]);
        $trembesi = TreeSpecies::factory()->create(['name' => 'Trembesi Filter', 'is_active' => true]);

        $treeBandungMahoni = Tree::factory()->create([
            'species_id' => $mahoni->getKey(),
            'plot_id' => $plotBandung->getKey(),
            'code' => 'FLT-BDG-MHN',
        ]);
        $treeBandungTrembesi = Tree::factory()->create([
            'species_id' => $trembesi->getKey(),
            'plot_id' => $plotBandung->getKey(),
            'code' => 'FLT-BDG-TRM',
        ]);
        $treeBogorMahoni = Tree::factory()->create([
            'species_id' => $mahoni->getKey(),
            'plot_id' => $plotBogor->getKey(),
            'code' => 'FLT-BGR-MHN',
        ]);

        $this->actingAs($citizen);
        Filament::setCurrentPanel('warga');

        // Filter lokasi Bandung
        Livewire::test(ListTrees::class)
            ->filterTable('site_id', $siteBandung->getKey())
            ->assertCanSeeTableRecords([$treeBandungMahoni, $treeBandungTrembesi])
            ->assertCanNotSeeTableRecords([$treeBogorMahoni]);

        // Filter jenis Mahoni
        Livewire::test(ListTrees::class)
            ->filterTable('species_id', $mahoni->getKey())
            ->assertCanSeeTableRecords([$treeBandungMahoni, $treeBogorMahoni])
            ->assertCanNotSeeTableRecords([$treeBandungTrembesi]);

        // Kombinasi filter lokasi Bandung + jenis Mahoni
        Livewire::test(ListTrees::class)
            ->filterTable('site_id', $siteBandung->getKey())
            ->filterTable('species_id', $mahoni->getKey())
            ->assertCanSeeTableRecords([$treeBandungMahoni])
            ->assertCanNotSeeTableRecords([$treeBandungTrembesi, $treeBogorMahoni]);
    }

    public function test_tree_policy_allows_citizen_to_view_only_available_trees(): void
    {
        $citizen = $this->citizen();
        $otherCitizen = $this->citizen();

        $availableTree = Tree::factory()->create(['code' => 'POL-AVAIL']);
        $awaitingTree = Tree::factory()->create(['code' => 'POL-WAIT']);
        $activeTree = Tree::factory()->create(['code' => 'POL-ACTV']);

        $this->createAllocation($awaitingTree, $otherCitizen, 'awaiting_acceptance');
        $this->createAllocation($activeTree, $otherCitizen, 'active');

        $this->assertTrue(Gate::forUser($citizen)->allows('viewAny', Tree::class));
        $this->assertTrue(Gate::forUser($citizen)->allows('view', $availableTree));
        $this->assertFalse(Gate::forUser($citizen)->allows('view', $awaitingTree));
        $this->assertFalse(Gate::forUser($citizen)->allows('view', $activeTree));
        $this->assertFalse(Gate::forUser($citizen)->allows('create', Tree::class));
    }

    public function test_non_citizen_roles_cannot_access_citizen_tree_catalog(): void
    {
        $this->actingAs($this->fieldStaff());
        $staffResponse = $this->get('/warga/trees');
        $this->assertTrue(in_array($staffResponse->status(), [403, 302]));

        $this->actingAs($this->manager());
        $managerResponse = $this->get('/warga/trees');
        $this->assertTrue(in_array($managerResponse->status(), [403, 302]));
    }

    public function test_adopt_action_preselects_eligible_tree_and_ignores_ineligible_trees(): void
    {
        $citizen = $this->citizen();
        $otherCitizen = $this->citizen();

        $treeA = Tree::factory()->create(['code' => 'PRE-A-01']);
        $treeB = Tree::factory()->create(['code' => 'PRE-B-02']);
        $allocatedTree = Tree::factory()->create(['code' => 'PRE-C-03']);
        $this->createAllocation($allocatedTree, $otherCitizen, 'active');

        $alreadyRequestedTree = Tree::factory()->create(['code' => 'PRE-D-04']);
        AdoptionRequest::create([
            'tree_id' => $alreadyRequestedTree->getKey(),
            'requester_id' => $citizen->getKey(),
            'reason' => 'Sudah diajukan sebelumnya.',
            'status' => 'submitted',
        ]);

        $this->actingAs($citizen);
        Filament::setCurrentPanel('warga');

        Livewire::test(ListTrees::class)
            ->assertTableActionHasUrl(
                'adopt',
                route('filament.warga.resources.adoption-requests.create', ['tree_id' => $treeB->getKey()]),
                $treeB
            );

        Livewire::withQueryParams(['tree_id' => $treeB->getKey()])
            ->test(CreateAdoptionRequest::class)
            ->assertSuccessful()
            ->assertFormSet(['tree_id' => $treeB->getKey()]);

        Livewire::withQueryParams(['tree_id' => $allocatedTree->getKey()])
            ->test(CreateAdoptionRequest::class)
            ->assertSuccessful()
            ->assertFormSet(['tree_id' => null]);

        Livewire::withQueryParams(['tree_id' => $alreadyRequestedTree->getKey()])
            ->test(CreateAdoptionRequest::class)
            ->assertSuccessful()
            ->assertFormSet(['tree_id' => null]);
    }
}

