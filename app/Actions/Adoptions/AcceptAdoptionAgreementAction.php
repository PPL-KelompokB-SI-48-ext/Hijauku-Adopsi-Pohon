<?php

namespace App\Actions\Adoptions;

use App\Models\AdoptionAgreement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcceptAdoptionAgreementAction
{
    public function handle(User $actor, AdoptionAgreement $agreement): AdoptionAgreement
    {
        return DB::transaction(function () use ($actor, $agreement) {
            $agreement = AdoptionLocks::agreement($actor, $agreement, 'accept');

            if ($agreement->status !== 'awaiting_acceptance') {
                throw ValidationException::withMessages([
                    'agreement' => 'Kesepakatan ini tidak dapat diterima.',
                ]);
            }

            if ($agreement->starts_on && today()->lt($agreement->starts_on)) {
                throw ValidationException::withMessages([
                    'agreement' => 'Periode kesepakatan belum dimulai dan belum dapat diterima.',
                ]);
            }

            if ($agreement->ends_on && today()->gt($agreement->ends_on)) {
                throw ValidationException::withMessages([
                    'agreement' => 'Masa kesepakatan telah berakhir dan tidak dapat diterima.',
                ]);
            }

            $allocation = AdoptionLocks::allocation($agreement);

            if (! $allocation || $allocation->status !== 'awaiting_acceptance') {
                throw ValidationException::withMessages([
                    'agreement' => 'Reservasi pohon tidak ditemukan atau sudah tidak berlaku.',
                ]);
            }

            $now = now();

            $allocation->update(['status' => 'active']);

            $agreement->update([
                'status' => 'active',
                'accepted_at' => $now,
            ]);

            $agreement->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'adoption_agreement.accepted',
                'from_status' => 'awaiting_acceptance',
                'to_status' => 'active',
                'metadata' => [
                    'allocation_id' => $allocation->getKey(),
                    'tree_id' => $agreement->tree_id,
                ],
            ]);

            return $agreement->refresh();
        });
    }
}
