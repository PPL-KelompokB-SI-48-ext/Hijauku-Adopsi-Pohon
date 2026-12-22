<?php

namespace App\Actions\Activities;

use App\Actions\Activities\Concerns\ValidatesActivityQuota;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateActivityQuota
{
    use ValidatesActivityQuota;

    /**
     * Update an activity's quota with confirmation check if participants already registered.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, Activity $activity, array $attributes): Activity
    {
        Gate::forUser($actor)->authorize('updateQuota', $activity);

        [$newQuota, $registeredCount, $confirmed] = $this->validateQuotaUpdate($activity, $attributes);

        return DB::transaction(function () use ($actor, $activity, $newQuota, $registeredCount, $confirmed): Activity {
            $oldQuota = $activity->quota;

            $activity->forceFill([
                'quota' => $newQuota,
            ])->save();

            $activity->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'activity.quota_updated',
                'from_status' => $activity->status,
                'to_status' => $activity->status,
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
