<?php

namespace Tests\Browser;

use App\Models\Activity;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ActivityAttendanceTest extends DuskTestCase
{
    public function test_manager_can_only_mark_attendance_after_the_activity_starts(): void
    {
        $manager = User::whereEmail('pengelola@hijauku.test')->sole();
        $citizen = User::whereEmail('warga@hijauku.test')->sole();
        $activity = Activity::whereTitle('Kegiatan Perawatan Demo')->sole()->replicate();
        $activity->fill([
            'title' => 'Presensi '.uniqid(),
            'status' => 'open',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
        ])->save();
        $registration = $activity->registrations()->create([
            'user_id' => $citizen->id, 'status' => 'registered',
        ]);

        $this->browse(function (Browser $browser) use ($activity, $registration, $manager): void {
            $url = '/app/registrations?search='.rawurlencode($activity->title);
            $trigger = 'tbody .fi-dropdown-trigger button';
            $browser->resize(1440, 960)->loginAs($manager)->visit($url)
                ->waitForText($activity->title, 15)->waitFor($trigger)->click($trigger)
                ->waitForText('Kegiatan belum dimulai', 10)
                ->assertPresent('.fi-dropdown-panel button[aria-disabled="true"]')
                ->assertDontSee('Tandai Hadir');
            $this->assertNull($registration->refresh()->attended_at);

            $activity->update(['starts_at' => now()->subHour()]);
            $browser->visit($url)->waitForText($activity->title, 15)
                ->waitFor($trigger)->click($trigger)->waitForText('Tandai Hadir', 10)
                ->press('Tandai Hadir')->waitForText('Catat Kehadiran Peserta', 10)
                ->with('.fi-modal-open', fn (Browser $modal) => $modal->press('Simpan Kehadiran'))
                ->waitUsing(15, 200, fn () => $registration->refresh()->status === 'attended');
        });

        $this->assertTrue($registration->attended_at->gte($activity->starts_at));
    }
}
