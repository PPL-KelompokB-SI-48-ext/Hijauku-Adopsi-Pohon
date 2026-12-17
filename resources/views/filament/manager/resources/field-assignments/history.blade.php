<div class="space-y-3 text-sm">
    @forelse ($record->activityLogs as $log)
        @php
            $actionLabel = match ($log->action) {
                'field_assignment.created' => 'Penugasan dibuat',
                'field_assignment.confirmed' => 'Dikonfirmasi petugas',
                'field_assignment.rejected' => 'Ditolak petugas',
                'field_assignment.updated' => 'Penugasan diubah',
                'field_assignment.cancelled' => 'Penugasan dibatalkan bersama kegiatan',
                default => $log->action,
            };
            $before = $log->metadata['before'] ?? null;
            $after = $log->metadata['after'] ?? null;
        @endphp

        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-semibold text-slate-900">{{ $actionLabel }}</span>
                <span class="text-xs text-slate-500">
                    {{ $log->created_at?->format('d M Y, H:i') }} WIB
                </span>
            </div>

            <div class="text-xs text-slate-600">
                Pelaksana: <span class="font-medium text-slate-800">{{ $log->actor?->name ?? 'Sistem' }}</span>
                @if ($log->from_status || $log->to_status)
                    <span class="mx-1">|</span>
                    Status: <span class="font-medium text-slate-800">{{ $log->from_status ?? '-' }} -> {{ $log->to_status ?? '-' }}</span>
                @endif
            </div>

            @if (! empty($log->metadata['reason']))
                <div class="text-xs text-slate-700">
                    Alasan: {{ $log->metadata['reason'] }}
                </div>
            @endif

            @if (! empty($log->metadata['note']))
                <div class="text-xs text-slate-700">
                    Catatan: {{ $log->metadata['note'] }}
                </div>
            @endif

            @if (is_array($before) && is_array($after))
                <div class="text-xs text-slate-600 space-y-0.5 pt-1 border-t border-slate-200">
                    @if (($before['assignee_id'] ?? null) !== ($after['assignee_id'] ?? null))
                        <div>Petugas: {{ $before['assignee_name'] ?? '-' }} -> {{ $after['assignee_name'] ?? '-' }}</div>
                    @endif
                    @if (($before['tree_id'] ?? null) !== ($after['tree_id'] ?? null))
                        <div>Pohon: {{ $before['tree_code'] ?? '-' }} -> {{ $after['tree_code'] ?? '-' }}</div>
                    @endif
                    @if (($before['activity_id'] ?? null) !== ($after['activity_id'] ?? null))
                        <div>Kegiatan: {{ $before['activity_title'] ?? '-' }} -> {{ $after['activity_title'] ?? '-' }}</div>
                    @endif
                    @if (($before['due_at'] ?? null) !== ($after['due_at'] ?? null))
                        <div>Tenggat diperbarui</div>
                    @endif
                </div>
            @endif
        </div>
    @empty
        <p class="text-slate-500">Belum ada riwayat perubahan untuk penugasan ini.</p>
    @endforelse
</div>
