<?php

namespace App\Actions\Activities;

use App\Models\Activity;
use App\Models\ActivityRegistration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CorrectAttendance
{
    /**
     * Correct participant attendance status or timestamp with explicit reason and audit log.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, ActivityRegistration $registration, array $attributes): ActivityRegistration
    {
        Gate::forUser($actor)->authorize('correctAttendance', $registration);

        $validated = Validator::make($attributes, [
            'status' => ['required', 'string', 'in:registered,attended'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'attended_at' => ['nullable', 'date', 'before_or_equal:now', 'required_if:status,attended'],
        ], [
            'status.required' => 'Status koreksi kehadiran wajib dipilih.',
            'status.in' => 'Status koreksi tidak valid.',
            'reason.required' => 'Alasan koreksi kehadiran wajib diisi.',
            'reason.min' => 'Alasan koreksi kehadiran minimal 5 karakter.',
            'reason.max' => 'Alasan koreksi kehadiran tidak boleh melebihi 500 karakter.',
            'attended_at.required_if' => 'Waktu kehadiran wajib diisi jika status tetap hadir.',
            'attended_at.before_or_equal' => 'Waktu kehadiran tidak boleh melebihi waktu sekarang.',
        ])->validate();

        $toStatus = $validated['status'];

        return DB::transaction(function () use ($actor, $registration, $toStatus, $validated): ActivityRegistration {
            // Urutan kunci konsisten: kunci kegiatan terlebih dahulu, lalu pendaftaran peserta
            $lockedActivity = $registration->activity_id
                ? Activity::query()->lockForUpdate()->findOrFail($registration->activity_id)
                : null;

            /** @var ActivityRegistration $lockedRegistration */
            $lockedRegistration = ActivityRegistration::query()
                ->with('user')
                ->lockForUpdate()
                ->findOrFail($registration->getKey());

            Gate::forUser($actor)->authorize('correctAttendance', $lockedRegistration);

            // Kriteria 3: Status kehadiran bisa dikoreksi
            if ($lockedRegistration->status !== 'attended') {
                throw ValidationException::withMessages([
                    'registration' => 'Hanya pendaftaran yang berstatus hadir yang dapat dikoreksi kehadirannya.',
                ]);
            }

            $fromStatus = $lockedRegistration->status;
            $previousAttendedAt = $lockedRegistration->attended_at;

            $newAttendedAt = null;
            if ($toStatus === 'attended') {
                $newAttendedAt = ! empty($validated['attended_at'])
                    ? Carbon::parse($validated['attended_at'])
                    : $previousAttendedAt;
                $lockedActivity->validateAttendanceTime($newAttendedAt);
            }

            $lockedRegistration->forceFill([
                'status' => $toStatus,
                'attended_at' => $newAttendedAt,
            ]);
            $lockedRegistration->save();

            // Jejak perubahan dicatat ke activity_logs
            if ($lockedActivity) {
                $lockedActivity->activityLogs()->create([
                    'actor_id' => $actor->getKey(),
                    'action' => 'activity_registration.attendance_corrected',
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'metadata' => array_filter([
                        'registration_id' => $lockedRegistration->getKey(),
                        'user_id' => $lockedRegistration->user_id,
                        'user_name' => $lockedRegistration->user?->name,
                        'reason' => $validated['reason'],
                        'previous_attended_at' => $previousAttendedAt?->toIso8601String(),
                        'new_attended_at' => $newAttendedAt?->toIso8601String(),
                    ]),
                ]);
            }

            return $lockedRegistration;
        });
    }
}
