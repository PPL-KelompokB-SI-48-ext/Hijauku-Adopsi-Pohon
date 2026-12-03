<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedUiStandardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_pages_share_brand_and_only_offer_approved_navigation(): void
    {
        foreach (['/', '/login'] as $route) {
            $this->get($route)->assertOk()
                ->assertSee('images/hijauku-logo.png')
                ->assertSee('images/hijauku-icon.png')
                ->assertDontSee('hijauku-brand-sheet.png')
                ->assertSee('Buka menu navigasi');
        }

        $this->get('/')->assertSee('Masuk sebagai Warga')
            ->assertSee('Masuk untuk melihat kegiatan')
            ->assertDontSee('/warga/adoption-requests/create')
            ->assertDontSee('/warga/activities');
    }

    public function test_citizen_can_follow_existing_approved_routes_without_exposing_them_to_other_roles(): void
    {
        $citizen = User::factory()->create(['role' => UserRole::Citizen, 'is_active' => true]);
        $this->actingAs($citizen)->get('/')->assertOk()
            ->assertSee('/warga/adoption-requests/create')
            ->assertSee('/warga/activities');
        $this->get('/warga/adoption-requests/create')->assertOk();
        $this->get('/warga/activities')->assertOk();

        foreach ([UserRole::Manager, UserRole::FieldStaff] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($user)->get('/')->assertOk()
                ->assertDontSee('/warga/adoption-requests/create')
                ->assertDontSee('/warga/activities');
            $this->get('/warga/activities')->assertForbidden();
        }
    }

    public function test_role_dashboard_links_match_panel_authorization(): void
    {
        foreach ([
            [UserRole::Manager, '/app', '/app/programs'],
            [UserRole::FieldStaff, '/petugas', '/petugas/trees'],
            [UserRole::Citizen, '/warga', '/warga/adopsi-saya'],
        ] as [$role, $panel, $link]) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($user)->get($panel)->assertOk()
                ->assertSee('Akses cepat')
                ->assertSee($link)
                ->assertSee('images/hijauku-logo.png');
        }
    }
}
