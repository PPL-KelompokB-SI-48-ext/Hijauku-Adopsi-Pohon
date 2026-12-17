<?php

namespace App\Actions\Activities;

use App\Actions\RecordChange;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UpdateActivity
{
    public function handle(User $actor, Activity $record, array $input): Activity
    {
        return DB::transaction(function () use ($actor, $record, $input): Activity {
            $locked = Activity::query()->lockForUpdate()->findOrFail($record->getKey());
            Gate::forUser($actor)->authorize('update', $locked);
            $data = CreateDraftActivity::validated($input);
            RecordChange::update($actor, $locked, $data, $input['reason'] ?? null);

            return $locked;
        });
    }
}
