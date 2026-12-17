<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\ActivityRegistration;
use App\Models\CarePlan;
use App\Models\FieldAssignment;
use App\Models\PlantingBatch;
use App\Models\Plot;
use App\Models\Program;
use App\Models\Site;
use App\Models\Tree;
use App\Models\TreeSpecies;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

class StagingDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (getenv('HIJAUKU_SEED_STAGING') !== 'yes') {
            throw new LogicException('Set HIJAUKU_SEED_STAGING=yes untuk membuat data contoh.');
        }

        $password = getenv('HIJAUKU_STAGING_DEMO_PASSWORD');
        if (! is_string($password) || strlen($password) < 20) {
            throw new LogicException('HIJAUKU_STAGING_DEMO_PASSWORD harus memiliki minimal 20 karakter.');
        }

        DB::transaction(function () use ($password): void {
            $accounts = [
                ['name' => 'Pengelola Staging Demo', 'email' => 'pengelola.demo@hijauku.test', 'role' => UserRole::Manager],
                ['name' => 'Petugas Staging Demo', 'email' => 'petugas.demo@hijauku.test', 'role' => UserRole::FieldStaff],
                ['name' => 'Warga Staging Demo', 'email' => 'warga.demo@hijauku.test', 'role' => UserRole::Citizen],
            ];

            foreach ($accounts as $account) {
                if (User::query()->where('email', $account['email'])->exists()) {
                    throw new LogicException('Email demo sudah digunakan: '.$account['email']);
                }
            }

            if (Program::query()->where('name', 'Program Percontohan Staging')->exists()
                || TreeSpecies::query()->where('name', 'Pohon Percontohan Staging')->exists()
                || Tree::query()->where('code', 'STAGING-DEMO-001')->exists()) {
                throw new LogicException('Penanda data demo sudah digunakan. Periksa database sebelum mencoba lagi.');
            }

            $users = [];
            foreach ($accounts as $account) {
                $user = User::query()->firstOrCreate(['email' => $account['email']], [
                    'name' => $account['name'],
                    'password' => Hash::make($password),
                    'role' => $account['role']->value,
                    'is_active' => true,
                ]);
                if (! $user->wasRecentlyCreated) {
                    throw new LogicException('Email demo sudah digunakan: '.$account['email']);
                }
                $users[$account['role']->value] = $user;
            }

            $program = Program::query()->create([
                'name' => 'Program Percontohan Staging',
                'objective' => 'Contoh program untuk demonstrasi aplikasi.',
                'starts_on' => now()->subMonth()->toDateString(),
                'ends_on' => now()->addMonths(6)->toDateString(),
                'created_by' => $users[UserRole::Manager->value]->id,
                'status' => 'active',
            ]);
            $site = Site::query()->create([
                'program_id' => $program->id,
                'name' => 'Lokasi Percontohan Staging',
                'address' => 'Alamat contoh untuk demonstrasi.',
            ]);
            $plot = Plot::query()->create(['site_id' => $site->id, 'code' => 'STAGING-DEMO', 'capacity' => 50, 'status' => 'open']);
            $species = TreeSpecies::query()->create(['name' => 'Pohon Percontohan Staging', 'care_notes' => 'Data contoh.', 'is_active' => true]);
            $batch = PlantingBatch::query()->create(['plot_id' => $plot->id, 'code' => 'STAGING-DEMO', 'planted_on' => now()->subWeeks(2)->toDateString()]);
            $tree = Tree::query()->create([
                'code' => 'STAGING-DEMO-001', 'species_id' => $species->id, 'plot_id' => $plot->id,
                'batch_id' => $batch->id, 'planted_on' => $batch->planted_on, 'initial_condition' => 'healthy',
            ]);
            $activity = Activity::query()->create([
                'site_id' => $site->id, 'title' => 'Kegiatan Perawatan Staging', 'kind' => 'care',
                'starts_at' => now()->addWeek(), 'ends_at' => now()->addWeek()->addHours(2),
                'quota' => 20, 'status' => 'open',
            ]);
            ActivityRegistration::query()->create(['activity_id' => $activity->id, 'user_id' => $users[UserRole::Citizen->value]->id, 'status' => 'registered']);
            $assignment = FieldAssignment::query()->create([
                'activity_id' => $activity->id, 'tree_id' => $tree->id,
                'assignee_id' => $users[UserRole::FieldStaff->value]->id, 'status' => 'assigned', 'due_at' => now()->addWeek(),
            ]);
            CarePlan::query()->create([
                'tree_id' => $tree->id, 'assignment_id' => $assignment->id, 'planned_on' => now()->addDays(3)->toDateString(),
                'action' => 'Penyiraman dan pemeriksaan kondisi pohon.', 'priority' => 'normal', 'status' => 'draft',
            ]);
        });

        $this->command?->info('Data contoh staging dibuat. Kata sandi tidak ditampilkan.');
    }
}
