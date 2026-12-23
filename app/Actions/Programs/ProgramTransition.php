<?php

namespace App\Actions\Programs;

use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

abstract class ProgramTransition
{
    final public function handle(User $actor, Program $program, string $reason): Program
    {
        return DB::transaction(function () use ($actor, $program, $reason): Program {
            $current = Program::query()->lockForUpdate()->findOrFail($program->getKey());
            Gate::forUser($actor)->authorize(static::ABILITY, $current);

            $reason = trim($reason);
            Validator::make(compact('reason'), ['reason' => ['required', 'string', 'max:1000']], [
                'reason.required' => 'Alasan '.static::REASON_LABEL.' wajib diisi.',
            ])->validate();

            if ($current->status !== static::FROM) {
                throw ValidationException::withMessages(['status' => static::INVALID_STATUS]);
            }

            $this->prepare($current);
            $current->status = static::TO;
            $current->save();
            $current->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => static::EVENT,
                'from_status' => static::FROM,
                'to_status' => static::TO,
                'metadata' => ['reason' => $reason],
            ]);

            return $current->refresh();
        });
    }

    protected function prepare(Program $program): void
    {
        // Beberapa transisi hanya memerlukan pemeriksaan status.
    }
}
