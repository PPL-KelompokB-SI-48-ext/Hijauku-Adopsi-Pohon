<?php

namespace App\Actions\CareRecords;

use App\Actions\CareRecords\Concerns\HandlesCareRecordReview;
use App\Models\CareRecord;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class ReturnCareRecord
{
    use HandlesCareRecordReview;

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
        if (isset($attributes['review_note']) && is_string($attributes['review_note'])) {
            $attributes['review_note'] = trim($attributes['review_note']);
        }

        $data = Validator::make($attributes, [
            'review_note' => ['bail', 'required', 'string', 'min:5', 'max:1000'],
        ], [
            'review_note.required' => 'Alasan penolakan wajib diisi.',
            'review_note.string' => 'Alasan penolakan harus berupa teks.',
            'review_note.min' => 'Alasan penolakan minimal 5 karakter.',
            'review_note.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ])->validate();

        return $this->transitionReviewedCareRecord(
            actor: $actor,
            record: $record,
            transition: [
                'allowed_statuses' => ['submitted', 'verified'],
                'invalid_status_message' => 'Hanya realisasi perawatan berstatus diajukan atau terverifikasi yang dapat dikembalikan.',
                'audit_action' => 'care_record.returned',
                'to_status' => 'returned',
                'metadata' => [
                    'reason' => $data['review_note'],
                ],
            ],
            applyTransition: function (CareRecord $target) use ($data): void {
                $target->review_note = $data['review_note'];
            },
        );
    }
}
