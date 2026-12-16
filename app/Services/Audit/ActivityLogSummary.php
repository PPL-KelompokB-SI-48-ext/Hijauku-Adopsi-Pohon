<?php

namespace App\Services\Audit;

use App\Models\ActivityLog;
use BackedEnum;
use Illuminate\Database\Eloquent\Collection;

final class ActivityLogSummary
{
    /**
     * @param  Collection<int, ActivityLog>  $logs
     * @param  array<string, string>  $actionLabels
     * @return list<array<string, mixed>>
     */
    public static function project(Collection $logs, array $actionLabels): array
    {
        return $logs->map(static function (ActivityLog $log) use ($actionLabels): array {
            $actor = $log->actor;
            $role = $actor?->role;

            return [
                'time' => $log->created_at?->format('d M Y H:i:s'),
                'actor' => $actor?->name ?? 'Sistem',
                'role' => $role instanceof BackedEnum ? $role->value : (string) ($role ?? '-'),
                'action' => $actionLabels[$log->action] ?? $log->action,
                'from_status' => $log->from_status,
                'to_status' => $log->to_status,
                'note' => $log->metadata['decision_reason'] ?? $log->metadata['reason'] ?? $log->metadata['note'] ?? null,
                'changes' => $log->metadata['changes'] ?? null,
            ];
        })->all();
    }
}
