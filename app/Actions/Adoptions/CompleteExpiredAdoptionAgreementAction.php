<?php

namespace App\Actions\Adoptions;

use App\Models\AdoptionAgreement;
use App\Models\Tree;
use App\Models\TreeAdoptionAllocation;
use Illuminate\Support\Facades\DB;

class CompleteExpiredAdoptionAgreementAction
{
    public function handle(AdoptionAgreement $agreement): ?AdoptionAgreement
    {
        return DB::transaction(function () use ($agreement): ?AdoptionAgreement {
            $lockedAgreement = AdoptionAgreement::query()
                ->whereKey($agreement->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedAgreement
                || ! in_array($lockedAgreement->status, ['active', 'awaiting_acceptance'], true)
                || ! $lockedAgreement->ends_on
                || ! today()->gt($lockedAgreement->ends_on)) {
                return null;
            }

            $fromStatus = $lockedAgreement->status;

            Tree::query()
                ->whereKey($lockedAgreement->tree_id)
                ->lockForUpdate()
                ->firstOrFail();

            $allocation = TreeAdoptionAllocation::query()
                ->where('agreement_id', $lockedAgreement->getKey())
                ->where('request_id', $lockedAgreement->request_id)
                ->where('tree_id', $lockedAgreement->tree_id)
                ->lockForUpdate()
                ->first();

            if (($fromStatus === 'active' && ! $allocation)
                || ($allocation && $allocation->status !== $fromStatus)) {
                return null;
            }

            $lockedAgreement->forceFill([
                'status' => 'completed',
            ])->save();

            if ($allocation) {
                $allocation->forceFill([
                    'status' => TreeAdoptionAllocation::RELEASED_STATUS,
                ])->save();
            }

            $lockedAgreement->activityLogs()->create([
                'actor_id' => null,
                'action' => 'adoption_agreement.completed',
                'from_status' => $fromStatus,
                'to_status' => 'completed',
                'metadata' => [
                    'reason' => 'Masa kesepakatan telah berakhir.',
                    'allocation_id' => $allocation?->getKey(),
                    'allocation_released' => $allocation !== null,
                    'tree_id' => $lockedAgreement->tree_id,
                    'completed_at' => now()->toDateTimeString(),
                    'completed_automatically' => true,
                ],
            ]);

            return $lockedAgreement->refresh();
        });
    }
}
