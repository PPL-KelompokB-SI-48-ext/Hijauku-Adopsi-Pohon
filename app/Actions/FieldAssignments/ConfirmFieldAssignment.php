<?php

namespace App\Actions\FieldAssignments;

use App\Models\Activity;
use App\Models\FieldAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ConfirmFieldAssignment
{
    /**
     * Confirm a field assignment owned by the acting field staff.
     */
    public function handle(User $actor, FieldAssignment $assignment, ?string $note = null): FieldAssignment
    {
        $note = $note !== null ? trim($note) : null;

        return DB::transaction(function () use ($actor, $assignment, $note): FieldAssignment {
            // Match cancellation's lock order: activity before the assignment.
            $activity = Activity::query()->lockForUpdate()->findOrFail($assignment->activity_id);
            $lockedAssignment = FieldAssignment::query()
                ->lockForUpdate()
                ->findOrFail($assignment->getKey());

            Gate::forUser($actor)->authorize('confirm', $lockedAssignment);

            if ((int) $lockedAssignment->activity_id !== (int) $activity->getKey()) {
                throw ValidationException::withMessages([
                    'status' => 'Penugasan telah berubah. Muat ulang halaman sebelum mencoba lagi.',
                ]);
            }

            if ($activity->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => 'Kegiatan ini sudah dibatalkan.',
                ]);
            }

            if ($lockedAssignment->status !== FieldAssignment::STATUS_ASSIGNED) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya penugasan berstatus ditugaskan yang dapat dikonfirmasi.',
                ]);
            }

            $confirmedAt = now();

            $lockedAssignment->forceFill([
                'status' => FieldAssignment::STATUS_CONFIRMED,
            ])->save();

            $metadata = [
                'confirmed_at' => $confirmedAt->toIso8601String(),
                'activity_id' => $lockedAssignment->activity_id,
                'tree_id' => $lockedAssignment->tree_id,
                'assignee_id' => $lockedAssignment->assignee_id,
            ];

            if ($note !== null && $note !== '') {
                $metadata['note'] = $note;
            }

            $lockedAssignment->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'field_assignment.confirmed',
                'from_status' => FieldAssignment::STATUS_ASSIGNED,
                'to_status' => FieldAssignment::STATUS_CONFIRMED,
                'metadata' => $metadata,
            ]);

            return $lockedAssignment->refresh();
        });
    }
}
