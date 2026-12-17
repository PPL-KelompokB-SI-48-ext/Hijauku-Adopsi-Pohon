<?php

namespace Tests\Feature;

use App\Actions\Activities\CancelActivity;
use App\Actions\FieldAssignments\ConfirmFieldAssignment;
use App\Actions\FieldAssignments\CreateFieldAssignment;
use App\Actions\FieldAssignments\RejectFieldAssignment;
use App\Actions\FieldAssignments\UpdateFieldAssignment;
use App\Actions\Trees\UpdateTree;
use App\Enums\UserRole;
use App\Filament\Manager\Resources\Activities\Pages\ListActivities;
use App\Models\Activity;
use App\Models\ActivityRegistration;
use App\Models\FieldAssignment;
use App\Models\Plot;
use App\Models\Tree;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class ActivityAssignmentCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancellation_is_atomic_and_preserves_completed_rejected_and_unrelated_assignments(): void
    {
        [$manager, $staff, $activity, $tree] = $this->fixtures();
        $unrelated = $activity->replicate();
        $unrelated->save();
        $rows = [];
        foreach (['assigned', 'confirmed', 'completed', 'rejected'] as $status) {
            $rows[$status] = $this->assign($activity, $tree, $staff, $status);
        }
        $independent = $this->assign($unrelated, $tree, $staff, 'assigned');
        $citizen = User::factory()->create(['role' => UserRole::Citizen, 'is_active' => true]);
        $registration = $activity->registrations()->create(['user_id' => $citizen->id, 'status' => 'registered']);
        $reason = 'Lahan tergenang dan kegiatan dibatalkan.';
        $staleActivity = clone $activity;

        app(CancelActivity::class)->handle($manager, $activity, ['reason' => $reason]);

        foreach (FieldAssignment::UNFINISHED_STATUSES as $status) {
            $assignment = $rows[$status]->refresh();
            $this->assertSame(FieldAssignment::STATUS_CANCELLED, $assignment->status);
            $log = $assignment->activityLogs()->where('action', 'field_assignment.cancelled')->sole();
            $this->assertSame($status, $log->from_status);
            $this->assertSame(FieldAssignment::STATUS_CANCELLED, $log->to_status);
            $this->assertSame($manager->id, $log->actor_id);
            $this->assertSame($reason, $log->metadata['reason']);
        }

        $this->assertSame('completed', $rows['completed']->refresh()->status);
        $this->assertSame('rejected', $rows['rejected']->refresh()->status);
        $this->assertSame('assigned', $independent->refresh()->status);
        $this->assertSame('cancelled', $activity->refresh()->status);
        $this->assertSame('cancelled', $registration->refresh()->status);
        $this->assertSame(2, $activity->activityLogs()->where('action', 'activity.cancelled')->sole()->metadata['affected_assignments']);
        $this->assertEqualsCanonicalizing([$rows['assigned']->id, $rows['confirmed']->id], $staff->notifications->map(fn ($n) => $n->data['assignment_id'])->all());
        $this->assertSame(['Penugasan Dibatalkan'], $staff->notifications->map(fn ($n) => $n->data['title'])->unique()->values()->all());

        $this->rejectsField(fn () => app(CancelActivity::class)->handle($manager, $staleActivity, ['reason' => $reason]), 'status');
        $this->assertSame(2, $staff->notifications()->count());
        $this->assertSame(1, $rows['confirmed']->activityLogs()->count());

        $target = Plot::factory()->create(['capacity' => 8, 'status' => 'open']);
        $correction = ['plot_id' => $target->id, 'reason' => 'Koreksi lokasi dari survei ulang.'];
        $this->rejectsField(fn () => app(UpdateTree::class)->handle($manager, $tree, $correction), 'plot_id');
        app(CancelActivity::class)->handle($manager, $unrelated, ['reason' => $reason]);
        app(UpdateTree::class)->handle($manager, $tree, $correction);
        $this->assertSame($target->id, $tree->refresh()->plot_id);
    }

    public function test_stale_staff_forms_and_manager_edits_cannot_revive_cancelled_work(): void
    {
        [$manager, $staff, $activity, $tree] = $this->fixtures();
        $liveActivity = $activity->replicate();
        $liveActivity->save();
        $stale = $this->assign($activity, $tree, $staff, 'assigned');
        $live = $this->assign($liveActivity, $tree, $staff, 'assigned');
        app(CancelActivity::class)->handle($manager, $activity, ['reason' => 'Kegiatan batal karena cuaca.']);

        $this->rejectsField(fn () => app(ConfirmFieldAssignment::class)->handle($staff, $stale), 'status');
        $this->rejectsField(fn () => app(RejectFieldAssignment::class)->handle($staff, $stale, 'Jadwal berubah.'), 'status');
        $attrs = [
            'activity_id' => $activity->id,
            'tree_id' => $tree->id,
            'assignee_id' => $staff->id,
            'due_at' => now()->addDay()->toDateTimeString(),
            'reason' => 'Uji perubahan jadwal.',
        ];
        $this->rejectsField(fn () => app(CreateFieldAssignment::class)->handle($manager, $attrs), 'activity_id');
        $this->rejectsField(fn () => app(UpdateFieldAssignment::class)->handle($manager, $live, $attrs), 'activity_id');
        $attrs['activity_id'] = $liveActivity->id;
        $this->rejectsField(fn () => app(UpdateFieldAssignment::class)->handle($manager, $stale, $attrs), 'status');
        $this->assertSame('cancelled', $stale->refresh()->status);
        $this->assertSame('assigned', $live->refresh()->status);
        $this->assertSame(1, $stale->activityLogs()->count());
        $this->assertSame(0, $live->activityLogs()->count());
    }

    public function test_failure_during_cascade_restores_event_registration_assignment_and_audit(): void
    {
        [$manager, $staff, $activity, $tree] = $this->fixtures();
        $assignment = $this->assign($activity, $tree, $staff, 'assigned');
        $citizen = User::factory()->create(['role' => UserRole::Citizen, 'is_active' => true]);
        $registration = $activity->registrations()->create(['user_id' => $citizen->id, 'status' => 'registered']);
        Event::listen(NotificationSending::class, fn () => throw new RuntimeException('Dummy notification failure'));

        try {
            app(CancelActivity::class)->handle($manager, $activity, ['reason' => 'Kegiatan batal karena cuaca.']);
            $this->fail('Expected a notification error.');
        } catch (RuntimeException $e) {
            $this->assertSame('Dummy notification failure', $e->getMessage());
        }

        $this->assertSame('open', $activity->refresh()->status);
        $this->assertSame('registered', $registration->refresh()->status);
        $this->assertSame('assigned', $assignment->refresh()->status);
        $this->assertSame(0, $assignment->activityLogs()->count());
        $this->assertSame(0, $activity->activityLogs()->count());
        $this->assertSame(0, $staff->notifications()->count());
    }

    public function test_compatible_recovery_pauses_new_cancellation_without_reviving_cancelled_assignments(): void
    {
        [$manager, $staff, $activity, $tree] = $this->fixtures();
        $live = $activity->replicate();
        $live->title = 'Kegiatan aktif saat pemulihan';
        $live->save();
        $cancelledAssignment = $this->assign($activity, $tree, $staff, 'assigned');
        $liveAssignment = $this->assign($live, $tree, $staff, 'assigned');
        $reason = 'Kegiatan batal karena cuaca.';

        config(['hijauku.activity_cancellation_enabled' => true]);
        app(CancelActivity::class)->handle($manager, $activity, ['reason' => $reason]);
        $noticeCount = $staff->notifications()->count();

        config(['hijauku.activity_cancellation_enabled' => false]);
        $this->actingAs($manager);
        Filament::setCurrentPanel('app');
        Livewire::test(ListActivities::class)->assertTableActionHidden('cancel', $live);
        $this->rejectsField(fn () => app(CancelActivity::class)->handle($manager, $live, ['reason' => $reason]), 'reason');
        $this->rejectsField(fn () => app(ConfirmFieldAssignment::class)->handle($staff, $cancelledAssignment), 'status');
        $this->rejectsField(fn () => app(UpdateFieldAssignment::class)->handle($manager, $cancelledAssignment, [
            'activity_id' => $live->id,
            'tree_id' => $tree->id,
            'assignee_id' => $staff->id,
            'due_at' => now()->addDay()->toDateTimeString(),
            'reason' => 'Uji pemindahan jadwal.',
        ]), 'status');
        $this->assertSame('open', $live->refresh()->status);
        $this->assertSame(0, $live->activityLogs()->count());
        $this->assertSame('assigned', $liveAssignment->refresh()->status);
        $this->assertSame('cancelled', $cancelledAssignment->refresh()->status);
        $this->assertSame($reason, $cancelledAssignment->activityLogs()->sole()->metadata['reason']);
        $this->assertSame($noticeCount, $staff->notifications()->count());
        app(ConfirmFieldAssignment::class)->handle($staff, $liveAssignment);
        $this->assertSame('confirmed', $liveAssignment->refresh()->status);

        config(['hijauku.activity_cancellation_enabled' => true]);
        Livewire::test(ListActivities::class)->assertTableActionVisible('cancel', $live);
        app(CancelActivity::class)->handle($manager, $live, ['reason' => $reason]);
        $this->assertSame('cancelled', $liveAssignment->refresh()->status);
    }

    private function rejectsField(callable $attempt, string $field): void
    {
        try {
            $attempt();
            $this->fail('Expected validation error for '.$field);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    private function fixtures(): array
    {
        $manager = User::factory()->create(['role' => UserRole::Manager, 'is_active' => true]);
        $staff = User::factory()->create(['role' => UserRole::FieldStaff, 'is_active' => true]);
        $plot = Plot::factory()->create(['capacity' => 8, 'status' => 'open']);
        $tree = Tree::factory()->create(['plot_id' => $plot->id]);
        $activity = Activity::query()->create([
            'site_id' => $plot->site_id,
            'title' => 'Uji pembatalan kegiatan',
            'kind' => 'care',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(2),
            'quota' => 5,
            'status' => 'open',
        ]);

        return [$manager, $staff, $activity, $tree];
    }

    private function assign(Activity $activity, Tree $tree, User $staff, string $status): FieldAssignment
    {
        return $activity->fieldAssignments()->create([
            'tree_id' => $tree->id,
            'assignee_id' => $staff->id,
            'status' => $status,
            'due_at' => now()->addDays(2),
        ]);
    }
}
