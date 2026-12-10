<?php

namespace Tests\Browser;

use App\Models\AdoptionAgreement;
use App\Models\AdoptionRequest;
use App\Models\Tree;
use App\Models\User;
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
    }
}
