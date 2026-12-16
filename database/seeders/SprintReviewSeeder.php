<?php

namespace Database\Seeders;

use App\Actions;
use App\Enums\UserRole;
use App\Models\Program;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Throwable;

/** Skenario tambahan untuk demo kelas. Tidak dijalankan oleh DatabaseSeeder. */
class SprintReviewSeeder extends Seeder
{
    private const PROGRAM = 'Taman Cempaka - Simulasi Sprint 2';

    public function run(): void
    {
        if (! app()->environment('testing') && getenv('HIJAUKU_REVIEW_SEED') !== 'yes') {
            throw new LogicException('Data simulasi hanya untuk server demo yang disetujui.');
        }

        $paths = [];
        try {
            DB::transaction(function () use (&$paths): void {
                $manager = $this->account('pengelola', UserRole::Manager);
                $staff = $this->account('petugas', UserRole::FieldStaff);
                $citizen = $this->account('warga', UserRole::Citizen);
                if (Program::query()->where('name', self::PROGRAM)->exists()) {
                    $this->command?->info('Simulasi sudah ada. Data dan hasil demo sebelumnya dipertahankan.');

                    return;
                }

                $trees = $this->inventory($manager, $staff);
                $this->adoptions($manager, $citizen, $trees);
                $this->fieldWork($manager, $staff, $citizen, $trees);

                foreach ([
                    [$citizen, $trees[1], 'Beberapa daun mulai menguning.', 'normal'],
                    [$staff, $trees[2], 'Penyangga batang perlu diperkuat.', 'high'],
                    [$citizen, $trees[1], 'Mulsa di sekitar akar menipis.', 'low'],
                ] as $index => [$actor, $tree, $description, $severity]) {
                    $issue = app(Actions\TreeIssues\CreateTreeIssue::class)->handle($actor, [
                        'tree_id' => $tree->id,
                        'description' => $description,
                        'severity' => $severity,
                        'evidence' => new UploadedFile(__DIR__.'/review-example.png', 'simulasi.png', test: true),
                    ]);
                    $paths[] = $issue->evidence_path;
                    if ($index > 0) {
                        $issue = app(Actions\TreeIssues\HandleTreeIssue::class)->handle($manager, $issue, ['assignee_id' => $staff->id]);
                    }
                    if ($index === 2) {
                        app(Actions\TreeIssues\ResolveTreeIssue::class)->handle($staff, $issue, 'Mulsa sudah ditambahkan kembali.');
                    }
                }
            });
        } catch (Throwable $error) {
            if ($paths !== []) {
                Storage::disk('private')->delete($paths);
            }

            throw $error;
        }
    }

    private function account(string $name, UserRole $role): User
    {
        return User::query()->where('email', $name.'@hijauku.test')->where('role', $role->value)
            ->where('is_active', true)->lockForUpdate()->sole();
    }

    /** @return array<int, Tree> */
    private function inventory(User $manager, User $staff): array
    {
        app(Actions\Programs\CreateDraftProgram::class)->handle($manager, [
            'name' => 'Kebun Sekolah (Simulasi)', 'objective' => 'Menyiapkan taman belajar di halaman sekolah.',
            'starts_on' => today()->toDateString(), 'ends_on' => today()->addMonths(3)->toDateString(),
        ]);
        $finished = app(Actions\Programs\CreateDraftProgram::class)->handle($manager, [
            'name' => 'Taman Baca (Simulasi)', 'objective' => 'Menutup rangkaian penanaman di taman baca.',
            'starts_on' => today()->subMonth()->toDateString(), 'ends_on' => today()->toDateString(),
        ]);
        app(Actions\Programs\ActivateProgram::class)->handle($manager, $finished, 'Contoh program pada hari terakhir pelaksanaan.');

        $program = app(Actions\Programs\CreateDraftProgram::class)->handle($manager, [
            'name' => self::PROGRAM, 'objective' => 'Menambah pohon peneduh di sepanjang jalur pejalan kaki.',
            'starts_on' => today()->subMonths(3)->toDateString(), 'ends_on' => today()->addYear()->toDateString(),
        ]);
        app(Actions\Programs\ActivateProgram::class)->handle($manager, $program, 'Lokasi simulasi siap ditanami.');
        $site = app(Actions\Sites\CreateSite::class)->handle($manager, [
            'program_id' => $program->id, 'name' => 'Taman Cempaka', 'address' => 'Jalur pejalan kaki sisi utara (simulasi)',
        ]);
        app(Actions\Sites\CreateSite::class)->handle($manager, [
            'program_id' => $program->id, 'name' => 'Lokasi Cadangan (Simulasi)', 'address' => 'Jalur selatan, belum memiliki petak.',
        ]);
        $plot = app(Actions\Plots\CreatePlot::class)->handle($manager, ['site_id' => $site->id, 'code' => 'CEM-A', 'capacity' => 10]);
        app(Actions\Plots\CreatePlot::class)->handle($manager, ['site_id' => $site->id, 'code' => 'CEM-B', 'capacity' => 12]);
        $planted = today()->subMonths(2)->toDateString();
        $batch = app(Actions\PlantingBatches\CreatePlantingBatch::class)->handle($staff, [
            'plot_id' => $plot->id, 'code' => 'CEM-TANAM-01', 'planted_on' => $planted,
        ]);
        $species = [];
        foreach (['Ketapang Kencana', 'Mahoni'] as $name) {
            $species[] = app(Actions\TreeSpecies\CreateTreeSpecies::class)->handle($manager, [
                'name' => $name.' (Simulasi)', 'care_notes' => 'Periksa kelembapan tanah sebelum menyiram.',
            ]);
        }
        $trees = [];
        foreach (range(1, 9) as $number) {
            $trees[$number] = app(Actions\Trees\CreateTree::class)->handle($staff, [
                'plot_id' => $plot->id, 'batch_id' => $batch->id, 'code' => sprintf('CEM-%02d', $number),
                'species_id' => $species[($number - 1) % 2]->id, 'planted_on' => $planted, 'initial_condition' => 'baik',
            ]);
        }

        return $trees;
    }

