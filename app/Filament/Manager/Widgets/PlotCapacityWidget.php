<?php

namespace App\Filament\Manager\Widgets;

use App\Filament\Manager\Resources\Plots\PlotResource;
use App\Models\Plot;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;
use Livewire\WithPagination;

class PlotCapacityWidget extends Widget
{
    use WithPagination;

    protected static ?int $sort = 0;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.manager.widgets.plot-capacity';

    public static function canView(): bool
    {
        return Gate::allows('viewAny', Plot::class);
    }

    protected function getViewData(): array
    {
        return [
            'plots' => PlotResource::getEloquentQuery()
                ->orderBy('code')
                ->orderBy('id')
                ->paginate(6, pageName: 'petak'),
        ];
    }
}
