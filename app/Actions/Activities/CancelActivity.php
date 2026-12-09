<?php

namespace App\Actions\Activities;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CancelActivity
{
    /**
     * Cancel an activity before it is completed, updating participants' status accordingly and recording the audit log with a reason.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, Activity $activity, array $attributes): Activity
    {
        Gate::forUser($actor)->authorize('cancel', $activity);

        // Kriteria 3: Penutupan/batal tercatat dengan alasan
        $reason = isset($attributes['reason']) && is_string($attributes['reason'])
            ? trim($attributes['reason'])
            : '';

        $validated = Validator::make(['reason' => $reason], [
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan pembatalan kegiatan wajib diisi.',
            'reason.min' => 'Alasan pembatalan kegiatan minimal 5 karakter.',
            'reason.max' => 'Alasan pembatalan kegiatan tidak boleh melebihi 500 karakter.',
        ])->validate();

        return DB::transaction(function () use ($actor, $activity, $validated): Activity {
            // Kunci record kegiatan terlebih dahulu sebelum mengunci record pendaftaran (urutan konsisten)
            /** @var Activity $lockedActivity */
            $lockedActivity = Activity::query()
                ->lockForUpdate()
                ->findOrFail($activity->getKey());

            // Kriteria 1: Pembatalan hanya sebelum kegiatan selesai
            if ($lockedActivity->status === 'completed') {
                throw ValidationException::withMessages([
                    'status' => 'Kegiatan yang sudah selesai tidak dapat dibatalkan.',
                ]);
            }

            if ($lockedActivity->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => 'Kegiatan ini sudah dibatalkan sebelumnya.',
                ]);
            }

            $fromStatus = $lockedActivity->status;

            // Kriteria 2: Peserta yang masih terdaftar (registered) mendapat status dibatalkan (cancelled),
            // sedangkan peserta yang sudah hadir (attended) tetap dipertahankan riwayat kehadirannya.
            $registeredIds = $lockedActivity->registrations()
                ->where('status', 'registered')
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id');

            $affectedRegistrations = 0;
            if ($registeredIds->isNotEmpty()) {
                $affectedRegistrations = $lockedActivity->registrations()
                    ->whereIn('id', $registeredIds)
                    ->where('status', 'registered')
                    ->update(['status' => 'cancelled']);
            }

            $lockedActivity->forceFill([
                'status' => 'cancelled',
            ]);
            $lockedActivity->save();

            // Kriteria 3: Pembatalan tercatat dengan alasan
            $lockedActivity->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'activity.cancelled',
                'from_status' => $fromStatus,
                'to_status' => 'cancelled',
                'metadata' => [
                    'reason' => $validated['reason'],
                    'affected_registrations' => $affectedRegistrations,
                ],
            ]);

            return $lockedActivity;
        });
    }
}

