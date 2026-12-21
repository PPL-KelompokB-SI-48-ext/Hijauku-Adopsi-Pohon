<?php

namespace App\Actions\GrowthObservations;

use App\Actions\GrowthObservations\Concerns\HandlesGrowthObservationReview;
use App\Models\GrowthObservation;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class ReturnGrowthObservation
{
    use HandlesGrowthObservationReview;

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
        if (isset($attributes['review_note']) && is_string($attributes['review_note'])) {
            $attributes['review_note'] = trim($attributes['review_note']);
        }

        $data = Validator::make($attributes, [
            'review_note' => ['bail', 'required', 'string', 'min:5', 'max:1000'],
        ], [
            'review_note.required' => 'Alasan pengembalian wajib diisi.',
            'review_note.string' => 'Alasan pengembalian harus berupa teks.',
            'review_note.min' => 'Alasan pengembalian minimal 5 karakter.',
            'review_note.max' => 'Alasan pengembalian maksimal 1000 karakter.',
        ])->validate();

        return $this->transitionSubmittedObservation(
            actor: $actor,
            observation: $observation,
            transition: [
                'not_submitted_message' => 'Hanya pengamatan pertumbuhan berstatus diajukan yang dapat dikembalikan.',
                'audit_action' => 'growth_observation.returned',
                'to_status' => 'returned',
                'metadata' => [
                    'reason' => $data['review_note'],
                ],
            ],
            applyTransition: function (GrowthObservation $locked) use ($data): void {
                $locked->review_note = $data['review_note'];
            },
        );
    }
}
