<?php

namespace App\Filament\FieldStaff\Resources\Trees\Tables;

use App\Filament\Shared\Tables\ListControls;
use App\Filament\Shared\Tables\TreeColumns;
use App\Filament\Shared\Tables\TreeConditionColumn;
use Filament\Tables\Table;

class TreesTable
{
    public static function configure(Table $table): Table
    {
        return ListControls::apply($table, 'Cari kode atau jenis pohon...')
            ->filters([ListControls::speciesFilter(), ListControls::plotFilter()])
            ->columns([
                TreeColumns::code(mediumWeight: false),
                TreeColumns::species(),
                TreeColumns::plot(),
                TreeConditionColumn::make(),
                TreeColumns::plantedOn(),
            ])
            ->emptyStateHeading('Belum ada pohon')
            ->emptyStateDescription('Mulai mencatat pohon baru untuk inventaris.')
            ->defaultSort('code');
    }
}
