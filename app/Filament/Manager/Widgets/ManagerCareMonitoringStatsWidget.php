<?php

namespace App\Filament\Manager\Widgets;

use App\Models\CarePlan;
use App\Models\User;
use App\Services\GrowthObservations\GrowthSummaryService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ManagerCareMonitoringStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected int|array|null $columns = ['@xl' => 2, '!@lg' => 2];

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isManager();
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $summary = app(GrowthSummaryService::class)->summarize();
        $totalTrees = (int) $summary['total_trees_count'];
        $monitoredTrees = (int) $summary['monitored_trees_count'];
        $unmonitoredTrees = (int) $summary['unmonitored_trees_count'];
        $monitoredPercent = $totalTrees > 0 ? round(($monitoredTrees / $totalTrees) * 100, 1) : 0.0;

        $overdueCount = CarePlan::query()->overdue()->count();

        return [
            Stat::make('Terpantau 30 Hari', $monitoredTrees.' Pohon')
                ->description(number_format($monitoredPercent, 1).'% dari total inventaris ('.$unmonitoredTrees.' belum terpantau)')
                ->color('info'),

            Stat::make('Perawatan Terlambat', $overdueCount.' Agenda')
                ->description($overdueCount > 0 ? 'Perlu tindakan segera' : 'Semua jadwal terkendali')
                ->color($overdueCount > 0 ? 'danger' : 'success'),
        ];
    }
}
