<?php

namespace App\Actions\Programs;

use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CompleteProgram
{
    public function handle(User $actor, Program $program, string $reason): Program
    {
        $reason = trim($reason);

        return DB::transaction(function () use ($actor, $program, $reason): Program {
            $lockedProgram = Program::query()
                ->lockForUpdate()
                ->findOrFail($program->getKey());

            Gate::forUser($actor)->authorize('complete', $lockedProgram);

            Validator::make(['reason' => $reason], [
                'reason' => ['required', 'string', 'max:1000'],
            ], [
                'reason.required' => 'Alasan penyelesaian wajib diisi.',
            ])->validate();

            if ($lockedProgram->status !== 'active') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya program berstatus aktif yang dapat diselesaikan.',
                ]);
            }

            if (! $lockedProgram->canBeCompleted()) {
                throw ValidationException::withMessages([
                    'ends_on' => 'Penyelesaian memerlukan periode yang valid dan tanggal akhir yang sudah tercapai.',
                ]);
            }

            $lockedProgram->forceFill(['status' => 'completed'])->save();

            $lockedProgram->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'program.completed',
                'from_status' => 'active',
                'to_status' => 'completed',
                'metadata' => ['reason' => $reason],
            ]);

            return $lockedProgram->refresh();
        });
    }
}
