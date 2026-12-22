<?php

namespace App\Actions\Adoptions;

use App\Models\AdoptionRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class WithdrawAdoptionRequestAction
{
    public function handle(
        User $actor,
        AdoptionRequest $request
    ): AdoptionRequest {
        return DB::transaction(function () use ($actor, $request): AdoptionRequest {
            $lockedRequest = AdoptionLocks::submittedRequest($actor, $request, 'withdraw');
            $oldStatus = $lockedRequest->status;

            $lockedRequest->update(['status' => 'withdrawn']);

            $lockedRequest->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'adoption_request.withdrawn',
                'from_status' => $oldStatus,
                'to_status' => 'withdrawn',
            ]);

            return $lockedRequest;
        });
    }
}
