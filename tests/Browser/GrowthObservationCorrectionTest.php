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

        $observation = GrowthObservation::query()->create([
            'tree_id' => $tree->getKey(),
            'observed_by' => $staff->getKey(),
            'observed_on' => now()->subDays(5)->toDateString(),
            'height_cm' => 180.00,
            'diameter_cm' => 12.00,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'status' => 'verified',
        ]);

        $reason = 'Penyesuaian tinggi pohon berdasarkan pengukuran ulang di lapangan.';

        $this->browse(function (Browser $browser) use ($manager, $staff, $tree, $reason): void {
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

            // Klik tombol Koreksi
            $rows[0]->findElement(
                WebDriverBy::xpath('.//button[contains(., "Koreksi")]')
            )->click();

            $browser->waitForText('Koreksi Pengamatan Pertumbuhan Tercatat', 10)
                ->assertSee('Alasan Keputusan Koreksi')
                ->with('.fi-modal-window', function (Browser $modal) use ($reason): void {
                    $modal->type('input[id*="height_cm"]', '195.50')
                        ->type('textarea', $reason)
                        ->pause(200)
                        ->press('Simpan Keputusan Koreksi');
                })
                ->waitUntilMissing('.fi-modal-window', 15);

            // Muat ulang halaman untuk memastikan data & riwayat persisten
            $browser->visit('/app/growth-observations')
                ->waitForText($tree->code, 15);

            $reloadedRows = array_values(array_filter(
                $browser->elements('table tbody tr'),
                fn ($row) => str_contains($row->getText(), $tree->code)
                    && str_contains($row->getText(), 'Terverifikasi'),
            ));

            $this->assertNotEmpty($reloadedRows, 'Baris pengamatan tidak ditemukan setelah muat ulang halaman.');

            $reloadedRows[0]->findElement(
                WebDriverBy::xpath('.//button[contains(., "Lihat")]')
            )->click();

            $browser->waitForText('Riwayat Audit & Verifikasi', 10)
                ->assertSee('Koreksi Data Tercatat')
                ->assertSee($reason);

            // Responsif mobile
            $browser->resize(390, 844)
                ->assertScript('document.documentElement.scrollWidth <= window.innerWidth');

            // Petugas yang memiliki pengamatan melihat riwayat yang sama, tanpa aksi koreksi.
            $browser->driver->manage()->deleteAllCookies();
            $browser->loginAs($staff)
                ->visit('/petugas/growth-observations')
                ->waitForText($tree->code, 15);

            $staffRows = array_values(array_filter(
                $browser->elements('table tbody tr'),
                fn ($row) => str_contains($row->getText(), $tree->code),
            ));

            $this->assertNotEmpty($staffRows, 'Baris pengamatan milik petugas tidak ditemukan.');
            $this->assertSame([], $staffRows[0]->findElements(
                WebDriverBy::xpath('.//button[contains(., "Koreksi")]')
            ));

            $staffRows[0]->findElement(
                WebDriverBy::xpath('.//button[contains(., "Lihat")]')
            )->click();

            $browser->waitForText('Riwayat Audit Pengamatan', 10)
                ->assertSee('Koreksi Data Tercatat')
                ->assertSee($reason);
        });

        $observation->refresh();

        $this->assertSame('verified', $observation->status);
        $this->assertSame(195.5, (float) $observation->height_cm);

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $manager->getKey(),
            'action' => 'growth_observation.corrected',
            'subject_type' => GrowthObservation::class,
            'subject_id' => $observation->getKey(),
            'from_status' => 'verified',
            'to_status' => 'verified',
        ]);
    }
}
