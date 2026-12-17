<?php

namespace App\Filament\FieldStaff\Widgets;

use App\Models\FieldAssignment;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MyAssignmentsOverviewWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    protected int|array|null $columns = ['default' => 1, 'md' => 2, 'xl' => 4];

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isFieldStaff();
    }

    protected function getStats(): array
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->isFieldStaff()) {
            return [];
        }

        $now = now();
        $deadlineWindowEnd = $now->copy()->addDay();

        $assignments = FieldAssignment::query()
            ->where('assignee_id', $user->getKey())
            ->get(['id', 'status', 'due_at']);

        $total = $assignments->count();
        $pending = $assignments->where('status', FieldAssignment::STATUS_ASSIGNED)->count();
        $confirmed = $assignments->where('status', FieldAssignment::STATUS_CONFIRMED)->count();
        $dueSoon = $assignments
            ->filter(fn (FieldAssignment $assignment): bool => in_array($assignment->status, [
                FieldAssignment::STATUS_ASSIGNED,
                FieldAssignment::STATUS_CONFIRMED,
            ], true)
                && $assignment->due_at !== null
                && $assignment->due_at->gte($now)
                && $assignment->due_at->lte($deadlineWindowEnd))
            ->count();

        return [
            Stat::make('Total Tugas Saya', number_format($total))
                ->description('Penugasan aktif & riwayat')
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->color('primary'),
            Stat::make('Menunggu Konfirmasi', number_format($pending))
                ->description('Perlu respon Anda')
                ->icon(Heroicon::OutlinedClock)
                ->color('warning'),
            Stat::make('Dikonfirmasi', number_format($confirmed))
                ->description('Siap dikerjakan')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success'),
            Stat::make('Mendekati Batas', number_format($dueSoon))
                ->description('Jatuh tempo <= 24 jam ke depan')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->color($dueSoon > 0 ? 'warning' : 'gray'),
        ];
    }
}
