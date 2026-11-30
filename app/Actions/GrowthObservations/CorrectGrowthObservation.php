<?php

namespace App\Actions\GrowthObservations;

use App\Models\GrowthObservation;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CorrectGrowthObservation
{
    /**
     * Koreksi data pengamatan pertumbuhan yang sudah tercatat melalui keputusan tercatat.
     * Bukan edit diam-diam: mewajibkan alasan keputusan, memvalidasi nilai positif, dan mencatat jejak audit.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, GrowthObservation $observation, array $attributes): GrowthObservation
    {
        Gate::forUser($actor)->authorize('update', $observation);

        if ((int) $actor->getKey() === (int) $observation->observed_by) {
            throw ValidationException::withMessages([
                'actor' => 'Pengoreksi harus berbeda dari pengamat pengirim data.',
            ]);
        }

        if ($observation->status === 'draft') {
            throw ValidationException::withMessages([
                'status' => 'Pengamatan yang masih berstatus draf belum tercatat untuk dikoreksi.',
            ]);
        }

        if (isset($attributes['reason']) && is_string($attributes['reason'])) {
            $attributes['reason'] = trim($attributes['reason']);
        }

        $data = Validator::make($attributes, [
            'reason' => ['bail', 'required', 'string', 'min:5', 'max:1000'],
            'observed_on' => ['sometimes', 'date_format:Y-m-d'],
            'height_cm' => ['sometimes', 'numeric', 'gt:0', 'max:999999.99'],
            'diameter_cm' => ['sometimes', 'numeric', 'gt:0', 'max:999999.99'],
            'condition' => ['sometimes', 'string', Rule::in(array_keys(GrowthObservation::conditionOptions()))],
        ], [
            'reason.required' => 'Alasan keputusan koreksi wajib diisi.',
            'reason.min' => 'Alasan keputusan koreksi minimal 5 karakter.',
            'reason.max' => 'Alasan keputusan koreksi maksimal 1000 karakter.',
            'observed_on.date_format' => 'Tanggal pengamatan harus berupa tanggal yang valid (Y-m-d).',
            'height_cm.numeric' => 'Tinggi pohon harus berupa angka.',
            'height_cm.gt' => 'Tinggi pohon harus berupa bilangan positif lebih dari 0.',
            'height_cm.max' => 'Tinggi pohon melebihi batas maksimum.',
            'diameter_cm.numeric' => 'Diameter batang harus berupa angka.',
            'diameter_cm.gt' => 'Diameter batang harus berupa bilangan positif lebih dari 0.',
            'diameter_cm.max' => 'Diameter batang melebihi batas maksimum.',
            'condition.in' => 'Kondisi pohon yang dipilih tidak valid.',
        ])->validate();

        try {
            return DB::transaction(function () use ($actor, $observation, $data): GrowthObservation {
                $currentObservedOn = $observation->observed_on?->toDateString();

                if (isset($data['observed_on']) && $data['observed_on'] !== $currentObservedOn) {
                    $duplicateExists = GrowthObservation::query()
                        ->where('tree_id', $observation->tree_id)
                        ->whereDate('observed_on', $data['observed_on'])
                        ->whereKeyNot($observation->getKey())
                        ->exists();

                    if ($duplicateExists) {
                        throw ValidationException::withMessages([
                            'observed_on' => 'Pengamatan untuk pohon ini pada tanggal tersebut sudah tercatat.',
                        ]);
                    }
                }

                $changes = [];

                if (isset($data['observed_on']) && $data['observed_on'] !== $currentObservedOn) {
                    $changes['observed_on'] = [
                        'from' => $currentObservedOn,
                        'to' => $data['observed_on'],
                    ];
                    $observation->observed_on = $data['observed_on'];
                }

                if (array_key_exists('height_cm', $data)) {
                    $oldHeight = round((float) $observation->height_cm, 2);
                    $newHeight = round((float) $data['height_cm'], 2);

                    if ($oldHeight !== $newHeight) {
                        $changes['height_cm'] = [
                            'from' => $oldHeight,
                            'to' => $newHeight,
                        ];
                    }

                    $observation->height_cm = $newHeight;
                }

                if (array_key_exists('diameter_cm', $data)) {
                    $oldDiameter = round((float) $observation->diameter_cm, 2);
                    $newDiameter = round((float) $data['diameter_cm'], 2);

                    if ($oldDiameter !== $newDiameter) {
                        $changes['diameter_cm'] = [
                            'from' => $oldDiameter,
                            'to' => $newDiameter,
                        ];
                    }

                    $observation->diameter_cm = $newDiameter;
                }

                if (isset($data['condition']) && $data['condition'] !== $observation->condition) {
                    $changes['condition'] = [
                        'from' => $observation->condition,
                        'to' => $data['condition'],
                    ];
                    $observation->condition = $data['condition'];
                }

                $observation->save();

                $observation->activityLogs()->create([
                    'actor_id' => $actor->getKey(),
                    'action' => 'growth_observation.corrected',
                    'from_status' => $observation->status,
                    'to_status' => $observation->status,
                    'metadata' => [
                        'decision_reason' => $data['reason'],
                        'changes' => $changes,
                    ],
                ]);

                return $observation;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'observed_on' => 'Pengamatan untuk pohon ini pada tanggal tersebut sudah tercatat.',
            ]);
        }
    }
}
