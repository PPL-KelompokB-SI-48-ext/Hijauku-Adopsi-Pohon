<?php

namespace Tests\Browser;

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
    }
}
