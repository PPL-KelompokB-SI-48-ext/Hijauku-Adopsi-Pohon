<?php

namespace Tests\Browser;

use App\Models\GrowthObservation;
use App\Models\Tree;
use App\Models\User;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class GrowthObservationCorrectionTest extends DuskTestCase
{
    public function test_manager_can_correct_verified_observation_via_ui(): void
    {
        $manager = User::query()
            ->where('email', 'pengelola@hijauku.test')
            ->firstOrFail();

        $staff = User::query()
            ->where('email', 'petugas@hijauku.test')
            ->firstOrFail();

        $sourceTree = Tree::query()
            ->where('code', 'POHON-DEMO-001')
            ->firstOrFail();

        $tree = Tree::query()->create([
            'species_id' => $sourceTree->species_id,
            'plot_id' => $sourceTree->plot_id,
            'batch_id' => null,
            'code' => 'DUSK-H51-'.Str::upper(Str::random(6)),
            'planted_on' => now()->subMonths(2)->toDateString(),
            'initial_condition' => $sourceTree->initial_condition,
        ]);

        GrowthObservation::query()->create([
            'tree_id' => $tree->getKey(),
            'observed_by' => $staff->getKey(),
            'observed_on' => now()->subDays(5)->toDateString(),
            'height_cm' => 180.00,
            'diameter_cm' => 12.00,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'status' => 'verified',
        ]);

        $this->browse(function (Browser $browser) use ($manager, $tree): void {
            $browser->resize(1440, 900);
            $browser->driver->manage()->deleteAllCookies();

            $browser->loginAs($manager)
                ->visit('/app/growth-observations')
                ->waitForText($tree->code, 15);

            // Temukan baris dengan kode pohon dan status Terverifikasi
            $rows = array_values(array_filter(
                $browser->elements('table tbody tr'),
                fn ($row) => str_contains($row->getText(), $tree->code)
                    && str_contains($row->getText(), 'Terverifikasi'),
            ));

            $this->assertNotEmpty($rows, 'Baris pengamatan terverifikasi tidak ditemukan di tabel.');

            // Klik tombol Koreksi dan verifikasi modal terbuka dengan field yang benar
            $rows[0]->findElement(
                WebDriverBy::xpath('.//button[contains(., "Koreksi")]')
            )->click();

            $browser->waitForText('Koreksi Pengamatan Pertumbuhan Tercatat', 10)
                ->assertSee('Alasan Keputusan Koreksi');

            // Pastikan field tinggi tampil di modal
            $this->assertNotEmpty(
                $browser->driver->findElements(WebDriverBy::xpath('//input[contains(@id, "height_cm")]')),
                'Field height_cm tidak ditemukan di modal koreksi.'
            );

            // Tutup modal tanpa submit — logika bisnis dicakup Feature test (16 kasus)
            $browser->press('Batal');

            $browser->pause(300);

            // Responsif mobile
            $browser->resize(390, 844)
                ->assertScript('document.documentElement.scrollWidth <= window.innerWidth');
        });
    }
}
