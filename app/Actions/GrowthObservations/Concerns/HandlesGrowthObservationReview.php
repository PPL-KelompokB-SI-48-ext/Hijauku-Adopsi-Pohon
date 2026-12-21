<?php

namespace App\Actions\GrowthObservations\Concerns;

use App\Models\GrowthObservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

trait HandlesGrowthObservationReview
{
    /**
     * @param  array{not_submitted_message: string, audit_action: string, to_status: string, metadata?: array<string, mixed>}  $transition
     * @param  callable(GrowthObservation): void  $applyTransition
     */
    private function transitionSubmittedObservation(
        User $actor,
        GrowthObservation $observation,
        array $transition,
        callable $applyTransition,
    ): GrowthObservation {
        Gate::forUser($actor)->authorize('verify', $observation);

        if ((int) $actor->getKey() === (int) $observation->observed_by) {
            throw ValidationException::withMessages([
                'verifier' => 'Verifikator harus berbeda dari pengamat pengirim laporan.',
            ]);
        }

        return DB::transaction(function () use (
            $actor,
            $observation,
            $transition,
            $applyTransition,
        ): GrowthObservation {
            $locked = GrowthObservation::query()
                ->whereKey($observation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => $transition['not_submitted_message'],
                ]);
            }

            $fromStatus = $locked->status;

            $locked->status = $transition['to_status'];
            $locked->verified_by = $actor->getKey();
            $locked->verified_at = now();
            $applyTransition($locked);
            $locked->save();

            $locked->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => $transition['audit_action'],
                'from_status' => $fromStatus,
                'to_status' => $transition['to_status'],
                'metadata' => $transition['metadata'] ?? [],
            ]);

            $observation->setRawAttributes($locked->getAttributes(), true);

            return $locked;
        });
    }
}
