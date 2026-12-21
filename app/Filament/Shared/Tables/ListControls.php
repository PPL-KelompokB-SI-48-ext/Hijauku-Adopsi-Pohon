<?php

namespace App\Filament\Shared\Tables;

use App\Filament\Shared\Actions\ResetTableControls;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class ListControls
{
    public static function apply(Table $table, string $placeholder): Table
    {
        return $table
            ->searchPlaceholder($placeholder)
            ->filtersLayout(FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->headerActions([ResetTableControls::make()]);
    }

    public static function plotFilter(): SelectFilter
    {
        return SelectFilter::make('plot_id')
            ->label('Petak')
            ->placeholder('Semua Petak')
            ->relationship('plot', 'code')
            ->searchable()
            ->preload();
    }

    public static function speciesFilter(): SelectFilter
    {
        return SelectFilter::make('species_id')
            ->label('Jenis Pohon')
            ->placeholder('Semua Jenis')
            ->relationship('species', 'name')
            ->searchable()
            ->preload();
    }
}
