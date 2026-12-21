<?php

namespace App\Filament\Shared\Tables;

use App\Models\GrowthObservation;
use App\Models\Tree;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

final class GrowthObservationTableControls
{
    public static function treeColumn(): TextColumn
    {
        return TextColumn::make('tree.code')
            ->label('Pohon')
            ->description(fn (GrowthObservation $record): ?string => $record->tree
                ? ($record->tree->species?->name.' - Petak '.$record->tree->plot?->code)
                : null)
            ->searchable()
            ->sortable();
    }

    public static function dateColumn(): TextColumn
    {
        return TextColumn::make('observed_on')
            ->label('Tanggal')
            ->date('d M Y')
            ->sortable();
    }

    public static function heightColumn(): TextColumn
    {
        return TextColumn::make('height_cm')
            ->label('Tinggi (cm)')
            ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.').' cm')
            ->sortable();
    }

    public static function diameterColumn(): TextColumn
    {
        return TextColumn::make('diameter_cm')
            ->label('Diameter (cm)')
            ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.').' cm')
            ->sortable();
    }

    public static function conditionColumn(): TextColumn
    {
        return TextColumn::make('condition')
            ->label('Kondisi')
            ->badge()
            ->formatStateUsing(fn (string $state): string => GrowthObservation::conditionLabel($state))
            ->color(fn (string $state): string => match ($state) {
                GrowthObservation::CONDITION_HEALTHY => 'success',
                GrowthObservation::CONDITION_FAIR => 'info',
                GrowthObservation::CONDITION_NEEDS_RECOVERY => 'warning',
                default => 'gray',
            });
    }

    public static function conditionFilter(): SelectFilter
    {
        return SelectFilter::make('condition')
            ->label('Kondisi')
            ->placeholder('Semua Kondisi')
            ->options(GrowthObservation::conditionOptions())
            ->native(false);
    }

    public static function treeFilter(): SelectFilter
    {
        return SelectFilter::make('tree_id')
            ->label('Pohon')
            ->placeholder('Semua Pohon')
            ->options(fn (): array => Tree::query()
                ->with('species')
                ->orderBy('code')
                ->get()
                ->mapWithKeys(fn (Tree $tree): array => [
                    $tree->id => $tree->code.($tree->species ? ' ('.$tree->species->name.')' : ''),
                ])
                ->all())
            ->searchable()
            ->preload();
    }
}
