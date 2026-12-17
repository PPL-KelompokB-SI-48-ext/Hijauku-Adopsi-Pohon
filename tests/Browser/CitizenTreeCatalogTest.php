<?php

namespace Tests\Browser;

use App\Models\AdoptionAgreement;
use App\Models\AdoptionRequest;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
use App\Models\Tree;
use App\Models\TreeAdoptionAllocation;
use App\Models\TreeSpecies;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CitizenTreeCatalogTest extends DuskTestCase
{
    public function test_citizen_can_browse_available_trees_and_allocated_trees_are_hidden(): void
    {
        $warga = User::where('email', 'warga@hijauku.test')->firstOrFail();
        $program = Program::factory()->create(['status' => 'active']);
        $site = Site::factory()->create([
            'program_id' => $program->getKey(),
            'name' => 'Lokasi Katalog '.Str::upper(Str::random(5)),
        ]);
        $plot = Plot::factory()->create([
            'site_id' => $site->getKey(),
            'code' => 'CAT-'.Str::upper(Str::random(5)),
            'capacity' => 10,
            'status' => 'open',
        ]);
        $species = TreeSpecies::factory()->create([
            'name' => 'Jenis Katalog '.Str::upper(Str::random(5)),
            'is_active' => true,
        ]);

        $availableCode = 'CAT-AVAIL-'.Str::upper(Str::random(5));
        $activeCode = 'CAT-ACTV-'.Str::upper(Str::random(5));

        Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => $availableCode,
        ]);

        $activeTree = Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => $activeCode,
        ]);

        $request = AdoptionRequest::create([
            'tree_id' => $activeTree->getKey(),
            'requester_id' => $warga->getKey(),
            'reason' => 'Uji alokasi aktif.',
            'status' => 'approved',
        ]);

        $agreement = AdoptionAgreement::create([
            'request_id' => $request->getKey(),
            'tree_id' => $activeTree->getKey(),
            'adopter_id' => $warga->getKey(),
            'terms' => 'Komitmen perawatan.',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addYear()->toDateString(),
            'status' => 'active',
        ]);

        TreeAdoptionAllocation::create([
            'tree_id' => $activeTree->getKey(),
            'request_id' => $request->getKey(),
            'agreement_id' => $agreement->getKey(),
            'status' => 'active',
            'reserved_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($availableCode, $activeCode): void {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/login')
                ->type('input[type="email"]', 'warga@hijauku.test')
                ->type('input[type="password"]', (string) env('DEMO_PASSWORD', 'demo-hijauku'))
                ->click('form button[type="submit"]')
                ->waitForLocation('/warga')
                ->visit('/warga/trees')
                ->waitForLocation('/warga/trees')
                ->waitFor('.fi-ta-search-field input', 10)
                ->type('.fi-ta-search-field input', $availableCode)
                ->waitForText($availableCode, 10)
                ->assertSee($availableCode)
                ->assertSee('Tersedia')
                ->type('.fi-ta-search-field input', $activeCode)
                ->waitForText('Belum ada pohon tersedia untuk diadopsi', 10)
                ->assertDontSeeIn('.fi-ta-content-ctn', $activeCode);
        });
    }

    public function test_clicking_adopt_action_on_tree_b_preselects_tree_b_on_adoption_form(): void
    {
        $program = Program::factory()->create(['status' => 'active']);
        $site = Site::factory()->create([
            'program_id' => $program->getKey(),
            'name' => 'Lokasi Adopsi '.Str::upper(Str::random(5)),
        ]);
        $plot = Plot::factory()->create([
            'site_id' => $site->getKey(),
            'code' => 'ADP-'.Str::upper(Str::random(5)),
            'capacity' => 10,
            'status' => 'open',
        ]);
        $species = TreeSpecies::factory()->create([
            'name' => 'Jenis Adopsi '.Str::upper(Str::random(5)),
            'is_active' => true,
        ]);

        $treeACode = 'CAT-A-'.Str::upper(Str::random(5));
        $treeBCode = 'CAT-B-'.Str::upper(Str::random(5));

        Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => $treeACode,
        ]);

        $treeB = Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => $treeBCode,
        ]);

        $this->browse(function (Browser $browser) use ($treeB, $treeBCode): void {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/login')
                ->type('input[type="email"]', 'warga@hijauku.test')
                ->type('input[type="password"]', (string) env('DEMO_PASSWORD', 'demo-hijauku'))
                ->click('form button[type="submit"]')
                ->waitForLocation('/warga')
                ->visit('/warga/trees')
                ->waitForLocation('/warga/trees')
                ->waitFor('.fi-ta-search-field input', 10)
                ->type('.fi-ta-search-field input', $treeBCode)
                ->waitUntil(
                    "document.querySelectorAll('tbody tr').length === 1 && document.querySelector('tbody tr')?.innerText.includes('{$treeBCode}')",
                    10
                )
                ->clickLink('Ajukan Adopsi')
                ->waitForLocation('/warga/adoption-requests/create', 15)
                ->assertQueryStringHas('tree_id', (string) $treeB->getKey())
                ->waitFor('button[id="form.tree_id"]', 10)
                ->assertSeeIn('button[id="form.tree_id"]', $treeBCode);
        });
    }
}
