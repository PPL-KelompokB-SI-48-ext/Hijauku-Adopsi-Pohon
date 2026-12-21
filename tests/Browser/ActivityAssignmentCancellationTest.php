<?php

namespace Tests\Browser;

use App\Models\Activity;
use App\Models\Tree;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ActivityAssignmentCancellationTest extends DuskTestCase
{
    public function test_manager_cancels_event_and_staff_sees_cancelled_history_on_mobile(): void
    {
        $manager = User::whereEmail('pengelola@hijauku.test')->sole();
        $staff = User::whereEmail('petugas@hijauku.test')->sole();
        $activity = Activity::whereTitle('Kegiatan Perawatan Demo')->sole();
        $tree = Tree::whereCode('POHON-DEMO-001')->sole();
        $reason = 'Lokasi tergenang akibat hujan deras.';
        $assignment = $activity->fieldAssignments()->create([
            'tree_id' => $tree->id,
            'assignee_id' => $staff->id,
            'due_at' => now()->addDay(),
            'status' => 'assigned',
        ]);

        $this->browse(function (Browser $b) use ($manager, $staff, $activity, $tree, $reason): void {
            $b->resize(1440, 960)->loginAs($manager)->visit('/app/activities?search='.rawurlencode($activity->title))
                ->waitForText($activity->title, 15)
                ->waitFor('tbody .fi-dropdown-trigger button', 10)->click('tbody .fi-dropdown-trigger button')
                ->waitForText('Batalkan Kegiatan', 10)
                ->press('Batalkan Kegiatan')->waitForText('Batalkan Kegiatan Lapangan')
                ->assertSee('penugasan yang belum selesai ikut dibatalkan')
                ->type('.fi-modal-open textarea', $reason)
                ->with('.fi-modal-open', fn (Browser $modal) => $modal->press('Batalkan Kegiatan'))
                ->waitUntil("document.querySelector('tbody')?.innerText.includes('Dibatalkan')", 15);

            $b->driver->manage()->deleteAllCookies();
            $b->resize(390, 844)->loginAs($staff)->visit('/petugas/field-assignments?search='.$tree->code)
                ->waitForText($tree->code, 15)->assertSeeIn('tbody', 'Dibatalkan')
                ->assertDontSeeIn('tbody', 'Konfirmasi Tugas')->assertDontSeeIn('tbody', 'Tolak Tugas')
                ->with('tbody', fn (Browser $table) => $table->press('Lihat'))
                ->waitForText($reason, 15)
                ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
                ->screenshot('hap69-assignment-cancelled-390');
        });

        $this->assertSame('cancelled', $assignment->refresh()->status);
        $this->assertSame($reason, $assignment->activityLogs()->where('action', 'field_assignment.cancelled')->sole()->metadata['reason']);
    }
}
