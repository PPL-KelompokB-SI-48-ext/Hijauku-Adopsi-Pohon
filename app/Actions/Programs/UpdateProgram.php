<?php

namespace App\Actions\Programs;

use App\Actions\RecordChange;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class UpdateProgram
{
    public function handle(User $actor, Program $record, array $input): Program
    {
        return DB::transaction(function () use ($actor, $record, $input): Program {
            $locked = Program::query()->lockForUpdate()->findOrFail($record->getKey());
            Gate::forUser($actor)->authorize('update', $locked);
            if ($locked->status === 'active') {
                foreach (['starts_on', 'ends_on'] as $key) {
                    $date = $locked->{$key}?->toDateString();
                    if (array_key_exists($key, $input) && $input[$key] !== $date) {
                        throw ValidationException::withMessages([$key => 'Periode program aktif tidak bisa diubah.']);
                    }
                    $input[$key] = $date;
                }
            }
            $data = CreateDraftProgram::validated($input);
            if ($locked->status === 'active') {
                unset($data['starts_on'],$data['ends_on']);
            }
            RecordChange::update($actor, $locked, $data, $input['reason'] ?? null);

            return $locked;
        });
    }
}
