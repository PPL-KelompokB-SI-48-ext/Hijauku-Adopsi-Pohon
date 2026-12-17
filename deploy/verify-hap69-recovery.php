<?php

declare(strict_types=1);

use App\Actions\Activities\CancelActivity;
use App\Actions\FieldAssignments\ConfirmFieldAssignment;
use App\Actions\FieldAssignments\UpdateFieldAssignment;
use App\Models\Activity;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$ensure = static function (bool $passed, string $message): void {
    if (! $passed) {
        throw new RuntimeException($message);
    }
};
$ensure($app->environment('testing') && DB::connection()->getDriverName() === 'pgsql'
    && DB::connection()->getDatabaseName() === 'hijauku_hap69_ci'
    && preg_match('/^hijauku-hap69-ci-\d+-db$/', (string) config('database.connections.pgsql.host')) === 1,
    'Expected disposable PostgreSQL fixture');
$mode = getenv('HAP69_VERIFY_PHASE');
$ensure(in_array($mode, ['active', 'paused'], true), 'Unknown fixture phase');
$ensure(config('hijauku.activity_cancellation_enabled') === ($mode === 'active'), 'Unexpected cancellation mode');
$manager = User::whereEmail('pengelola@hijauku.test')->sole();
$staff = User::whereEmail('petugas@hijauku.test')->sole();
$activity = Activity::whereTitle('Kegiatan Perawatan Demo')->sole();
$tree = Tree::whereCode('POHON-DEMO-001')->sole();
$reason = 'Lokasi tergenang akibat hujan deras.';

if ($mode === 'active') {
    $other = $activity->replicate();
    $other->title = 'HAP-69 isolated active fixture';
    $other->save();
    foreach ([$activity, $other] as $event) {
        $event->fieldAssignments()->create([
            'tree_id' => $tree->id,
            'assignee_id' => $staff->id,
            'status' => 'assigned',
            'due_at' => now()->addDay(),
        ]);
    }
    app(CancelActivity::class)->handle($manager, $activity, ['reason' => $reason]);
    $ensure($activity->fieldAssignments()->sole()->status === 'cancelled', 'Active slot did not persist cancellation');
    echo "Active slot persisted a cancelled assignment.\n";

    exit;
}

$other = Activity::whereTitle('HAP-69 isolated active fixture')->sole();
$cancelled = $activity->fieldAssignments()->sole();
$stillActive = $other->fieldAssignments()->sole();
$notices = $staff->notifications()->count();
$reject = static function (callable $attempt, string $field) use ($ensure): void {
    try {
        $attempt();
    } catch (ValidationException $exception) {
        $ensure(array_key_exists($field, $exception->errors()), 'Unexpected validation error');

        return;
    }
    throw new RuntimeException('Paused slot accepted a disallowed operation');
};

$reject(fn () => app(CancelActivity::class)->handle($manager, $other, ['reason' => $reason]), 'reason');
$reject(fn () => app(ConfirmFieldAssignment::class)->handle($staff, $cancelled), 'status');
$reject(fn () => app(UpdateFieldAssignment::class)->handle($manager, $cancelled, [
    'activity_id' => $other->id,
    'tree_id' => $tree->id,
    'assignee_id' => $staff->id,
    'due_at' => now()->addDay()->toDateTimeString(),
    'reason' => 'Reassignment regression check.',
]), 'status');

$ensure($other->refresh()->status === 'open' && $stillActive->refresh()->status === 'assigned', 'Paused cancellation mutated active records');
$ensure($cancelled->refresh()->status === 'cancelled', 'Cancelled record was reactivated');
$ensure($cancelled->activityLogs()->sole()->metadata['reason'] === $reason, 'Cancellation history changed');
$ensure($staff->notifications()->count() === $notices, 'Rejected operations sent notifications');
app(ConfirmFieldAssignment::class)->handle($staff, $stillActive);
$ensure($stillActive->refresh()->status === 'confirmed', 'Normal confirmation no longer works');
echo "Paused slot preserved status and audit and accepted normal confirmation.\n";
