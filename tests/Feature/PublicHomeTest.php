<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Plot;
use App\Models\Tree;
use App\Models\TreeSpecies;
use Database\Seeders\DemoWorkspaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_catalog_does_not_show_stitch_sample_numbers(): void
    {
        $this->get('/')->assertOk()->assertSee('Belum ada jenis pohon')
            ->assertSee('Belum ada jadwal baru')->assertDontSee('1.480+')->assertDontSee('32 Lokasi');
    }

    public function test_home_shows_only_public_availability_and_upcoming_dates(): void
    {
        $this->seed(DemoWorkspaceSeeder::class);
        $tree = Tree::firstOrFail();
        $activity = Activity::firstOrFail();

        $this->get('/')->assertOk()->assertSee($tree->species->name)->assertSee('1 pohon')
            ->assertSee('Jadwal terdekat')->assertDontSee($tree->code)
            ->assertDontSee($tree->species->care_notes)->assertDontSee($tree->plot->site->address)
            ->assertDontSee($activity->title)->assertDontSee('pengelola@hijauku.test');

        $activity->update(['status' => 'cancelled']);
        $tree->species->update(['is_active' => false]);
        $this->get('/')->assertDontSee($tree->species->name)->assertSee('Belum ada jadwal baru');
        $tree->species->update(['is_active' => true]);
        $tree->plot->update(['status' => 'closed']);
        $this->get('/')->assertDontSee($tree->species->name);
        $tree->plot->update(['status' => 'open']);
        $tree->plot->site->program()->update(['status' => 'archived']);
        $this->get('/')->assertDontSee($tree->species->name);
    }

    public function test_public_pagination_keeps_the_catalog_anchor(): void
    {
        $this->seed(DemoWorkspaceSeeder::class);
        $plot = Plot::firstOrFail();
        foreach (['Mahoni', 'Pinus', 'Trembesi'] as $name) {
            Tree::factory()->create([
                'species_id' => TreeSpecies::factory()->create(['name' => $name, 'is_active' => true])->id,
                'plot_id' => $plot->id,
            ]);
        }

        $this->get('/')->assertOk()->assertSee('koleksi=2#katalog')->assertDontSee('Trembesi');
        $this->get('/?koleksi=2')->assertOk()->assertSee('Trembesi')->assertSee('Sebelumnya');
    }
}