    /** @param array<int, Tree> $trees */
    private function adoptions(User $manager, User $citizen, array $trees): void
    {
        foreach ([1, 2, 3, 4] as $number) {
            $request = app(Actions\Adoptions\CreateAdoptionRequestAction::class)->handle($citizen, [
                'tree_id' => $trees[$number]->id, 'reason' => 'Ingin ikut merawat jalur hijau di sekitar rumah.',
            ]);
            if ($number === 4) {
                continue;
            }
            $request = app(Actions\Adoptions\DecideAdoptionRequestAction::class)->handle($manager, $request, ['decision' => 'approved']);
            if ($number === 3) {
                continue;
            }
            $agreement = app(Actions\Adoptions\CreateAdoptionAgreementAction::class)->handle($manager, [
                'request_id' => $request->id, 'starts_on' => today()->toDateString(), 'ends_on' => today()->addYear()->toDateString(),
                'terms' => 'Pantau kondisi pohon setiap bulan dan laporkan masalah kepada pengelola.',
            ]);
            if ($number === 1) {
                app(Actions\Adoptions\AcceptAdoptionAgreementAction::class)->handle($citizen, $agreement);
            }
        }
    }

    /** @param array<int, Tree> $trees */
    private function fieldWork(User $manager, User $staff, User $citizen, array $trees): void
    {
        foreach ([4, 7] as $days) {
            $start = today()->addDays($days)->setTime(8, 0);
            $activity = app(Actions\Activities\CreateDraftActivity::class)->handle($manager, [
                'site_id' => $trees[1]->plot->site_id, 'title' => $days === 4 ? 'Rawat Taman Cempaka' : 'Pantau Taman Cempaka',
                'kind' => 'care', 'quota' => 10, 'starts_at' => $start->toDateTimeString(), 'ends_at' => $start->copy()->addHours(2)->toDateTimeString(),
            ]);
            $activity = app(Actions\Activities\OpenActivity::class)->handle($manager, $activity);
            if ($days === 7) {
                continue;
            }
            app(Actions\Activities\RegisterForActivity::class)->handle($citizen, $activity);
            foreach ([1, 2, 3] as $number) {
                $assignment = app(Actions\FieldAssignments\CreateFieldAssignment::class)->handle($manager, [
                    'tree_id' => $trees[$number]->id, 'activity_id' => $activity->id, 'assignee_id' => $staff->id,
                    'due_at' => $start->copy()->addHours(2)->toDateTimeString(),
                ]);
                if ($number !== 3) {
                    app(Actions\FieldAssignments\ConfirmFieldAssignment::class)->handle($staff, $assignment);
                }
            }
        }
        app(Actions\CarePlans\CreateCarePlan::class)->handle($manager, [
            'tree_id' => $trees[2]->id, 'planned_on' => today()->addDays(4)->toDateString(),
            'action' => 'Perkuat penyangga batang.', 'priority' => 'high',
        ]);
        foreach ([1, 2] as $number) {
            $record = app(Actions\CareRecords\CreateCareRecord::class)->handle($staff, [
                'tree_id' => $trees[$number]->id, 'performed_on' => today()->toDateString(), 'action' => 'Menyiram dan membersihkan gulma.',
            ]);
            if ($number === 1) {
                app(Actions\CareRecords\VerifyCareRecord::class)->handle($manager, $record);
            }
        }
        foreach ([28, 14, 0] as $days) {
            $observation = app(Actions\GrowthObservations\CreateGrowthObservation::class)->handle($staff, [
                'tree_id' => $trees[1]->id, 'observed_on' => today()->subDays($days)->toDateString(),
                'height_cm' => 124 - $days / 2, 'diameter_cm' => 4.2 - $days / 70, 'condition' => 'healthy',
            ]);
            if ($days > 0) {
                app(Actions\GrowthObservations\VerifyGrowthObservation::class)->handle($manager, $observation);
            }
        }
    }
}
