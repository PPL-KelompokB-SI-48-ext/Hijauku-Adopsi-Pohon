<?php

namespace App\Actions\CareRecords;

use App\Actions\Concerns\HandlesSubmissionReview;
use App\Models\CareRecord;
use App\Models\User;

class VerifyCareRecord
{
    use HandlesSubmissionReview;

    /**
     * Verifikasi hasil pelaksanaan perawatan fisik pohon oleh pengelola.
     *
     * Aturan:
     * 1. Verifikator harus berbeda dari pengirim laporan (AC 1).
     * 2. Status asal harus diajukan (AC 3).
     * 3. Status berubah menjadi terverifikasi (AC 3).
     */
    public function handle(User $actor, CareRecord $record, ?string $note = null): CareRecord
    {
        /** @var CareRecord */
        return $this->transitionReviewedSubmission($record, [
            'actor' => $actor,
            'owner_column' => 'performed_by',
            'self_verify_message' => 'Verifikator harus berbeda dari pengirim laporan.',
            'allowed_statuses' => ['submitted'],
            'invalid_status_message' => 'Hanya realisasi perawatan berstatus diajukan yang dapat diverifikasi.',
            'audit_action' => 'care_record.verified',
            'to_status' => 'verified',
            'metadata' => array_filter([
                'note' => $note,
            ]),
        ], function (CareRecord $target) use ($note): void {
            if ($note !== null && trim($note) !== '') {
                $target->review_note = trim($note);
            }
        });
    }
}
