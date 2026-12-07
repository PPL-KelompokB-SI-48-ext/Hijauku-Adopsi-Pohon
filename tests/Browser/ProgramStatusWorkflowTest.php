<?php

namespace Tests\Browser;

use App\Models\Program;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ProgramStatusWorkflowTest extends DuskTestCase
{
    public function test_manager_can_create_activate_complete_and_archive_a_program_from_the_browser(): void
    {
        $manager = User::query()->where('email', 'pengelola@hijauku.test')->firstOrFail();
        $name = 'Program Status '.Str::upper(Str::random(8));
        $startsOn = today()->subDays(2)->toDateString();
        $endsOn = today()->subDay()->toDateString();

        $this->browse(function (Browser $browser) use ($name, $startsOn, $endsOn): void {
            $browser->visit('/login')
                ->type('input[type="email"]', 'pengelola@hijauku.test')
                ->type('input[type="password"]', (string) env('DEMO_PASSWORD', 'demo-hijauku'))
                ->click('form button[type="submit"]')
                ->waitForLocation('/app', 15)
                ->resize(1024, 768)
                ->visit('/app/programs/create')
                ->type('input[wire\\:model="data.name"]', $name)
                ->type('textarea[wire\\:model="data.objective"]', 'Menjaga pohon di lingkungan warga tetap terawat.');

            $this->selectProgramDate($browser, 'starts_on', $startsOn);
            $this->selectProgramDate($browser, 'ends_on', $endsOn);

            $browser->press('Simpan sebagai draf')
                ->waitForLocation('/app/programs', 15)
                ->waitForText($name, 15);

            $program = Program::query()->where('name', $name)->sole();
            $this->assertSame('draft', $program->status);

            Site::query()->create([
                'program_id' => $program->getKey(),
                'name' => 'Lokasi '.$name,
                'address' => 'Jalan Uji Browser',
            ]);

            $rowSelector = 'tr[wire\\:key$=".table.records.'.$program->getKey().'"]';

            $browser->with($rowSelector, function (Browser $row): void {
                $row->press('Aktifkan');
            });

            $browser->waitForText('Alasan aktivasi')
                ->assertScript('(() => { const modal = document.querySelector(".fi-modal-window-ctn"); const sidebar = document.querySelector(".fi-sidebar"); return modal && sidebar && Number(getComputedStyle(modal).zIndex) > Number(getComputedStyle(sidebar).zIndex); })()')
                ->type('textarea', 'Data program sudah diverifikasi melalui browser.')
                ->press('Ya, Aktifkan')
                ->waitUntilMissingText('Alasan aktivasi', 15)
                ->assertSee($name)
                ->assertSee('Aktif');

            $this->assertSame('active', $program->fresh()->status);

            $browser->with($rowSelector, function (Browser $row): void {
                $row->press('Selesaikan');
            });

            $browser->waitForText('Alasan penyelesaian', 15)
                ->type('textarea', 'Kegiatan program telah selesai.')
                ->press('Ya, Selesaikan')
                ->waitUntilMissingText('Alasan penyelesaian', 15);

            $this->assertSame('completed', $program->fresh()->status);

            $browser->with($rowSelector, function (Browser $row): void {
                $row->assertSee('Selesai')->press('Arsipkan');
            });

            $browser->waitForText('Alasan pengarsipan')
                ->type('textarea', 'Program selesai, lokasi tetap disimpan.')
                ->press('Ya, Arsipkan')
                ->waitUntilMissingText('Alasan pengarsipan', 15)
                ->assertSee($name)
                ->assertSee('Diarsipkan');
        });

        $program = Program::query()->where('name', $name)->sole();

        $this->assertSame('archived', $program->status);
        $this->assertDatabaseHas('sites', [
            'program_id' => $program->getKey(),
            'name' => 'Lokasi '.$name,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $manager->getKey(),
            'action' => 'program.completed',
            'subject_id' => $program->getKey(),
            'from_status' => 'active',
            'to_status' => 'completed',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $manager->getKey(),
            'action' => 'program.activated',
            'subject_id' => $program->getKey(),
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $manager->getKey(),
            'action' => 'program.archived',
            'subject_id' => $program->getKey(),
        ]);
    }

    private function selectProgramDate(Browser $browser, string $field, string $date): void
    {
        $input = 'input[id="form.'.$field.'"]';
        $panel = '[id="form.'.$field.'-panel"]';
        $yearInput = $panel.' .fi-fo-date-time-picker-year-input';
        $day = $panel.' .fi-fo-date-time-picker-calendar-day[data-date="'.$date.'"]';
        [$year, $month] = explode('-', $date);
        $selector = json_encode($input, JSON_THROW_ON_ERROR);

        $browser->waitUntil("document.querySelector({$selector})?.parentElement?._x_dataStack?.length > 0", 15)
            ->click($input)
            ->waitUntil("document.querySelector({$selector})?.getAttribute('aria-expanded') === 'true'", 15);

        if ($browser->value($yearInput) !== $year) {
            $browser->type($yearInput, $year);
        }
        $browser->select($panel.' .fi-fo-date-time-picker-month-select', (string) ((int) $month - 1))
            ->waitFor($day, 15)
            ->click($day)
            ->waitUntil("document.querySelector({$selector})?.value !== ''", 15);
    }
}
