<?php

namespace App\Filament\Manager\Widgets;

use App\Models\GrowthObservation;
use App\Models\User;
use App\Services\GrowthObservations\GrowthSummaryService;
use Filament\Widgets\Widget;

class GrowthConditionChartWidget extends Widget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    protected string $view = 'filament.manager.widgets.growth-condition-chart-widget';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isManager();
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return app(GrowthSummaryService::class)->chartData();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $summary = app(GrowthSummaryService::class)->summarize();
        $total = max(0, (int) $summary['total_trees_count']);
        $counts = $summary['condition_counts'];

        $definitions = [
            [
                'key' => GrowthObservation::CONDITION_HEALTHY,
                'label' => 'Baik / Sehat',
                'color' => '#10b981',
            ],
            [
                'key' => GrowthObservation::CONDITION_FAIR,
                'label' => 'Cukup Baik',
                'color' => '#0ea5e9',
            ],
            [
                'key' => GrowthObservation::CONDITION_NEEDS_RECOVERY,
                'label' => 'Perlu Pemulihan',
                'color' => '#f59e0b',
            ],
            [
                'key' => 'unmonitored',
                'label' => 'Belum Terpantau (>30 Hari)',
                'color' => '#94a3b8',
            ],
        ];

        $items = array_map(function (array $definition) use ($counts, $total): array {
            $count = (int) ($counts[$definition['key']] ?? 0);
            $percentage = $total > 0 ? round(($count / $total) * 100, 1) : 0.0;

            return [
                'label' => $definition['label'],
                'count' => $count,
                'percentage' => $percentage,
                'color' => $definition['color'],
            ];
        }, $definitions);

        return [
            'totalTrees' => $total,
            'items' => $items,
            'disclaimer' => $summary['disclaimer'],
        ];
    }
}
