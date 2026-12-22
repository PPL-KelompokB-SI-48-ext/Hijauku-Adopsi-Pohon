<?php

namespace Tests\Browser;

use App\Models\CarePlan;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CarePlanTableControlsTest extends DuskTestCase
{
    public function test_manager_can_page_search_and_reset_the_care_plan_table(): void
    {
        $manager = User::query()->where('email', 'pengelola@hijauku.test')->firstOrFail();
        $tree = Tree::query()->where('code', 'POHON-DEMO-001')->firstOrFail();
        $prefix = 'RNC'.Str::upper(Str::random(8));
        $ids = [];

        try {
            foreach (range(1, 21) as $counter) {
                $ids[] = CarePlan::query()->create([
                    'tree_id' => $tree->id,
                    'planned_on' => now()->addYears(2)->addDays($counter)->toDateString(),
                    'action' => $prefix.sprintf('%02d', $counter),
                    'priority' => 'normal',
                    'status' => $counter === 21 ? 'draft' : 'published',
                ])->getKey();
            }

            $this->browse(function (Browser $browser) use ($manager, $prefix): void {
                $browser->resize(1440, 900)
                    ->loginAs($manager)
                    ->visit('/app/care-plans')
                    ->waitForText($prefix.'21')
                    ->assertSee($prefix.'02')
                    ->assertDontSee($prefix.'01');

                // Menu baris pertama menutupi kolom aksi baris berikutnya.
                $browser->click('tbody tr:first-child .fi-dropdown-trigger button')
                    ->waitForText('Hapus Draf')
                    ->press('Hapus Draf')
                    ->waitForText('Hapus Draf Rencana Perawatan')
                    ->visit('/app/care-plans')
                    ->waitForText($prefix.'21');

                $browser->click('.fi-pagination li[rel="next"] button')
                    ->waitForText($prefix.'01')
                    ->assertDontSee($prefix.'21')
                    ->select('.fi-pagination-records-per-page-select:not(.fi-compact) select', '50')
                    ->waitForText($prefix.'21')
                    ->assertSee($prefix.'01')
                    ->type('.fi-ta-search-field input', $prefix.'10')
                    ->waitUsing(10, 0.2, fn (): bool => ! str_contains($browser->text('table'), $prefix.'21'))
                    ->assertSee($prefix.'10')
                    ->assertDontSee($prefix.'01')
                    ->press('Atur Ulang')
                    ->waitForText($prefix.'21')
                    ->resize(390, 844)
                    ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true);
            });
        } finally {
            CarePlan::query()->whereKey($ids)->delete();
        }
    }
}
