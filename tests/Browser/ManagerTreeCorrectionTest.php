<?php

namespace Tests\Browser;

use App\Enums\TreeCondition;
use App\Models\Plot;
use App\Models\Tree;
use App\Models\TreeSpecies;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ManagerTreeCorrectionTest extends DuskTestCase
{
    public function test_manager_can_correct_tree_with_reason_and_view_history_in_panel(): void
    {
        $species = TreeSpecies::factory()->create(['is_active' => true]);
        $plot = Plot::factory()->create(['capacity' => 10, 'status' => 'open']);
        $treeCode = 'MGR-KOR-'.Str::upper(Str::random(5));
        $reason = 'Penyesuaian kondisi awal hasil audit lapangan.';

        $tree = Tree::factory()->create([
            'species_id' => $species->getKey(),
            'plot_id' => $plot->getKey(),
            'code' => $treeCode,
            'initial_condition' => TreeCondition::Baik->value,
        ]);

        $this->browse(function (Browser $browser) use ($tree, $treeCode, $reason): void {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/login')
                ->type('input[type="email"]', 'pengelola@hijauku.test')
                ->type('input[type="password"]', (string) env('DEMO_PASSWORD', 'demo-hijauku'))
                ->click('form button[type="submit"]')
                ->waitForLocation('/app')
                ->visit("/app/trees/{$tree->getKey()}/edit")
                ->waitForLocation("/app/trees/{$tree->getKey()}/edit")
                ->type('textarea[wire\\:model="data.reason"]', $reason)
                ->select('select[wire\\:model="data.initial_condition"]', TreeCondition::SangatBaik->value)
                ->press('Simpan Perubahan')
                ->waitForLocation('/app/trees', 15)
                ->waitFor('.fi-ta-search-field input', 10)
                ->type('.fi-ta-search-field input', $treeCode)
                ->waitUntil(
                    "document.querySelectorAll('tbody tr').length === 1 && document.querySelector('tbody tr')?.innerText.includes('{$treeCode}')",
                    10
                )
                ->assertSee('Sangat Baik')
                ->press('Riwayat')
                ->waitForText($reason, 10)
                ->assertSee('Pengelola Demo')
                ->assertSee($reason);
        });
    }
}
