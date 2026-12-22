<?php

namespace App\Actions\Activities;

use App\Actions\Activities\Concerns\ValidatesActivityQuota;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class CreateDraftActivity
{
    use ValidatesActivityQuota;

    /**
     * Create a draft activity and its initial audit event.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, array $attributes): Activity
    {
        Gate::forUser($actor)->authorize('create', Activity::class);

        $data = $this->validateAttributes($attributes);

        return DB::transaction(function () use ($actor, $data): Activity {
            $activity = new Activity($data);
            $activity->forceFill([
                'status' => 'draft',
            ])->save();

            $activity->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'activity.created',
                'to_status' => 'draft',
            ]);

            return $activity;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function validateAttributes(array $attributes): array
    {
        $filtered = array_intersect_key($attributes, array_flip([
            'title',
            'site_id',
            'kind',
            'starts_at',
            'ends_at',
            'quota',
        ]));

        foreach (['title', 'kind'] as $field) {
            if (isset($filtered[$field]) && is_string($filtered[$field])) {
                $filtered[$field] = trim($filtered[$field]);
            }
        }

        if (array_key_exists('quota', $filtered)) {
            $filtered['quota'] = $this->normalizeRawQuota($filtered['quota']);
        }

        return Validator::make($filtered, [
            'title' => ['required', 'string', 'max:255'],
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'kind' => ['required', 'string', 'max:32'],
            'starts_at' => ['bail', 'required', 'date'],
            'ends_at' => ['bail', 'required', 'date', 'after:starts_at'],
            'quota' => $this->quotaRules(),
        ], array_merge([
            'title.required' => 'Judul kegiatan wajib diisi.',
            'site_id.required' => 'Kegiatan wajib terikat pada satu lokasi.',
            'site_id.exists' => 'Lokasi yang dipilih tidak valid.',
            'kind.required' => 'Jenis kegiatan wajib dipilih.',
            'starts_at.required' => 'Waktu mulai kegiatan wajib diisi.',
            'starts_at.date' => 'Waktu mulai harus berupa tanggal dan waktu yang valid.',
            'ends_at.required' => 'Waktu selesai kegiatan wajib diisi.',
            'ends_at.date' => 'Waktu selesai harus berupa tanggal dan waktu yang valid.',
            'ends_at.after' => 'Waktu akhir harus setelah waktu awal.',
        ], $this->quotaMessages()))->validate();
    }
}
