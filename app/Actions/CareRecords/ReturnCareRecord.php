<?php

namespace App\Actions\CareRecords;

use App\Actions\Concerns\HandlesSubmissionReview;
use App\Models\CareRecord;
use App\Models\User;

class ReturnCareRecord
{
    use HandlesSubmissionReview;

    /**
     * Kembalikan / tolak realisasi perawatan dengan catatan alasan yang wajib diisi.
     *
     * Aturan:
     * 1. Verifikator harus berbeda dari pengirim laporan (AC 1).
     * 2. Penolakan wajib beralasan dan bisa dibaca petugas (AC 2).
     * 3. Status asal harus diajukan, status baru dikembalikan (AC 3).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, CareRecord $record, array $attributes): CareRecord
    {
        $reviewNote = $this->validateReturnNote($attributes, 'Alasan penolakan');

        /** @var CareRecord */
        return $this->transitionReviewedSubmission($record, [
            'actor' => $actor,
            'owner_column' => 'performed_by',
            'self_verify_message' => 'Verifikator harus berbeda dari pengirim laporan.',
            'allowed_statuses' => ['submitted', 'verified'],
            'invalid_status_message' => 'Hanya realisasi perawatan berstatus diajukan atau terverifikasi yang dapat dikembalikan.',
            'audit_action' => 'care_record.returned',
            'to_status' => 'returned',
            'metadata' => [
                'reason' => $reviewNote,
            ],
        ], function (CareRecord $target) use ($reviewNote): void {
            $target->review_note = $reviewNote;
        });
    }
}
