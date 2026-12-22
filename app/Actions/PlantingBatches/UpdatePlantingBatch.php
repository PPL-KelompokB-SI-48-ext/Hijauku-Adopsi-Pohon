<?php

namespace App\Actions\PlantingBatches;

use App\Models\PlantingBatch;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdatePlantingBatch
{
    /**
     * Memperbarui data kelompok penanaman dengan alasan dan pencatatan riwayat audit.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, PlantingBatch $batch, array $attributes): PlantingBatch
    {
        Gate::forUser($actor)->authorize('update', $batch);

        $reason = trim((string) ($attributes['reason'] ?? ''));
        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan perubahan kelompok wajib diisi minimal 3 karakter.',
            ]);
        }

        $validated = PlantingBatchInput::validate($attributes, $batch);

        return DB::transaction(function () use ($actor, $batch, $validated, $reason): PlantingBatch {
            $lockedBatch = PlantingBatch::query()
                ->lockForUpdate()
                ->findOrFail($batch->getKey());

            // Proteksi: jika petak diubah dan kelompok sudah memiliki pohon, tolak perubahan
            if (isset($validated['plot_id']) && (int) $validated['plot_id'] !== (int) $lockedBatch->plot_id) {
                if ($lockedBatch->trees()->exists()) {
                    throw ValidationException::withMessages([
                        'plot_id' => 'Petak tidak dapat diubah karena kelompok sudah memiliki pohon terdaftar.',
                    ]);
                }

                $targetPlot = Plot::query()->lockForUpdate()->findOrFail($validated['plot_id']);

                if ($targetPlot->status !== 'open') {
                    throw ValidationException::withMessages([
                        'plot_id' => 'Pilih petak yang masih terbuka untuk memindahkan kelompok penanaman.',
                    ]);
                }
            }

            $oldAttributes = [
                'plot_id' => $lockedBatch->plot_id,
                'code' => $lockedBatch->code,
                'planted_on' => $lockedBatch->planted_on?->toDateString(),
                'notes' => $lockedBatch->notes,
            ];

            $lockedBatch->fill($validated);
            $changes = $lockedBatch->getDirty();

            if (! empty($changes)) {
                $lockedBatch->save();

                $newAttributes = [
                    'plot_id' => $lockedBatch->plot_id,
                    'code' => $lockedBatch->code,
                    'planted_on' => $lockedBatch->planted_on?->toDateString(),
                    'notes' => $lockedBatch->notes,
                ];

                $lockedBatch->activityLogs()->create([
                    'actor_id' => $actor->getKey(),
                    'action' => 'planting_batch.updated',
                    'from_status' => null,
                    'to_status' => null,
                    'metadata' => [
                        'reason' => $reason,
                        'old' => $oldAttributes,
                        'new' => $newAttributes,
                    ],
                ]);
            }

            return $lockedBatch;
        });
    }
}
