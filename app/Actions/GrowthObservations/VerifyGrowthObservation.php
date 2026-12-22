<?php

namespace App\Actions\GrowthObservations;

use App\Actions\Concerns\HandlesSubmissionReview;
use App\Models\GrowthObservation;
use App\Models\User;

class VerifyGrowthObservation
{
    use HandlesSubmissionReview;

    /**
     * Verifikasi hasil pengamatan pertumbuhan pohon oleh pengelola.
     *
     * Aturan:
     * 1. Verifikator harus berbeda dari petugas pengamat pengirim laporan.
     * 2. Status asal harus diajukan (submitted), berubah menjadi terverifikasi (verified).
     * 3. Hanya pengamatan terverifikasi yang masuk ringkasan perkembangan (AC 1).
     */
    public function handle(User $actor, GrowthObservation $observation, ?string $note = null): GrowthObservation
    {
        $trimmedNote = $note !== null ? trim($note) : null;

        /** @var GrowthObservation */
        return $this->transitionReviewedSubmission($observation, [
            'actor' => $actor,
            'owner_column' => 'observed_by',
            'self_verify_message' => 'Verifikator harus berbeda dari pengamat pengirim laporan.',
            'allowed_statuses' => ['submitted'],
            'invalid_status_message' => 'Hanya pengamatan pertumbuhan berstatus diajukan yang dapat diverifikasi.',
            'audit_action' => 'growth_observation.verified',
            'to_status' => 'verified',
            'lock_for_update' => true,
            'sync_raw_attributes' => true,
            'metadata' => array_filter([
                'note' => $trimmedNote,
            ], fn ($value): bool => $value !== null && $value !== ''),
        ], function (GrowthObservation $locked) use ($trimmedNote): void {
            if ($trimmedNote !== null && $trimmedNote !== '') {
                $locked->review_note = $trimmedNote;
            }
        });
    }
}
