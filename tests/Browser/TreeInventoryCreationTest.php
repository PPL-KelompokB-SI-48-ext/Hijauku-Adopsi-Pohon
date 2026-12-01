<?php

namespace Tests\Browser;

use App\Models\Plot;
use App\Models\TreeSpecies;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TreeInventoryCreationTest extends DuskTestCase
{
    public function test_field_staff_can_record_new_tree_in_inventory_from_panel(): void
    {
        $treeCode = 'PHN-BRW-'.Str::upper(Str::random(6));
        TreeSpecies::factory()->create([
            'name' => 'Dusk Inventory '.Str::upper(Str::random(6)),
        ]);
        Plot::factory()->create([
            'code' => 'DUSK-'.Str::upper(Str::random(6)),
            'capacity' => 10,
            'status' => 'open',
        ]);

        $this->browse(function (Browser $browser) use ($treeCode): void {
            $browser->visit('/login')
                ->type('input[type="email"]', 'petugas@hijauku.test')
                ->type('input[type="password"]', (string) env('DEMO_PASSWORD', 'demo-hijauku'))
                ->click('form button[type="submit"]')
                ->waitForLocation('/petugas')
                ->visit('/petugas/trees/create')
                ->waitForLocation('/petugas/trees/create')

                // Pilih jenis pohon
                ->click('button[id="form.species_id"]')
                ->waitFor('[role="option"]')
                ->click('[role="option"]')

                // Pilih petak tanam
                ->click('button[id="form.plot_id"]')
                ->waitFor('[role="option"]')
                ->click('[role="option"]')

                // Isi kode pohon
                ->type('input[wire\\:model="data.code"]', $treeCode)

                // Simpan pohon
                ->press('Simpan Pohon')
                ->waitForLocation('/petugas/trees', 15)
                ->waitForText($treeCode)
                ->assertSee($treeCode);
        });
    }
}
