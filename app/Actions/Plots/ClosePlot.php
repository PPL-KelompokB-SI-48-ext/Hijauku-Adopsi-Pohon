<?php

namespace App\Actions\Plots;

use App\Models\Plot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ClosePlot
{
    public function handle(User $actor, Plot $plot, string $reason): Plot
    {
        return DB::transaction(function () use ($actor, $plot, $reason): Plot {
            $lockedPlot = Plot::query()->lockForUpdate()->findOrFail($plot->getKey());

            Gate::forUser($actor)->authorize('close', $lockedPlot);

            $data = Validator::make(['reason' => trim($reason)], [
                'reason' => ['required', 'string', 'max:1000'],
            ], [
                'reason.required' => 'Alasan penutupan wajib diisi.',
                'reason.max' => 'Alasan penutupan maksimal 1.000 karakter.',
            ])->validate();

            if ($lockedPlot->status !== 'open') {
                throw ValidationException::withMessages([
                    'reason' => 'Hanya petak yang masih terbuka yang dapat ditutup.',
                ]);
            }

            $lockedPlot->update(['status' => 'closed']);
            $lockedPlot->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'plot.closed',
                'from_status' => 'open',
                'to_status' => 'closed',
                'metadata' => ['reason' => $data['reason']],
            ]);

            return $lockedPlot;
        });
    }
}
