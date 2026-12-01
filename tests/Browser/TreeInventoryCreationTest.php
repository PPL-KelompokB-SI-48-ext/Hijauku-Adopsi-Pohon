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
        $species = TreeSpecies::factory()->create([
            'name' => 'Dusk Inventory '.Str::upper(Str::random(6)),
        ]);
        $plot = Plot::factory()->create([
            'code' => 'DUSK-'.Str::upper(Str::random(6)),
            'capacity' => 10,
            'status' => 'open',
        ]);
        $speciesName = $species->name;
        $speciesOption = '.fi-fo-select:has(button[id="form.species_id"]) [role="option"][data-value="'.$species->getKey().'"]';
        $plotCode = $plot->code;
        $plotOption = '.fi-fo-select:has(button[id="form.plot_id"]) [role="option"][data-value="'.$plot->getKey().'"]';

        $this->browse(function (Browser $browser) use (
            $treeCode,
            $speciesName,
            $speciesOption,
            $plotCode,
            $plotOption,
        ): void {
            $speciesButton = 'button[id="form.species_id"]';
            $plotButton = 'button[id="form.plot_id"]';
            $speciesButtonJs = json_encode($speciesButton, JSON_THROW_ON_ERROR);
            $plotButtonJs = json_encode($plotButton, JSON_THROW_ON_ERROR);
            $speciesNameJs = json_encode($speciesName, JSON_THROW_ON_ERROR);
            $plotCodeJs = json_encode($plotCode, JSON_THROW_ON_ERROR);

            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/login')
                ->type('input[type="email"]', 'petugas@hijauku.test')
                ->type('input[type="password"]', (string) env('DEMO_PASSWORD', 'demo-hijauku'))
                ->click('form button[type="submit"]')
                ->waitForLocation('/petugas')
                ->visit('/petugas/trees/create')
                ->waitForLocation('/petugas/trees/create')
                ->waitFor($speciesButton, 15)

                // Pilih jenis pohon
                ->click($speciesButton)
                ->waitUntil(
                    "document.querySelector({$speciesButtonJs})?.getAttribute('aria-expanded') === 'true'",
                    10
                )
                ->waitFor($speciesOption, 10)
                ->click($speciesOption)
                ->waitUntil(
                    "document.querySelector({$speciesButtonJs})?.innerText.includes({$speciesNameJs})",
                    10
                )

                // Pilih petak tanam
                ->click($plotButton)
                ->waitUntil(
                    "document.querySelector({$plotButtonJs})?.getAttribute('aria-expanded') === 'true'",
                    10
                )
                ->waitFor($plotOption, 10)
                ->assertSee($plotCode)
                ->click($plotOption)
                ->waitUntil(
                    "document.querySelector({$plotButtonJs})?.innerText.includes({$plotCodeJs})",
                    10
                )

                // Isi kode pohon
                ->type('input[wire\\:model="data.code"]', $treeCode)

                // Simpan pohon
                ->press('Simpan Pohon')
                ->waitForLocation('/petugas/trees', 15)
                ->waitFor('.fi-ta-search-field input', 10)
                ->type('.fi-ta-search-field input', $treeCode)
                ->waitForText($treeCode, 10)
                ->assertSee($treeCode);
        });
    }
}
