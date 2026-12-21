<?php

namespace App\Actions\Programs;

use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateDraftProgram
{
    public function handle(User $actor, array $attributes): Program
    {
        Gate::forUser($actor)->authorize('create', Program::class);
        $data = ProgramData::validated($attributes);

        return DB::transaction(function () use ($actor, $data): Program {
            $program = Program::query()->create([
                ...$data,
                'created_by' => $actor->getKey(),
                'status' => 'draft',
            ]);
            $program->activityLogs()->create([
                'actor_id' => $program->created_by,
                'action' => 'program.created',
                'to_status' => $program->status,
            ]);

            return $program;
        });
    }
}
