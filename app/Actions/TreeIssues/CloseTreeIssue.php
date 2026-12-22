<?php

namespace App\Actions\TreeIssues;

use App\Models\TreeIssue;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

abstract class CloseTreeIssue
{
    protected function close(User $actor, TreeIssue $issue, string $note, bool $rejected): TreeIssue
    {
        return DB::transaction(function () use ($actor, $issue, $note, $rejected): TreeIssue {
            $locked = TreeIssue::query()->lockForUpdate()->findOrFail($issue->getKey());
            Gate::forUser($actor)->authorize($rejected ? 'reject' : 'resolve', $locked);

            $from = $rejected ? 'submitted' : 'in_progress';
            $to = $rejected ? 'rejected' : 'resolved';
            if ($locked->status !== $from) {
                throw ValidationException::withMessages($rejected
                    ? ['reason' => 'Hanya laporan berstatus dilaporkan yang dapat ditolak.']
                    : ['status' => 'Hanya laporan yang sedang ditangani yang dapat diselesaikan.']);
            }

            $field = $rejected ? 'reason' : 'resolution';
            $label = $rejected ? 'Alasan penolakan' : 'Catatan penyelesaian';
            $metadata = Validator::make([$field => trim($note)], [
                $field => ['required', 'string', 'max:1000'],
            ], [
                "{$field}.required" => "{$label} wajib diisi.",
                "{$field}.max" => "{$label} maksimal 1000 karakter.",
            ])->validate();

            if ($rejected) {
                $locked->reviewer_id = $actor->getKey();
            }
            $locked->forceFill(['status' => $to, 'resolution' => $metadata[$field]])->save();
            $locked->activityLogs()->create([
                'actor_id' => $actor->getKey(),
                'action' => "tree_issue.{$to}",
                'from_status' => $from,
                'to_status' => $to,
                'metadata' => $metadata,
            ]);

            return $locked->refresh();
        });
    }
}
