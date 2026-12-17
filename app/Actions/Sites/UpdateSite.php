<?php

namespace App\Actions\Sites;

use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateSite
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, Site $site, array $attributes): Site
    {
        Gate::forUser($actor)->authorize('update', $site);

        $data = SiteData::validated($attributes, editing: true);

        return DB::transaction(function () use ($actor, $site, $data): Site {
            $lockedSite = Site::query()
                ->lockForUpdate()
                ->findOrFail($site->getKey());

            Gate::forUser($actor)->authorize('update', $lockedSite);

            $programChanged = (int) $lockedSite->program_id !== (int) $data['program_id'];

            if ($programChanged && ($lockedSite->plots()->exists() || $lockedSite->activities()->exists())) {
                throw ValidationException::withMessages([
                    'program_id' => 'Program induk tidak dapat diubah karena lokasi sudah memiliki petak tanam atau kegiatan.',
                ]);
            }

            $fields = SiteData::FIELDS;
            $before = array_intersect_key($lockedSite->getAttributes(), array_flip($fields));
            $lockedSite->fill(array_intersect_key($data, array_flip($fields)));

            if (! $lockedSite->isDirty($fields)) {
                return $lockedSite;
            }

            $lockedSite->save();

            $lockedSite->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'site.updated',
                'metadata' => [
                    'reason' => $data['reason'],
                    'before' => $before,
                    'after' => array_intersect_key($lockedSite->fresh()->getAttributes(), array_flip($fields)),
                ],
            ]);

            return $lockedSite->refresh();
        });
    }
}
