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

class RecordAttendance
{
    /**
     * Record participant attendance for an activity.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, ActivityRegistration $registration, array $attributes = []): ActivityRegistration
    {
        Gate::forUser($actor)->authorize('recordAttendance', $registration);

        $validated = Validator::make($attributes, [
            'attended_at' => ['nullable', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'attended_at.before_or_equal' => 'Waktu kehadiran tidak boleh melebihi waktu sekarang.',
            'notes.max' => 'Catatan tidak boleh melebihi 500 karakter.',
        ])->validate();

        $attendedAt = ! empty($validated['attended_at'])
            ? Carbon::parse($validated['attended_at'])
            : now();

        return DB::transaction(function () use ($actor, $registration, $attendedAt, $validated): ActivityRegistration {
            // Urutan kunci konsisten: kunci kegiatan terlebih dahulu, lalu pendaftaran peserta
            $lockedActivity = $registration->activity_id
                ? Activity::query()->lockForUpdate()->findOrFail($registration->activity_id)
                : null;

            /** @var ActivityRegistration $lockedRegistration */
            $lockedRegistration = ActivityRegistration::query()
                ->with('user')
                ->lockForUpdate()
                ->findOrFail($registration->getKey());

            Gate::forUser($actor)->authorize('recordAttendance', $lockedRegistration);

            // Kriteria 1: Hanya pendaftar yang bisa ditandai hadir
            if ($lockedRegistration->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'registration' => 'Pendaftaran yang telah dibatalkan tidak dapat ditandai hadir.',
                ]);
            }

            if ($lockedRegistration->status === 'attended') {
                throw ValidationException::withMessages([
                    'registration' => 'Peserta sudah ditandai hadir sebelumnya.',
                ]);
            }

            if ($lockedRegistration->status !== 'registered') {
                throw ValidationException::withMessages([
                    'registration' => 'Hanya pendaftar berstatus terdaftar yang dapat ditandai hadir.',
                ]);
            }

            // Pastikan kegiatan tidak dibatalkan
            if ($lockedActivity && $lockedActivity->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'activity' => 'Kehadiran tidak dapat dicatat untuk kegiatan yang telah dibatalkan.',
                ]);
            }

            $lockedActivity->validateAttendanceTime($attendedAt);
            $fromStatus = $lockedRegistration->status;

            // Kriteria 2: Waktu kehadiran tercatat
            $lockedRegistration->forceFill([
                'status' => 'attended',
                'attended_at' => $attendedAt,
            ]);
            $lockedRegistration->save();

            // Jejak perubahan dicatat ke activity_logs
            if ($lockedActivity) {
                $lockedActivity->activityLogs()->create([
                    'actor_id' => $actor->getKey(),
                    'action' => 'activity_registration.attendance_recorded',
                    'from_status' => $fromStatus,
                    'to_status' => 'attended',
                    'metadata' => array_filter([
                        'registration_id' => $lockedRegistration->getKey(),
                        'user_id' => $lockedRegistration->user_id,
                        'user_name' => $lockedRegistration->user?->name,
                        'attended_at' => $attendedAt->toIso8601String(),
                        'notes' => $validated['notes'] ?? null,
                    ]),
                ]);
            }

            return $lockedRegistration;
        });
    }
}
