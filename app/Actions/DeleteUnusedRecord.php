<?php

namespace App\Actions;

use App\Models\CarePlan;
use App\Models\Plot;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DeleteUnusedRecord
{
    public function handle(User $actor, Program|Plot|CarePlan $record, string $reason): void
    {
        DB::transaction(function () use ($actor, $record, $reason): void {
            $locked = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            Gate::forUser($actor)->authorize('delete', $locked);
            RecordChange::log($actor, $locked, $locked->getRawOriginal(), null, $reason);
            $locked->delete();
        });
    }
}
