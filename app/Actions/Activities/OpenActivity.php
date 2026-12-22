<?php

namespace App\Actions\Activities;

use App\Actions\Activities\Concerns\ValidatesActivityQuota;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OpenActivity
{
    use ValidatesActivityQuota;

    /**
     * Open a draft activity with an optional quota limit and record the audit event.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, Activity $activity, array $attributes = []): Activity
    {
        Gate::forUser($actor)->authorize('open', $activity);

        if ($activity->status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => 'Hanya kegiatan berstatus draf yang bisa dibuka.',
            ]);
        }

        [$newQuota, $registeredCount, $confirmed] = $this->validateQuotaUpdate(
            $activity,
            $attributes,
            keepExistingIfMissing: true,
        );

        return DB::transaction(function () use ($actor, $activity, $newQuota, $registeredCount, $confirmed): Activity {
            $fromStatus = $activity->status;
            $oldQuota = $activity->quota;

            $activity->forceFill([
                'status' => 'open',
                'quota' => $newQuota,
            ])->save();

            $activity->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'activity.opened',
                'from_status' => $fromStatus,
                'to_status' => 'open',
                'metadata' => [
                    'old_quota' => $oldQuota,
                    'new_quota' => $newQuota,
                    'registrations_count' => $registeredCount,
                    'confirmed_change' => $confirmed,
                ],
            ]);

            return $activity;
        });
    }
}
