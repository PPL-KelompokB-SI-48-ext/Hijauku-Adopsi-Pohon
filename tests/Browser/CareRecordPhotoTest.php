<?php

namespace Tests\Browser;

use App\Models\Activity;
use App\Models\CareRecord;
use App\Models\FieldAssignment;
use App\Models\Tree;
use App\Models\User;
use Facebook\WebDriver\Exception\ElementClickInterceptedException;
use Facebook\WebDriver\Exception\ElementNotInteractableException;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\StaleElementReferenceException;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CareRecordPhotoTest extends DuskTestCase
{
    public function test_field_staff_can_upload_photo_evidence_and_manager_can_open_it(): void
    {
        $staff = User::query()
            ->where('email', 'petugas@hijauku.test')
            ->firstOrFail();

        $manager = User::query()
            ->where('email', 'pengelola@hijauku.test')
            ->firstOrFail();

        $tree = Tree::query()
            ->where('code', 'POHON-DEMO-001')
            ->firstOrFail();

        $hasAssignment = FieldAssignment::query()
            ->where('assignee_id', $staff->getKey())
            ->where('tree_id', $tree->getKey())
            ->exists();

        if (! $hasAssignment) {
            $site = $tree->plot->site;
            $activity = Activity::query()->create([
                'program_id' => $site->program_id,
                'site_id' => $site->id,
                'title' => 'Penugasan Dusk '.$tree->code,
                'kind' => 'care',
                'starts_at' => now()->addDay(),
                'ends_at' => now()->addDays(2),
                'status' => 'open',
            ]);

            FieldAssignment::query()->create([
                'activity_id' => $activity->id,
                'tree_id' => $tree->id,
                'assignee_id' => $staff->id,
                'due_at' => now()->addDays(3),
                'status' => 'assigned',
            ]);
        }

        $actionText = 'Dusk realisasi bukti foto '.Str::upper(Str::random(6));
        $today = now()->toDateString();
        $treeOption = '[role="option"][data-value="'.$tree->getKey().'"]';
        $tempPhotoPath = storage_path('app/dusk-care-record-test.png');

        // 1x1 PNG valid
        file_put_contents(
            $tempPhotoPath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
        );

        try {
            $this->browse(function (Browser $browser) use ($staff, $manager, $tree, $treeOption, $today, $actionText, $tempPhotoPath): void {
                $browser->resize(1440, 900);
                $browser->driver->manage()->deleteAllCookies();

                // 1. Petugas mengunggah bukti foto PNG dari form pembuatan
                $browser->loginAs($staff)
                    ->visit('/petugas/care-records/create')
                    ->waitFor('button[id="form.tree_id"]', 15)
                    ->click('button[id="form.tree_id"]')
                    ->waitUntil(
                        "document.querySelector('input[role=\"combobox\"]')?.getBoundingClientRect().width > 0",
                        10
                    )
                    ->type('input[role="combobox"]', $tree->code)
                    ->waitUntil(
                        '(document.querySelector('.json_encode($treeOption, JSON_THROW_ON_ERROR).')?.getBoundingClientRect().height ?? 0) > 0',
                        10
                    );

                $browser->waitUsing(10, 0.25, function () use ($browser, $treeOption): bool {
                    try {
                        $browser->click($treeOption);

                        return true;
                    } catch (ElementNotInteractableException|ElementClickInterceptedException|StaleElementReferenceException) {
                        return false;
                    }
                });

                // Pilih tanggal pelaksanaan hari ini
                $dateInput = 'input[id="form.performed_on"]';
                $datePanel = '[id="form.performed_on-panel"]';
                $dateDaySelector = $datePanel.' .fi-fo-date-time-picker-calendar-day[data-date="'.$today.'"]';
                $browser->click($dateInput)
                    ->waitFor($dateDaySelector, 10)
                    ->click($dateDaySelector);

                $createForm = 'main form[wire\\:submit="create"]';
                $submit = $createForm.' button[type="submit"]';
                // Filament uses ARIA and a capturing submit handler during uploads, not native disabled alone.
                $readySubmit = $submit.':not(:disabled):not([aria-disabled="true"]):not([aria-busy="true"]):not(.fi-processing):not(.fi-disabled)';

                $browser->type('textarea[id="form.action"]', $actionText)
                    ->attach($createForm.' input[type="file"]', $tempPhotoPath)
                    ->waitForTextIn($createForm, 'Pengunggahan selesai', 20)
                    ->waitUntil(
                        <<<'JS'
                        (() => {
                            const root = document.querySelector('main [wire\\:id]');
                            if (!root || typeof Livewire === 'undefined') return false;
                            const comp = Livewire.find(root.getAttribute('wire:id'));
                            const photo = comp?.get('data.photo');
                            if (!photo) return false;
                            if (typeof photo === 'string') return photo.length > 0;
                            if (Array.isArray(photo)) return photo.length > 0;
                            return Object.keys(photo).length > 0;
                        })()
                        JS,
                        20
                    )
                    ->waitFor($readySubmit, 15);

                $browser->waitUsing(10, 0.25, function () use ($browser, $readySubmit): bool {
                    try {
                        $browser->click($readySubmit);

                        return true;
                    } catch (ElementClickInterceptedException|ElementNotInteractableException|NoSuchElementException|StaleElementReferenceException) {
                        return false;
                    }
                }, 'Tombol Simpan Realisasi Perawatan belum siap setelah unggahan foto.');

                $browser->waitForLocation('/petugas/care-records', 15)
                    ->waitForText($actionText, 15);

                // 2. Pengelola membuka detail & tautan bukti foto privat
                $browser->driver->manage()->deleteAllCookies();
                $browser->loginAs($manager)
                    ->visit('/app/care-records')
                    ->waitForText($actionText, 15)
                    ->pause(300);

                $clicked = false;
                $browser->waitUsing(10, 0.3, function () use ($browser, $actionText, &$clicked): bool {
                    try {
                        foreach ($browser->elements('table tbody tr') as $row) {
                            if (str_contains($row->getText(), $actionText)) {
                                $button = $row->findElement(WebDriverBy::xpath('.//button[contains(., "Lihat")]'));
                                $browser->driver->executeScript("arguments[0].scrollIntoView({ block: 'center' });", [$button]);
                                $button->click();
                                $clicked = true;

                                return true;
                            }
                        }
                    } catch (ElementClickInterceptedException|StaleElementReferenceException) {
                        return false;
                    }

                    return false;
                });

                $this->assertTrue($clicked, 'Baris realisasi perawatan tidak ditemukan di panel pengelola.');

                $browser->waitForText('Bukti Foto Privat', 15)
                    ->waitUntil('document.querySelector(\'img[alt="Foto bukti perawatan"]\')?.naturalWidth > 0', 15)
                    ->assertSee('Unduh Bukti Foto');

                $browser->resize(390, 844)
                    ->assertScript('document.documentElement.scrollWidth <= window.innerWidth');
            });

            $record = CareRecord::query()
                ->where('action', $actionText)
                ->firstOrFail();

            $this->assertNotNull($record->photo_path);
            $this->assertStringStartsWith('care-records/photos/', $record->photo_path);
            $this->assertTrue(Storage::disk('private')->exists($record->photo_path));
            $this->assertSame(file_get_contents($tempPhotoPath), Storage::disk('private')->get($record->photo_path));
        } finally {
            if (file_exists($tempPhotoPath)) {
                @unlink($tempPhotoPath);
            }
        }
    }
}
