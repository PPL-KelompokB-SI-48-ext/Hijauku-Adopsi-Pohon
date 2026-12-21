<?php

namespace Tests\Browser;

use App\Models\AdoptionAgreement;
use App\Models\AdoptionRequest;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdoptionTablePaginationTest extends DuskTestCase
{
    public function test_manager_adoption_tables_keep_supported_page_sizes_after_reload(): void
    {
        $manager = User::query()
            ->where('email', 'pengelola@hijauku.test')
            ->firstOrFail();
        $citizen = User::query()
            ->where('email', 'warga@hijauku.test')
            ->firstOrFail();
        $sourceTree = Tree::query()
            ->where('code', 'POHON-DEMO-001')
            ->firstOrFail();
        $requestRowsAtFifty = min(AdoptionRequest::query()->count() + 21, 50);
        $agreementRowsAtFifty = min(AdoptionAgreement::query()->count() + 21, 50);

        foreach (range(1, 21) as $index) {
            $tree = Tree::query()->create([
                'species_id' => $sourceTree->species_id,
                'plot_id' => $sourceTree->plot_id,
                'batch_id' => null,
                'code' => 'DUSK-HAP83-'.Str::upper(Str::random(8)),
                'initial_condition' => $sourceTree->initial_condition,
            ]);

            $createdAt = now()->startOfDay()->addSeconds($index);
            $request = AdoptionRequest::query()->create([
                'tree_id' => $tree->getKey(),
                'requester_id' => $citizen->getKey(),
                'reviewer_id' => $manager->getKey(),
                'reason' => 'Permohonan uji paginasi '.$index,
                'status' => 'approved',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            AdoptionAgreement::query()->create([
                'request_id' => $request->getKey(),
                'tree_id' => $tree->getKey(),
                'adopter_id' => $citizen->getKey(),
                'terms' => 'Ketentuan uji paginasi.',
                'starts_on' => '2026-12-01',
                'ends_on' => '2026-12-31',
                'status' => 'active',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $this->browse(function (Browser $browser) use (
            $requestRowsAtFifty,
            $agreementRowsAtFifty,
        ): void {
            $browser->visit('/login')
                ->type('input[type="email"]', 'pengelola@hijauku.test')
                ->type('input[type="password"]', (string) env('DEMO_PASSWORD', 'demo-hijauku'))
                ->click('form button[type="submit"]')
                ->waitForLocation('/app');

            foreach ([
                ['/app/adoption-requests', $requestRowsAtFifty],
                ['/app/adoption-agreements', $agreementRowsAtFifty],
            ] as [$path, $rowsAtFifty]) {
                $browser->visit($path)
                    ->waitUntil("document.querySelectorAll('.fi-ta tbody tr').length === 20", 15)
                    ->waitUntil(
                        "Array.from(document.querySelectorAll('select')).filter(element => element.getAttribute('wire:model.live') === 'tableRecordsPerPage').length > 0 && Array.from(document.querySelectorAll('select')).filter(element => element.getAttribute('wire:model.live') === 'tableRecordsPerPage').every(element => element.value === '20')",
                        15
                    )
                    ->assertMissing('.fi-ta select option[value="10"]');

                $browser->select(
                    'label.fi-pagination-records-per-page-select:not(.fi-compact) select[wire\\:model\\.live="tableRecordsPerPage"]',
                    '50'
                );

                $browser->waitUntil(
                    "Array.from(document.querySelectorAll('select')).filter(element => element.getAttribute('wire:model.live') === 'tableRecordsPerPage').length > 0 && Array.from(document.querySelectorAll('select')).filter(element => element.getAttribute('wire:model.live') === 'tableRecordsPerPage').every(element => element.value === '50')",
                    15
                )
                    ->waitUntil("document.querySelectorAll('.fi-ta tbody tr').length === {$rowsAtFifty}", 15)
                    ->refresh()
                    ->waitUntil(
                        "Array.from(document.querySelectorAll('select')).filter(element => element.getAttribute('wire:model.live') === 'tableRecordsPerPage').length > 0 && Array.from(document.querySelectorAll('select')).filter(element => element.getAttribute('wire:model.live') === 'tableRecordsPerPage').every(element => element.value === '50')",
                        15
                    )
                    ->waitUntil("document.querySelectorAll('.fi-ta tbody tr').length === {$rowsAtFifty}", 15);
            }
        });
    }
}
