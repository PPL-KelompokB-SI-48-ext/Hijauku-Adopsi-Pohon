<?php

namespace Tests\Browser;

use App\Enums\UserRole;
use App\Models\Tree;
use App\Models\TreeIssue;
use App\Models\User;
use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TreeIssueWorkflowTest extends DuskTestCase
{
    public function test_assigned_field_staff_can_resolve_a_report_from_the_panel(): void
    {
        $reporter = User::query()->where('email', 'warga@hijauku.test')->firstOrFail();
        $fieldStaff = User::factory()->create([
            'role' => UserRole::FieldStaff,
            'is_active' => true,
        ]);
        $tree = Tree::query()->where('code', 'POHON-DEMO-001')->firstOrFail();
        $issue = $this->issue($reporter, $tree, 'Laporan untuk penyelesaian browser.', 'in_progress');
        $issue->forceFill(['assignee_id' => $fieldStaff->getKey()])->save();
        $resolution = 'Cabang yang patah sudah dipangkas.';

        try {
            $this->browse(function (Browser $browser) use ($fieldStaff, $issue, $resolution): void {
                $row = 'tr[wire\\:key$=".table.records.'.$issue->getKey().'"]';

                $browser->visit('/login')
                    ->type('input[type="email"]', $fieldStaff->email)
                    ->type('input[type="password"]', 'password')
                    ->click('form button[type="submit"]')
                    ->waitForLocation('/petugas')
                    ->visit('/petugas/laporan-pohon')
                    // HTML tabel bisa terlihat sebelum Livewire dan font tombol siap.
                    ->waitUntil("document.fonts.status === 'loaded' && !!window.Alpine && window.Livewire?.all().length > 0", 15)
                    ->assertSee($issue->description)
                    ->assertSeeIn($row, 'Ditangani')
                    ->with($row, function (Browser $report): void {
                        $report->press('Catat Penyelesaian');
                    })
                    ->waitForText('Catatan Penyelesaian', 15)
                    ->waitFor('.fi-modal-window textarea', 15)
                    ->type('.fi-modal-window textarea', $resolution)
                    ->press('Selesaikan Laporan')
                    ->waitUntilMissingText('Catatan Penyelesaian', 15)
                    ->assertSeeIn($row, 'Selesai')
                    ->assertSeeIn($row, $resolution);
            });

            $this->assertSame('resolved', $issue->fresh()->status);
            $this->assertSame($resolution, $issue->fresh()->resolution);
            $this->assertDatabaseHas('activity_logs', [
                'actor_id' => $fieldStaff->getKey(),
                'action' => 'tree_issue.resolved',
                'subject_type' => TreeIssue::class,
                'subject_id' => $issue->getKey(),
                'from_status' => 'in_progress',
                'to_status' => 'resolved',
            ]);
        } finally {
            $issue->activityLogs()->delete();
            $issue->delete();
            $fieldStaff->delete();
        }
    }

    public function test_manager_can_assign_and_reject_reported_tree_issues_from_the_panel(): void
    {
        $manager = User::query()->where('email', 'pengelola@hijauku.test')->firstOrFail();
        $reporter = User::query()->where('email', 'warga@hijauku.test')->firstOrFail();
        $assignee = User::factory()->create([
            'role' => UserRole::FieldStaff,
            'is_active' => true,
        ]);
        $tree = Tree::query()->where('code', 'POHON-DEMO-001')->firstOrFail();
        $handledIssue = $this->issue($reporter, $tree, 'Laporan untuk penugasan browser.');
        $rejectedIssue = $this->issue($reporter, $tree, 'Laporan untuk penolakan browser.');

        try {
            $this->browse(function (Browser $browser) use (
                $assignee,
                $handledIssue,
                $rejectedIssue
            ): void {
                $handleRow = 'tr[wire\\:key$=".table.records.'.$handledIssue->getKey().'"]';
                $rejectRow = 'tr[wire\\:key$=".table.records.'.$rejectedIssue->getKey().'"]';

                $browser->visit('/login')
                    ->type('input[type="email"]', 'pengelola@hijauku.test')
                    ->type('input[type="password"]', (string) env('DEMO_PASSWORD', 'demo-hijauku'))
                    ->click('form button[type="submit"]')
                    ->waitForLocation('/app')
                    ->visit('/app/laporan-pohon')
                    ->assertSee($handledIssue->description)
                    ->assertSee($rejectedIssue->description);

                $browser->with($handleRow, function (Browser $row): void {
                    $row->press('Tugaskan dan Tangani');
                });

                $browser->waitForText('Pilih petugas lapangan')
                    ->select('select[id$="assignee_id"]', (string) $assignee->getKey())
                    ->press('Tugaskan dan Tandai Ditangani')
                    ->waitUntilMissingText('Pilih petugas lapangan', 15)
                    ->assertSeeIn($handleRow, 'Ditangani')
                    ->assertSeeIn($handleRow, $assignee->name);

                $browser->with($rejectRow, function (Browser $row): void {
                    $row->press('Tolak');
                });

                $browser->waitForText('Alasan Penolakan')
                    ->type('textarea', 'Bukti tidak sesuai dengan pohon.')
                    ->press('Tolak Laporan')
                    ->waitUntilMissingText('Alasan Penolakan', 15)
                    ->assertSeeIn($rejectRow, 'Ditolak');
            });

            $this->assertSame('in_progress', $handledIssue->fresh()->status);
            $this->assertSame($assignee->getKey(), $handledIssue->fresh()->assignee_id);
            $this->assertSame('rejected', $rejectedIssue->fresh()->status);
            $this->assertSame('Bukti tidak sesuai dengan pohon.', $rejectedIssue->fresh()->resolution);
            $this->assertDatabaseHas('activity_logs', [
                'actor_id' => $manager->getKey(),
                'action' => 'tree_issue.handled',
                'subject_type' => TreeIssue::class,
                'subject_id' => $handledIssue->getKey(),
                'from_status' => 'submitted',
                'to_status' => 'in_progress',
            ]);
            $this->assertDatabaseHas('activity_logs', [
                'actor_id' => $manager->getKey(),
                'action' => 'tree_issue.rejected',
                'subject_type' => TreeIssue::class,
                'subject_id' => $rejectedIssue->getKey(),
                'from_status' => 'submitted',
                'to_status' => 'rejected',
            ]);
        } finally {
            $handledIssue->activityLogs()->delete();
            $rejectedIssue->activityLogs()->delete();
            $handledIssue->delete();
            $rejectedIssue->delete();
            $assignee->delete();
        }
    }

    public function test_manager_can_view_full_issue_details_on_mobile(): void
    {
        $reporter = User::query()->where('email', 'warga@hijauku.test')->firstOrFail();
        $tree = Tree::query()->where('code', 'POHON-DEMO-001')->firstOrFail();
        $description = str_pad(
            str_repeat('Uraian masalah lengkap untuk pengujian detail laporan M12. ', 16),
            1000,
            ' x'
        );
        $resolution = str_pad(
            str_repeat('Catatan tindak lanjut lengkap untuk laporan pohon. ', 15),
            1000,
            ' y'
        );
        $fieldStaff = User::factory()->create([
            'name' => 'Petugas UAT M12',
            'role' => UserRole::FieldStaff,
            'is_active' => true,
        ]);
        $submittedIssue = $this->issue($reporter, $tree, 'Laporan M12 dengan status dilaporkan.');
        $inProgressIssue = $this->issue(
            $reporter,
            $tree,
            'Laporan M12 dengan status ditangani.',
            'in_progress'
        );
        $inProgressIssue->forceFill(['assignee_id' => $fieldStaff->getKey()])->save();
        $rejectedIssue = $this->issue(
            $reporter,
            $tree,
            'Laporan M12 dengan status ditolak.',
            'rejected'
        );
        $issue = TreeIssue::query()->create([
            'tree_id' => $tree->getKey(),
            'reporter_id' => $reporter->getKey(),
            'description' => $description,
            'severity' => 'normal',
            'evidence_path' => 'tree-issues/evidence/hjk-042-browser.jpg',
            'status' => 'resolved',
            'resolution' => $resolution,
        ]);
        $issues = [$submittedIssue, $inProgressIssue, $rejectedIssue, $issue];

        try {
            $this->browse(function (Browser $browser) use (
                $description,
                $issues,
                $issue,
                $resolution
            ): void {
                $row = 'tr[wire\\:key$=".table.records.'.$issue->getKey().'"]';

                $browser->resize(1920, 1080)
                    ->visit('/login')
                    ->type('input[type="email"]', 'pengelola@hijauku.test')
                    ->type('input[type="password"]', (string) env('DEMO_PASSWORD', 'demo-hijauku'))
                    ->click('form button[type="submit"]')
                    ->waitForLocation('/app')
                    ->visit('/app/laporan-pohon')
                    ->assertSee('Uraian masalah lengkap untuk pengujian detail laporan M12.')
                    ->assertSee($issues[0]->description)
                    ->assertSee($issues[1]->description)
                    ->assertSee($issues[2]->description)
                    ->assertSeeIn('tr[wire\\:key$=".table.records.'.$issues[0]->getKey().'"]', 'Dilaporkan')
                    ->assertSeeIn('tr[wire\\:key$=".table.records.'.$issues[1]->getKey().'"]', 'Ditangani')
                    ->assertSeeIn('tr[wire\\:key$=".table.records.'.$issues[2]->getKey().'"]', 'Ditolak')
                    ->assertSeeIn($row, 'Selesai')
                    ->assertSee('Semua Status')
                    ->assertSee('Semua Tingkat');

                $this->setViewport($browser, 1920, 1080, false);

                $browser->assertScript('window.innerWidth === 1920')
                    ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
                    ->assertSee('Atur Ulang')
                    ->screenshot('m12-tree-issues-list-desktop');

                $this->setViewport($browser, 390, 844, true);

                $browser->visit('/app/laporan-pohon')
                    ->waitForText('Laporan Masalah Pohon')
                    ->assertSeeIn('tr[wire\\:key$=".table.records.'.$issues[0]->getKey().'"]', 'Dilaporkan')
                    ->assertSeeIn('tr[wire\\:key$=".table.records.'.$issues[1]->getKey().'"]', 'Ditangani')
                    ->assertSeeIn('tr[wire\\:key$=".table.records.'.$issues[2]->getKey().'"]', 'Ditolak')
                    ->assertSeeIn($row, 'Selesai')
                    ->pause(500)
                    ->assertScript('window.innerWidth === 390')
                    ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
                    ->screenshot('m12-tree-issues-list-mobile');

                $browser->with($row, function (Browser $report): void {
                    $report->press('Lihat');
                })
                    ->waitForText('Detail Laporan Masalah Pohon')
                    ->assertScript('Array.from(document.querySelectorAll("textarea")).some((field) => field.value === '.json_encode($description).')')
                    ->assertScript('Array.from(document.querySelectorAll("textarea")).some((field) => field.value === '.json_encode($resolution).')')
                    ->assertScript('window.innerWidth === 390')
                    ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
                    ->screenshot('m12-tree-issues-detail-mobile');
            });
        } finally {
            foreach ($issues as $record) {
                $record->activityLogs()->delete();
                $record->delete();
            }

            $fieldStaff->delete();
        }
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

    private function issue(
        User $reporter,
        Tree $tree,
        string $description,
        string $status = 'submitted'
    ): TreeIssue {
        return TreeIssue::query()->create([
            'tree_id' => $tree->getKey(),
            'reporter_id' => $reporter->getKey(),
            'description' => $description,
            'severity' => 'normal',
            'evidence_path' => 'tree-issues/evidence/hjk-036-browser.jpg',
            'status' => $status,
        ]);
    }
}
