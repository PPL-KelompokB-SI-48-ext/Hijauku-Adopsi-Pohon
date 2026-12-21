<?php

namespace App\Actions\GrowthObservations;

use App\Actions\GrowthObservations\Concerns\HandlesGrowthObservationReview;
use App\Models\GrowthObservation;
use App\Models\User;

class VerifyGrowthObservation
{
    use HandlesGrowthObservationReview;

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

        return $this->transitionSubmittedObservation(
            actor: $actor,
            observation: $observation,
            transition: [
                'not_submitted_message' => 'Hanya pengamatan pertumbuhan berstatus diajukan yang dapat diverifikasi.',
                'audit_action' => 'growth_observation.verified',
                'to_status' => 'verified',
                'metadata' => array_filter([
                    'note' => $trimmedNote,
                ], fn ($value): bool => $value !== null && $value !== ''),
            ],
            applyTransition: function (GrowthObservation $locked) use ($trimmedNote): void {
                if ($trimmedNote !== null && $trimmedNote !== '') {
                    $locked->review_note = $trimmedNote;
                }
            },
        );
    }
}
