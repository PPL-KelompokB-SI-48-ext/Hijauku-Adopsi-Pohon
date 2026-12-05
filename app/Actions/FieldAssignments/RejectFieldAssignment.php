<?php

namespace App\Actions\FieldAssignments;

use App\Models\FieldAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RejectFieldAssignment
{
    /**
     * Reject a field assignment and return it to the manager with a reason.
     */
    public function handle(User $actor, FieldAssignment $assignment, string $reason): FieldAssignment
    {
        $reason = trim($reason);

        return DB::transaction(function () use ($actor, $assignment, $reason): FieldAssignment {
            $lockedAssignment = FieldAssignment::query()
                ->lockForUpdate()
                ->findOrFail($assignment->getKey());

            Gate::forUser($actor)->authorize('reject', $lockedAssignment);

            Validator::make(['reason' => $reason], [
                'reason' => ['required', 'string', 'max:1000'],
            ], [
                'reason.required' => 'Alasan penolakan penugasan wajib diisi.',
                'reason.max' => 'Alasan penolakan maksimal 1000 karakter.',
            ])->validate();

            if ($lockedAssignment->status !== FieldAssignment::STATUS_ASSIGNED) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya penugasan berstatus ditugaskan yang dapat ditolak.',
                ]);
            }

            $rejectedAt = now();

            $lockedAssignment->forceFill([
                'status' => FieldAssignment::STATUS_REJECTED,
            ])->save();

            $lockedAssignment->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'field_assignment.rejected',
                'from_status' => FieldAssignment::STATUS_ASSIGNED,
                'to_status' => FieldAssignment::STATUS_REJECTED,
                'metadata' => [
                    'reason' => $reason,
                    'rejected_at' => $rejectedAt->toIso8601String(),
                    'returned_to_manager' => true,
                    'activity_id' => $lockedAssignment->activity_id,
                    'tree_id' => $lockedAssignment->tree_id,
                    'assignee_id' => $lockedAssignment->assignee_id,
                ],
            ]);

            return $lockedAssignment->refresh();
        });
    }
}
