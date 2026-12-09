<?php

namespace Tests\Browser;

use App\Models\GrowthObservation;
use App\Models\Tree;
use App\Models\User;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class GrowthObservationVerificationTest extends DuskTestCase
{
    public function test_manager_can_verify_observation_and_view_non_sdg_growth_summary(): void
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
            'code' => 'DUSK-H50-'.Str::upper(Str::random(6)),
            'planted_on' => now()->subMonths(2)->toDateString(),
            'initial_condition' => $sourceTree->initial_condition,
        ]);

        $observation = GrowthObservation::query()->create([
            'tree_id' => $tree->getKey(),
            'observed_by' => $staff->getKey(),
            'observed_on' => now()->toDateString(),
            'height_cm' => 230.00,
            'diameter_cm' => 15.20,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'status' => 'submitted',
        ]);

        $this->browse(function (Browser $browser) use ($manager, $tree): void {
            $browser->resize(1440, 900);
            $browser->driver->manage()->deleteAllCookies();

            $browser->loginAs($manager)
                ->visit('/app/growth-observations')
                ->waitForText($tree->code, 15)
                ->waitForText('Grafik Kondisi Fisik Pohon (Non-SDG)', 15)
                ->assertSee('tidak mengklaim angka atau capaian SDG')
                ->waitForText('Pohon Belum Terpantau (>30 Hari)', 15);

            $rows = array_values(array_filter(
                $browser->elements('table tbody tr'),
                fn ($row) => str_contains($row->getText(), $tree->code)
                    && str_contains($row->getText(), 'Diajukan'),
            ));

            $this->assertNotEmpty($rows);

            $rows[0]->findElement(
                WebDriverBy::xpath('.//button[contains(., "Verifikasi")]')
            )->click();

            $browser->waitForText('Verifikasi Pengamatan Pertumbuhan', 10)
                ->press('Ya, Verifikasi');

            $browser->waitUsing(15, 0.2, function () use ($browser, $tree): bool {
                foreach ($browser->elements('table tbody tr') as $row) {
                    if (str_contains($row->getText(), $tree->code) && str_contains($row->getText(), 'Terverifikasi')) {
                        return true;
                    }
                }

                return false;
            });

            $browser->resize(390, 844)
                ->assertScript('document.documentElement.scrollWidth <= window.innerWidth');
        });

        $observation->refresh();

        $this->assertSame('verified', $observation->status);
        $this->assertSame($manager->getKey(), $observation->verified_by);

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $manager->getKey(),
            'action' => 'growth_observation.verified',
            'subject_type' => GrowthObservation::class,
            'subject_id' => $observation->getKey(),
            'from_status' => 'submitted',
            'to_status' => 'verified',
        ]);
    }

    public function test_mobile_growth_summary_heading_and_cards_fit_within_viewport_with_verified_data(): void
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
            'code' => 'DUSK-M15-MOB-'.Str::upper(Str::random(5)),
            'planted_on' => now()->subMonths(3)->toDateString(),
            'initial_condition' => $sourceTree->initial_condition,
        ]);

        GrowthObservation::query()->create([
            'tree_id' => $tree->getKey(),
            'observed_by' => $staff->getKey(),
            'observed_on' => now()->toDateString(),
            'height_cm' => 245.50,
            'diameter_cm' => 16.40,
            'condition' => GrowthObservation::CONDITION_HEALTHY,
            'status' => 'verified',
            'verified_by' => $manager->getKey(),
            'verified_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($manager, $tree): void {
            $browser->resize(390, 844);
            $browser->driver->manage()->deleteAllCookies();

            $browser->loginAs($manager)
                ->visit('/app/growth-observations')
                ->waitForText('Pengamatan Pertumbuhan', 15)
                ->waitForText('Ringkasan Perkembangan Pohon (Terverifikasi)', 15)
                ->waitForText('Pengamatan Terverifikasi', 15)
                ->waitForText('Rata-rata Tinggi / Diameter', 15)
                ->waitForText('Belum Terpantau (>30 Hari)', 15)
                ->waitForText('Grafik Kondisi Fisik Pohon (Non-SDG)', 15)
                ->waitForText($tree->code, 15);

            $metrics = $browser->script(<<<'JS'
                const viewportWidth = window.innerWidth;
                const checkSelectors = [
                    '.fi-header',
                    '.fi-header-heading',
                    '.fi-header-subheading',
                    '.fi-wi-stats-overview',
                    '.fi-wi-stats-overview .fi-section',
                    '.fi-wi-stats-overview .fi-section-header',
                    '.fi-wi-stats-overview .fi-section-header-heading',
                    '.fi-wi-stats-overview .fi-section-header-description',
                    '.fi-wi-stats-overview-stat',
                    '.fi-wi-stats-overview-stat-value',
                    '.fi-wi-stats-overview-stat-description',
                    '.m15-condition-card',
                    '.m15-condition-header',
                    '.m15-condition-footer',
                    '.fi-ta-ctn',
                ];

                const overflows = [];

                for (const selector of checkSelectors) {
                    for (const el of document.querySelectorAll(selector)) {
                        const rect = el.getBoundingClientRect();
                        if (rect.width === 0 && rect.height === 0) {
                            continue;
                        }
                        if (rect.left < -1 || rect.right > viewportWidth + 1) {
                            overflows.push({
                                selector,
                                text: (el.innerText || '').trim().slice(0, 60),
                                left: Math.round(rect.left),
                                right: Math.round(rect.right),
                                width: Math.round(rect.width),
                                viewportWidth,
                            });
                        }
                    }
                }

                const tableContentCtn = Array.from(document.querySelectorAll('.fi-ta-content-ctn'));
                const tableScrollContained = tableContentCtn.length > 0
                    && tableContentCtn.every((el) => {
                        const style = getComputedStyle(el);
                        const rect = el.getBoundingClientRect();

                        return ['auto', 'scroll'].includes(style.overflowX)
                            && rect.right <= viewportWidth + 1;
                    });

                return {
                    viewportWidth,
                    docScrollWidth: document.documentElement.scrollWidth,
                    overflows,
                    tableContentCtnCount: tableContentCtn.length,
                    tableScrollContained,
                };
            JS)[0];

            $this->assertLessThanOrEqual(
                $metrics['viewportWidth'],
                $metrics['docScrollWidth'],
                'Dokumen melebar melebihi viewport ponsel.'
            );

            $this->assertGreaterThan(0, $metrics['tableContentCtnCount']);
            $this->assertTrue(
                $metrics['tableScrollContained'],
                'Gulir horizontal tabel harus dibatasi di dalam area tabel (.fi-ta-content-ctn).'
            );

            $this->assertSame(
                [],
                $metrics['overflows'],
                'Elemen judul, kartu ringkasan, atau kontainer tabel melebar keluar viewport ponsel: '
                    .json_encode($metrics['overflows'], JSON_UNESCAPED_UNICODE)
            );
        });
    }
}
