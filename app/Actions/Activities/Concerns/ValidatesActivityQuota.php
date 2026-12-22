<?php

namespace App\Actions\Activities\Concerns;

use App\Models\Activity;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

trait ValidatesActivityQuota
{
    /**
     * @return list<string|int>
     */
    public static function quotaRules(): array
    {
        return ['nullable', 'integer', 'min:1', 'max:65535'];
    }

    /**
     * @return array<string, string>
     */
    public static function quotaMessages(): array
    {
        return [
            'quota.integer' => 'Kuota berupa bilangan positif bila diisi.',
            'quota.min' => 'Kuota berupa bilangan positif bila diisi.',
            'quota.max' => 'Kuota peserta tidak boleh melebihi 65535.',
        ];
    }

    public static function normalizeRawQuota(mixed $rawQuota): mixed
    {
        return ($rawQuota === '' || $rawQuota === null) ? null : $rawQuota;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{0: ?int, 1: int, 2: bool}
     */
    protected function validateQuotaUpdate(Activity $activity, array $attributes, bool $keepExistingIfMissing = false): array
    {
        $rawQuota = ($keepExistingIfMissing && ! array_key_exists('quota', $attributes))
            ? $activity->quota
            : ($attributes['quota'] ?? null);

        $validated = Validator::make(
            ['quota' => self::normalizeRawQuota($rawQuota)],
            ['quota' => self::quotaRules()],
            self::quotaMessages(),
        )->validate();

        $newQuota = $validated['quota'];
        $registeredCount = $activity->registrations()->where('status', '!=', 'cancelled')->count();
        $confirmed = ! empty($attributes['confirm_quota_change']);

        if ($registeredCount > 0 && (int) $newQuota !== (int) $activity->quota) {
            if (! $confirmed) {
                throw ValidationException::withMessages([
                    'quota' => 'Kuota tidak bisa diubah setelah ada pendaftar tanpa konfirmasi.',
                ]);
            }

            if ($newQuota !== null && $newQuota < $registeredCount) {
                throw ValidationException::withMessages([
                    'quota' => "Kuota baru ({$newQuota}) tidak boleh lebih kecil dari jumlah pendaftar yang sudah ada ({$registeredCount} peserta).",
                ]);
            }
        }

        return [$newQuota, $registeredCount, $confirmed];
    }
}
