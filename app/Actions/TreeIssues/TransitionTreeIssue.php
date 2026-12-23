<?php

namespace App\Actions\TreeIssues;

use App\Models\TreeIssue;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TransitionTreeIssue
{
    public function handle(User $actor, TreeIssue $issue, string $transition, string $value): TreeIssue
    {
        $config = match ($transition) {
            'reject' => [
                'ability' => 'reject',
                'expected_status' => 'submitted',
                'error_field' => 'reason',
                'error_message' => 'Hanya laporan berstatus dilaporkan yang dapat ditolak.',
                'new_status' => 'rejected',
                'field' => 'reason',
                'required_message' => 'Alasan penolakan wajib diisi.',
                'max_message' => 'Alasan penolakan maksimal 1000 karakter.',
                'activity' => 'tree_issue.rejected',
                'set_reviewer' => true,
            ],
            'resolve' => [
                'ability' => 'resolve',
                'expected_status' => 'in_progress',
                'error_field' => 'status',
                'error_message' => 'Hanya laporan yang sedang ditangani yang dapat diselesaikan.',
                'new_status' => 'resolved',
                'field' => 'resolution',
                'required_message' => 'Catatan penyelesaian wajib diisi.',
                'max_message' => 'Catatan penyelesaian maksimal 1000 karakter.',
                'activity' => 'tree_issue.resolved',
                'set_reviewer' => false,
            ],
            default => throw new \InvalidArgumentException('Transisi laporan pohon tidak dikenal.'),
        };
        $value = trim($value);

        return DB::transaction(function () use ($actor, $issue, $config, $value): TreeIssue {
            $lockedIssue = TreeIssue::query()
                ->lockForUpdate()
                ->findOrFail($issue->getKey());

            Gate::forUser($actor)->authorize($config['ability'], $lockedIssue);

            if ($lockedIssue->status !== $config['expected_status']) {
                throw ValidationException::withMessages([
                    $config['error_field'] => $config['error_message'],
                ]);
            }

            $data = Validator::make([$config['field'] => $value], [
                $config['field'] => ['required', 'string', 'max:1000'],
            ], [
                "{$config['field']}.required" => $config['required_message'],
                "{$config['field']}.max" => $config['max_message'],
            ])->validate();

            $attributes = [
                'status' => $config['new_status'],
                'resolution' => $data[$config['field']],
            ];

            if ($config['set_reviewer']) {
                $attributes['reviewer_id'] = $actor->getKey();
            }

            $lockedIssue->forceFill($attributes)->save();

            $lockedIssue->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => $config['activity'],
                'from_status' => $config['expected_status'],
                'to_status' => $config['new_status'],
                'metadata' => [$config['field'] => $data[$config['field']]],
            ]);

            return $lockedIssue->refresh();
        });
    }
}
