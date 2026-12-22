<?php

namespace App\Actions\GrowthObservations;

use App\Actions\Concerns\HandlesSubmissionReview;
use App\Models\GrowthObservation;
use App\Models\User;

class ReturnGrowthObservation
{
    use HandlesSubmissionReview;

    /**
     * Kembalikan pengamatan pertumbuhan yang bermasalah dengan alasan wajib diisi.
     *
     * Aturan:
     * 1. Verifikator harus berbeda dari petugas pengamat pengirim laporan.
     * 2. Alasan penolakan / pengembalian wajib diisi agar bisa dibaca petugas.
     * 3. Status asal harus diajukan (submitted), berubah menjadi dikembalikan (returned).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, GrowthObservation $observation, array $attributes): GrowthObservation
    {
        $reviewNote = $this->validateReturnNote($attributes, 'Alasan pengembalian');

        /** @var GrowthObservation */
        return $this->transitionReviewedSubmission($observation, [
            'actor' => $actor,
            'owner_column' => 'observed_by',
            'self_verify_message' => 'Verifikator harus berbeda dari pengamat pengirim laporan.',
            'allowed_statuses' => ['submitted'],
            'invalid_status_message' => 'Hanya pengamatan pertumbuhan berstatus diajukan yang dapat dikembalikan.',
            'audit_action' => 'growth_observation.returned',
            'to_status' => 'returned',
            'lock_for_update' => true,
            'sync_raw_attributes' => true,
            'metadata' => [
                'reason' => $reviewNote,
            ],
        ], function (GrowthObservation $locked) use ($reviewNote): void {
            $locked->review_note = $reviewNote;
        });
    }
}
