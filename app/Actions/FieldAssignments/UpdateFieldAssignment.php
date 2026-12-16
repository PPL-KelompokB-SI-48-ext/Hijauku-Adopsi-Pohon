<?php

namespace App\Actions\FieldAssignments;

use App\Models\Activity;
use App\Models\FieldAssignment;
use App\Models\Tree;
use App\Models\User;
use App\Notifications\FieldAssignmentUpdatedNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UpdateFieldAssignment
{
    /**
     * Update a field assignment with reason, audit log, and old-assignee notification.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, FieldAssignment $assignment, array $attributes): FieldAssignment
    {
        Gate::forUser($actor)->authorize('update', $assignment);

        $data = $this->validateAttributes($attributes);

        $dueAt = Carbon::parse($data['due_at']);
        if ($dueAt->lt(now()->subMinute())) {
            throw ValidationException::withMessages([
                'due_at' => 'Tenggat penugasan tidak boleh berada di masa lalu.',
            ]);
        }

        $newAssignee = User::query()->findOrFail($data['assignee_id']);
        if (! $newAssignee->isFieldStaff()) {
            throw ValidationException::withMessages([
                'assignee_id' => 'Petugas yang dipilih harus memiliki peran petugas lapangan.',
            ]);
        }

        $tree = Tree::query()->with('plot')->findOrFail($data['tree_id']);

        return DB::transaction(function () use (
            $actor,
            $assignment,
            $data,
            $dueAt,
            $tree,
            $newAssignee,
        ): FieldAssignment {
            // Lock both activities in a stable order before locking their assignment.
            $activities = Activity::query()
                ->whereKey([(int) $assignment->activity_id, (int) $data['activity_id']])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $activity = $activities->get((int) $data['activity_id']);
            $lockedAssignment = FieldAssignment::query()
                ->with(['activity', 'tree', 'assignee'])
                ->lockForUpdate()
                ->findOrFail($assignment->getKey());

            Gate::forUser($actor)->authorize('update', $lockedAssignment);

            if ($lockedAssignment->status === FieldAssignment::STATUS_COMPLETED) {
                throw ValidationException::withMessages([
                    'status' => 'Penugasan yang sudah selesai tidak dapat diubah.',
                ]);
            }

            if ((int) $lockedAssignment->activity_id !== (int) $assignment->activity_id) {
                throw ValidationException::withMessages([
                    'status' => 'Penugasan telah berubah. Muat ulang halaman sebelum mencoba lagi.',
                ]);
            }

            if ($lockedAssignment->status === FieldAssignment::STATUS_CANCELLED
                || $activities->get((int) $lockedAssignment->activity_id)?->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => 'Penugasan pada kegiatan yang sudah dibatalkan tidak dapat diubah.',
                ]);
            }

            if (! $activity || $activity->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'activity_id' => 'Kegiatan yang sudah dibatalkan tidak dapat menerima penugasan.',
                ]);
            }

            if (! $tree->plot || (int) $tree->plot->site_id !== (int) $activity->site_id) {
                throw ValidationException::withMessages([
                    'tree_id' => 'Pohon yang dipilih harus berada di lokasi kegiatan yang sama.',
                ]);
            }

            $fromStatus = $lockedAssignment->status;
            $oldAssignee = $lockedAssignment->assignee;
            $oldActivity = $lockedAssignment->activity;
            $oldTree = $lockedAssignment->tree;

            $reassigned = (int) $lockedAssignment->assignee_id !== (int) $newAssignee->getKey();
            $scopeChanged = (int) $lockedAssignment->activity_id !== (int) $activity->getKey()
                || (int) $lockedAssignment->tree_id !== (int) $tree->getKey();
            $dueAtChanged = $lockedAssignment->due_at?->format('Y-m-d H:i:s') !== $dueAt->format('Y-m-d H:i:s');

            $toStatus = ($reassigned || $scopeChanged || $fromStatus === FieldAssignment::STATUS_REJECTED)
                ? FieldAssignment::STATUS_ASSIGNED
                : $fromStatus;

            if (! $reassigned && ! $scopeChanged && ! $dueAtChanged && $fromStatus === $toStatus) {
                return $lockedAssignment;
            }

            $before = [
                'activity_id' => $lockedAssignment->activity_id,
                'activity_title' => $oldActivity?->title,
                'tree_id' => $lockedAssignment->tree_id,
                'tree_code' => $oldTree?->code,
                'assignee_id' => $lockedAssignment->assignee_id,
                'assignee_name' => $oldAssignee?->name,
                'due_at' => $lockedAssignment->due_at?->toIso8601String(),
                'status' => $fromStatus,
            ];

            $lockedAssignment->forceFill([
                'activity_id' => $activity->getKey(),
                'tree_id' => $tree->getKey(),
                'assignee_id' => $newAssignee->getKey(),
                'due_at' => $dueAt,
                'status' => $toStatus,
            ])->save();

            $after = [
                'activity_id' => $activity->getKey(),
                'activity_title' => $activity->title,
                'tree_id' => $tree->getKey(),
                'tree_code' => $tree->code,
                'assignee_id' => $newAssignee->getKey(),
                'assignee_name' => $newAssignee->name,
                'due_at' => $dueAt->toIso8601String(),
                'status' => $toStatus,
            ];

            $lockedAssignment->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'field_assignment.updated',
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'metadata' => [
                    'reason' => $data['reason'],
                    'updated_at' => now()->toIso8601String(),
                    'reassigned' => $reassigned,
                    'old_assignee_id' => $oldAssignee?->getKey(),
                    'new_assignee_id' => $newAssignee->getKey(),
                    'old_assignee_notified' => $oldAssignee !== null,
                    'before' => $before,
                    'after' => $after,
                ],
            ]);

            $updatedAssignment = $lockedAssignment->refresh()->load(['activity', 'tree', 'assignee']);

            if ($oldAssignee !== null) {
                $oldAssignee->notify(
                    new FieldAssignmentUpdatedNotification(
                        assignment: $updatedAssignment,
                        actor: $actor,
                        reason: $data['reason'],
                        fromStatus: $fromStatus,
                        toStatus: $toStatus,
                        reassigned: $reassigned,
                    ),
                );
            }

            return $updatedAssignment;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function validateAttributes(array $attributes): array
    {
        $attributes = array_intersect_key($attributes, array_flip([
            'activity_id',
            'tree_id',
            'assignee_id',
            'due_at',
            'reason',
        ]));

        if (isset($attributes['reason']) && is_string($attributes['reason'])) {
            $attributes['reason'] = trim($attributes['reason']);
        }

        return Validator::make($attributes, [
            'activity_id' => ['required', 'integer', 'exists:activities,id'],
            'tree_id' => ['required', 'integer', 'exists:trees,id'],
            'assignee_id' => ['required', 'integer', 'exists:users,id'],
            'due_at' => ['required', 'date'],
            'reason' => ['bail', 'required', 'string', 'min:3', 'max:1000'],
        ], [
            'activity_id.required' => 'Kegiatan lapangan wajib dipilih.',
            'activity_id.exists' => 'Kegiatan yang dipilih tidak valid.',
            'tree_id.required' => 'Pohon wajib dipilih.',
            'tree_id.exists' => 'Pohon yang dipilih tidak valid.',
            'assignee_id.required' => 'Petugas lapangan wajib dipilih.',
            'assignee_id.exists' => 'Petugas yang dipilih tidak valid.',
            'due_at.required' => 'Tenggat penugasan wajib diisi.',
            'due_at.date' => 'Tenggat penugasan harus berupa tanggal dan waktu yang valid.',
            'reason.required' => 'Alasan perubahan penugasan wajib diisi.',
            'reason.min' => 'Alasan perubahan minimal 3 karakter.',
            'reason.max' => 'Alasan perubahan maksimal 1000 karakter.',
        ])->validate();
    }
}
