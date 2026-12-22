<?php

namespace App\Actions\PlantingBatches;

use App\Models\PlantingBatch;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CreatePlantingBatch
{
    /**
     * Catat pelaksanaan penanaman dalam kelompok penanaman baru dan simpan jejak auditnya.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, array $attributes): PlantingBatch
    {
        Gate::forUser($actor)->authorize('create', PlantingBatch::class);

        $validated = PlantingBatchInput::validate($attributes);

        return DB::transaction(function () use ($actor, $validated): PlantingBatch {
            $plot = Plot::query()->lockForUpdate()->findOrFail($validated['plot_id']);

            if ($plot->status !== 'open') {
                throw ValidationException::withMessages([
                    'plot_id' => 'Petak ini tidak terbuka untuk kelompok penanaman baru.',
                ]);
            }

            $batch = new PlantingBatch($validated);
            $batch->save();

            $batch->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'planting_batch.created',
                'from_status' => null,
                'to_status' => 'recorded',
                'metadata' => [
                    'code' => $batch->code,
                    'plot_id' => $batch->plot_id,
                    'planted_on' => $batch->planted_on?->toDateString(),
                ],
            ]);

            return $batch;
        });
    }
}
