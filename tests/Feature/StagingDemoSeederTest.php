<?php

namespace Tests\Feature;

use App\Models\ActivityRegistration;
use App\Models\CarePlan;
use App\Models\FieldAssignment;
use App\Models\User;
use Database\Seeders\StagingDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class StagingDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        putenv('HIJAUKU_SEED_STAGING');
        putenv('HIJAUKU_STAGING_DEMO_PASSWORD');
        parent::tearDown();
    }

    public function test_staging_seed_requires_explicit_opt_in(): void
    {
        putenv('HIJAUKU_SEED_STAGING');
        $this->expectException(LogicException::class);
        $this->seed(StagingDemoSeeder::class);
    }

    public function test_staging_seed_creates_linked_demo_records(): void
    {
        putenv('HIJAUKU_SEED_STAGING=yes');
        putenv('HIJAUKU_STAGING_DEMO_PASSWORD=Long-random-example-password');
        $this->seed(StagingDemoSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('programs', 1);
        $this->assertDatabaseCount('trees', 1);
        $this->assertDatabaseCount('activity_registrations', 1);
        $this->assertDatabaseCount('field_assignments', 1);
        $this->assertDatabaseCount('care_plans', 1);
        $user = User::query()->where('email', 'pengelola.demo@hijauku.test')->firstOrFail();
        $this->assertTrue(Hash::check('Long-random-example-password', $user->password));
        $assignment = FieldAssignment::query()->firstOrFail();
        $this->assertSame('petugas.demo@hijauku.test', $assignment->assignee->email);
        $this->assertSame($assignment->tree_id, CarePlan::query()->firstOrFail()->tree_id);
        $this->assertSame('warga.demo@hijauku.test', ActivityRegistration::query()->firstOrFail()->user->email);
    }

    public function test_staging_seed_rejects_short_password(): void
    {
        putenv('HIJAUKU_SEED_STAGING=yes');
        putenv('HIJAUKU_STAGING_DEMO_PASSWORD=short');
        $this->expectException(LogicException::class);
        $this->seed(StagingDemoSeeder::class);
    }

    public function test_existing_email_is_not_changed_and_transaction_is_rolled_back(): void
    {
        User::factory()->create(['email' => 'petugas.demo@hijauku.test', 'name' => 'Existing user']);
        putenv('HIJAUKU_SEED_STAGING=yes');
        putenv('HIJAUKU_STAGING_DEMO_PASSWORD=Long-random-example-password');

        try {
            $this->seed(StagingDemoSeeder::class);
            $this->fail('The conflicting email must stop the seed.');
        } catch (LogicException) {
            $this->assertDatabaseCount('users', 1);
            $this->assertDatabaseCount('programs', 0);
            $this->assertDatabaseHas('users', ['email' => 'petugas.demo@hijauku.test', 'name' => 'Existing user']);
        }
    }
}
