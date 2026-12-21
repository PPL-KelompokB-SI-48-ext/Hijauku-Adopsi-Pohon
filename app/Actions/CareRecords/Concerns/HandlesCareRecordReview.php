<?php

namespace App\Actions\CareRecords\Concerns;

use App\Models\CareRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

trait HandlesCareRecordReview
{
    /**
     * @param  array{
     *     allowed_statuses: list<string>,
     *     invalid_status_message: string,
     *     audit_action: string,
     *     to_status: string,
     *     metadata?: array<string, mixed>,
     * }  $transition
     * @param  callable(CareRecord): void  $applyTransition
     */
    private function transitionReviewedCareRecord(
        User $actor,
        CareRecord $record,
        array $transition,
        callable $applyTransition,
    ): CareRecord {
        Gate::forUser($actor)->authorize('verify', $record);

        if ((int) $actor->getKey() === (int) $record->performed_by) {
            throw ValidationException::withMessages([
                'verifier' => 'Verifikator harus berbeda dari pengirim laporan.',
            ]);
        }

        if (! in_array($record->status, $transition['allowed_statuses'], true)) {
            throw ValidationException::withMessages([
                'status' => $transition['invalid_status_message'],
            ]);
        }

        return DB::transaction(function () use ($actor, $record, $transition, $applyTransition): CareRecord {
            $fromStatus = $record->status;

            $record->status = $transition['to_status'];
            $record->verified_by = $actor->getKey();
            $record->verified_at = now();
            $applyTransition($record);
            $record->save();

            $record->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => $transition['audit_action'],
                'from_status' => $fromStatus,
                'to_status' => $transition['to_status'],
                'metadata' => $transition['metadata'] ?? [],
            ]);

            return $record;
        });
    }
}
