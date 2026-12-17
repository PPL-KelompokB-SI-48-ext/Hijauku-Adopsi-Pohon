<?php

namespace Tests\Browser;

use App\Enums\UserRole;
use App\Models\AdoptionAgreement;
use App\Models\AdoptionRequest;
use App\Models\Tree;
use App\Models\TreeAdoptionAllocation;
use App\Models\User;
use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class MyAdoptionsTest extends DuskTestCase
{
    public function test_citizen_sees_owned_adoption_summaries_and_actions_on_desktop_and_mobile(): void
    {
        $sourceTree = Tree::query()->where('code', 'POHON-DEMO-001')->firstOrFail();
        $citizen = User::factory()->create([
            'name' => 'Warga UAT M10',
            'role' => UserRole::Citizen,
            'is_active' => true,
        ]);
        $otherCitizen = User::factory()->create([
            'name' => 'Warga UAT M10 Lain',
            'role' => UserRole::Citizen,
            'is_active' => true,
        ]);
        $requests = [];
        $agreements = [];

        try {
            $submittedRequest = $this->createRequest($citizen, $sourceTree, 'SUBMITTED', 'submitted');
            $requests[] = $submittedRequest;
            $draftRequest = $this->createRequest($citizen, $sourceTree, 'DRAFT', 'draft');
            $requests[] = $draftRequest;
            $rejectedRequest = $this->createRequest($citizen, $sourceTree, 'REJECTED', 'rejected');
            $requests[] = $rejectedRequest;
            $pendingRequest = $this->createRequest($citizen, $sourceTree, 'PENDING', 'approved');
            $requests[] = $pendingRequest;
            $activeRequest = $this->createRequest($citizen, $sourceTree, 'ACTIVE', 'approved');
            $requests[] = $activeRequest;
            $completedRequest = $this->createRequest($citizen, $sourceTree, 'COMPLETED', 'approved');
            $requests[] = $completedRequest;
            $otherRequest = $this->createRequest($otherCitizen, $sourceTree, 'PRIVATE', 'approved');
            $requests[] = $otherRequest;

            $pendingAgreement = $this->createAgreement($pendingRequest, 'awaiting_acceptance');
            $agreements[] = $pendingAgreement;
            $activeAgreement = $this->createAgreement($activeRequest, 'active');
            $agreements[] = $activeAgreement;
            $completedAgreement = $this->createAgreement($completedRequest, 'completed');
            $agreements[] = $completedAgreement;
            $otherAgreement = $this->createAgreement($otherRequest, 'awaiting_acceptance');
            $agreements[] = $otherAgreement;

            $requestRow = 'tr[wire\\:key$=".table.records.'.$submittedRequest->getKey().'"]';
            $agreementRow = 'tr[wire\\:key$=".table.records.'.$pendingAgreement->getKey().'"]';
            $privateTreeCode = $otherRequest->tree->code;

            $this->browse(function (Browser $browser) use (
                $citizen,
                $requestRow,
                $agreementRow,
                $privateTreeCode,
                $submittedRequest,
                $pendingAgreement,
            ): void {
                $browser->loginAs($citizen)
                    ->resize(1920, 1080)
                    ->visit('/warga/adopsi-saya')
                    ->waitFor('[data-testid="m10-summary"]')
                    ->waitForText('Total Permohonan', 10, true)
                    ->assertSee('6 permohonan')
                    ->assertSee('Disetujui & Aktif', true)
                    ->assertSee('1 adopsi')
                    ->assertSee('1 pengajuan')
                    ->assertSee('Menunggu Keputusan')
                    ->assertSee('Disetujui')
                    ->assertSee('Draf')
                    ->assertDontSee('Bukan Kepemilikan Fisik')
                    ->assertDontSee('Status kesepakatan mengikuti data yang tercatat di Hijauku.')
                    ->assertDontSee($privateTreeCode)
                    ->assertScript("Array.from(document.querySelectorAll('select')).some((select) => select.value === '20')")
                    ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
                    ->screenshot('m10-adoptions-list-desktop');

                $this->setViewport($browser, 390, 844, true);

                $browser->visit('/warga/adopsi-saya')
                    ->waitFor('[data-testid="m10-summary"]')
                    ->assertScript('window.innerWidth === 390')
                    ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
                    ->assertScript('Array.from(document.querySelectorAll(".m11-table-content .fi-ta-content-ctn, .m11-table-content .fi-ta-content")).every(el => el.scrollWidth <= el.clientWidth + 1)')
                    ->screenshot('m10-adoptions-list-mobile')
                    ->with($requestRow, function (Browser $row): void {
                        $row->clickLink('Lihat');
                    })
                    ->waitForLocation('/warga/adoption-requests/'.$submittedRequest->getKey())
                    ->assertSee('Detail Permohonan Adopsi')
                    ->assertScript(
                        'document.querySelector("textarea").value === '.json_encode($submittedRequest->reason)
                    );

                $this->setViewport($browser, 1920, 1080, false);

                $browser->visit('/warga/adopsi-saya')
                    ->click('.m11-tab-list button:nth-child(2)')
                    ->waitFor('[data-testid="m11-summary"]')
                    ->assertSee('Perlu Keputusan')
                    ->assertSee('1 berkas tertunda')
                    ->assertSee('3 kesepakatan')
                    ->assertSee('Menunggu Persetujuan Warga')
                    ->assertSee('Aktif')
                    ->assertSee('Selesai')
                    ->assertSee('Bukan Kepemilikan Fisik')
                    ->assertSee('Status kesepakatan mengikuti data yang tercatat di Hijauku.')
                    ->assertDontSee('Total Permohonan', true)
                    ->assertDontSee('Dinas Lingkungan')
                    ->assertDontSee($privateTreeCode)
                    ->assertScript("Array.from(document.querySelectorAll('select')).some((select) => select.value === '20')")
                    ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
                    ->screenshot('m11-adoptions-list-desktop');

                $this->setViewport($browser, 390, 844, true);

                $browser->visit('/warga/adopsi-saya')
                    ->click('.m11-tab-list button:nth-child(2)')
                    ->waitFor('[data-testid="m11-summary"]')
                    ->assertScript('window.innerWidth === 390')
                    ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
                    ->assertScript('Array.from(document.querySelectorAll(".m11-table-content .fi-ta-content-ctn, .m11-table-content .fi-ta-content")).every(el => el.scrollWidth <= el.clientWidth + 1)')
                    ->screenshot('m11-adoptions-list-mobile')
                    ->with($agreementRow, function (Browser $row): void {
                        $row->press('Lihat');
                    })
                    ->waitForText('Detail Kesepakatan Adopsi')
                    ->assertSee($pendingAgreement->terms);
            });
        } finally {
            $requestIds = collect($requests)->map(fn (AdoptionRequest $request): int => $request->getKey());
            $agreementIds = collect($agreements)->map(fn (AdoptionAgreement $agreement): int => $agreement->getKey());

            TreeAdoptionAllocation::query()
                ->whereIn('agreement_id', $agreementIds)
                ->delete();

            AdoptionAgreement::query()
                ->whereIn('id', $agreementIds)
                ->delete();

            AdoptionRequest::query()
                ->whereIn('id', $requestIds)
                ->delete();

            Tree::query()
                ->whereIn('id', collect($requests)->map(fn (AdoptionRequest $request): int => $request->tree_id))
                ->delete();

            $citizen->delete();
            $otherCitizen->delete();
        }
    }

    private function createRequest(
        User $citizen,
        Tree $sourceTree,
        string $suffix,
        string $status
    ): AdoptionRequest {
        $tree = Tree::query()->create([
            'species_id' => $sourceTree->species_id,
            'plot_id' => $sourceTree->plot_id,
            'batch_id' => null,
            'code' => 'DUSK-M10-'.$suffix.'-'.Str::upper(Str::random(6)),
            'initial_condition' => $sourceTree->initial_condition,
        ]);

        return AdoptionRequest::query()->create([
            'tree_id' => $tree->getKey(),
            'requester_id' => $citizen->getKey(),
            'reason' => 'Fixture UAT M10 '.$suffix,
            'status' => $status,
        ]);
    }

    private function createAgreement(
        AdoptionRequest $request,
        string $status
    ): AdoptionAgreement {
        $agreement = AdoptionAgreement::query()->create([
            'request_id' => $request->getKey(),
            'tree_id' => $request->tree_id,
            'adopter_id' => $request->requester_id,
            'terms' => 'Komitmen perawatan fixture UAT M11.',
            'starts_on' => '2026-01-01',
            'ends_on' => '2027-12-31',
            'status' => $status,
            'accepted_at' => $status === 'awaiting_acceptance' ? null : now(),
        ]);

        TreeAdoptionAllocation::query()->create([
            'tree_id' => $request->tree_id,
            'request_id' => $request->getKey(),
            'agreement_id' => $agreement->getKey(),
            'status' => match ($status) {
                'awaiting_acceptance' => 'awaiting_acceptance',
                'active' => 'active',
                default => TreeAdoptionAllocation::RELEASED_STATUS,
            },
            'reserved_at' => now(),
        ]);

        return $agreement;
    }

    private function setViewport(Browser $browser, int $width, int $height, bool $mobile): void
    {
        (new ChromeDevToolsDriver($browser->driver))->execute('Emulation.setDeviceMetricsOverride', [
            'width' => $width,
            'height' => $height,
            'deviceScaleFactor' => 1,
            'mobile' => $mobile,
        ]);
    }
}
