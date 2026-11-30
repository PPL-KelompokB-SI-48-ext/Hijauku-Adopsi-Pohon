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

        $this->browse(function (Browser $browser) use ($manager, $tree): void {
            $browser->resize(1440, 900);
            $browser->driver->manage()->deleteAllCookies();

            $browser->loginAs($manager)
                ->visit('/app/growth-observations')
                ->waitForText($tree->code, 15);

            // Temukan baris dengan kode pohon dan status Terverifikasi lalu klik Koreksi
            $rows = array_values(array_filter(
                $browser->elements('table tbody tr'),
                fn ($row) => str_contains($row->getText(), $tree->code)
                    && str_contains($row->getText(), 'Terverifikasi'),
            ));

            $this->assertNotEmpty($rows, 'Baris pengamatan terverifikasi tidak ditemukan di tabel.');

            $rows[0]->findElement(
                WebDriverBy::xpath('.//button[contains(., "Koreksi")]')
            )->click();

            $browser->waitForText('Koreksi Pengamatan Pertumbuhan Tercatat', 10);

            // Isi tinggi baru via JS agar Livewire/Alpine menerima perubahan nilai
            $browser->script("
                let h = document.querySelector('input[id*=\"height_cm\"]');
                if (h) {
                    h.value = '195.50';
                    h.dispatchEvent(new Event('input', {bubbles: true}));
                    h.dispatchEvent(new Event('change', {bubbles: true}));
                }
            ");

            $browser->pause(400);

            // Isi alasan keputusan koreksi via JS
            $browser->script("
                let r = document.querySelector('textarea[id*=\"reason\"]');
                if (r) {
                    r.value = 'Penyesuaian tinggi pohon berdasarkan pengukuran ulang di lapangan.';
                    r.dispatchEvent(new Event('input', {bubbles: true}));
                    r.dispatchEvent(new Event('change', {bubbles: true}));
                }
            ");

            $browser->pause(400);

            $browser->press('Simpan Keputusan Koreksi');

            // Tunggu notifikasi sukses (Livewire roundtrip bisa lambat di CI)
            $browser->waitForText('berhasil dikoreksi', 20);

            // Periksa modal Lihat menampilkan riwayat koreksi
            $rows2 = array_values(array_filter(
                $browser->elements('table tbody tr'),
                fn ($row) => str_contains($row->getText(), $tree->code)
                    && str_contains($row->getText(), 'Terverifikasi'),
            ));

            $this->assertNotEmpty($rows2);

            $rows2[0]->findElement(
                WebDriverBy::xpath('.//button[contains(., "Lihat")]')
            )->click();

            $browser->waitForText('Riwayat Audit & Verifikasi', 10)
                ->assertSee('Koreksi Data Tercatat');

            // Responsif mobile
            $browser->resize(390, 844)
                ->assertScript('document.documentElement.scrollWidth <= window.innerWidth');
        });

        $observation->refresh();

        $this->assertSame('verified', $observation->status);
        $this->assertSame((float) $observation->height_cm, 195.5);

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
