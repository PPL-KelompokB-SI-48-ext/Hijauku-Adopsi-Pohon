<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasWorkflowAuditSummary
{
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    /**
     * Riwayat audit verifikasi dan perubahan keputusan secara kronologis.
     */
    public function auditTrail(): MorphMany
    {
        return $this->activityLogs()->with('actor')->orderBy('created_at', 'asc');
    }

    /**
     * Ringkasan kronologis jejak audit untuk keperluan verifikasi dan audit sistem.
     *
     * @return list<array<string, mixed>>
     */
    public function getAuditSummary(): array
    {
        $labels = static::auditActionLabels();

        return $this->auditTrail()
            ->get()
            ->map(function (ActivityLog $log) use ($labels): array {
                $actor = $log->actor;
                $role = $actor?->role;

                return [
                    'time' => $log->created_at?->format('d M Y H:i:s'),
                    'actor' => $actor?->name ?? 'Sistem',
                    'role' => $role instanceof BackedEnum ? $role->value : (string) ($role ?? '-'),
                    'action' => $labels[$log->action] ?? $log->action,
                    'from_status' => $log->from_status,
                    'to_status' => $log->to_status,
                    'note' => $log->metadata['decision_reason'] ?? $log->metadata['reason'] ?? $log->metadata['note'] ?? null,
                    'changes' => $log->metadata['changes'] ?? null,
                ];
            })
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected static function defaultAuditActionLabels(string $prefix, string $createdLabel): array
    {
        return [
            "{$prefix}.created" => $createdLabel,
            "{$prefix}.verified" => 'Verifikasi Diterima',
            "{$prefix}.returned" => 'Dikembalikan untuk Perbaikan',
            "{$prefix}.corrected" => 'Koreksi Data Tercatat',
            "{$prefix}.resubmitted" => 'Diajukan Ulang setelah Perbaikan',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected static function auditActionLabels(): array
    {
        return [];
    }
}
