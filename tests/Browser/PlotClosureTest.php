<?php

namespace Tests\Browser;

use App\Models\Plot;
use App\Models\Tree;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PlotClosureTest extends DuskTestCase
{
    public function test_manager_closes_an_occupied_plot_and_staff_only_sees_open_planting_options(): void
    {
        $plot = Plot::factory()->create(['code' => 'CLOSE-'.Str::upper(Str::random(6)), 'capacity' => 4]);
        $openPlot = Plot::factory()->create(['code' => 'OPEN-'.Str::upper(Str::random(6)), 'capacity' => 4]);
        $tree = Tree::factory()->create(['plot_id' => $plot->id]);
        $reason = 'Petak ditutup untuk pemulihan tanah.';

        $this->browse(function (Browser $manager, Browser $staff) use ($plot, $openPlot, $reason): void {
            $manager->visit('/login')
                ->waitFor('input[type="email"]', 15)
                ->assertPathIs('/login')
                ->type('input[type="email"]', 'pengelola@hijauku.test')
                ->type('input[type="password"]', (string) env('DEMO_PASSWORD', 'demo-hijauku'))
                ->click('form button[type="submit"]')
                ->waitForLocation('/app')
                ->visit('/app/plots?search='.$plot->code)
                ->waitForText($plot->code, 15)
                ->press('Tutup Petak')
                ->waitForText('Tutup petak '.$plot->code, 15)
                ->press('Ya, Tutup Petak')
                ->assertVisible('.fi-modal-open textarea[required]:invalid')
                ->type('.fi-modal-open textarea', $reason)
                ->press('Ya, Tutup Petak')
                ->waitForText('Ditutup', 15)
                ->assertDontSee('Tutup Petak');

            $staff->visit('/login')
                ->waitFor('input[type="email"]', 15)
                ->assertPathIs('/login')
                ->type('input[type="email"]', 'petugas@hijauku.test')
                ->type('input[type="password"]', (string) env('DEMO_PASSWORD', 'demo-hijauku'))
                ->click('form button[type="submit"]')
                ->waitForLocation('/petugas');

            foreach (['/petugas/trees/create', '/petugas/planting-batches/create'] as $path) {
                $staff->visit($path)
                    ->waitFor('button[id="form.plot_id"]', 15)
                    ->click('button[id="form.plot_id"]')
                    ->waitForText($openPlot->code, 15)
                    ->assertDontSee($plot->code);
            }
        });

        $this->assertSame('closed', $plot->refresh()->status);
        $this->assertSame($plot->id, $tree->refresh()->plot_id);
        $this->assertSame($reason, $plot->activityLogs()->sole()->metadata['reason']);
    }
}
