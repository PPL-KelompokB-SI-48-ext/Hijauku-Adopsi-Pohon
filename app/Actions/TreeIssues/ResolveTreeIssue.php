<?php

namespace App\Actions\TreeIssues;

use App\Models\TreeIssue;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ResolveTreeIssue
{
    public function handle(User $actor, TreeIssue $issue, string $resolution): TreeIssue
    {
        $resolution = trim($resolution);

        return DB::transaction(function () use ($actor, $issue, $resolution): TreeIssue {
            $lockedIssue = TreeIssue::query()
                ->lockForUpdate()
                ->findOrFail($issue->getKey());

            Gate::forUser($actor)->authorize('resolve', $lockedIssue);

            if ($lockedIssue->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya laporan yang sedang ditangani yang dapat diselesaikan.',
                ]);
            }

            $data = Validator::make(['resolution' => $resolution], [
                'resolution' => ['required', 'string', 'max:1000'],
            ], [
                'resolution.required' => 'Catatan penyelesaian wajib diisi.',
                'resolution.max' => 'Catatan penyelesaian maksimal 1000 karakter.',
            ])->validate();

            $lockedIssue->forceFill([
                'status' => 'resolved',
                'resolution' => $data['resolution'],
            ])->save();

            $lockedIssue->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => 'tree_issue.resolved',
                'from_status' => 'in_progress',
                'to_status' => 'resolved',
                'metadata' => ['resolution' => $data['resolution']],
            ]);

            return $lockedIssue->refresh();
        });
    }
}
