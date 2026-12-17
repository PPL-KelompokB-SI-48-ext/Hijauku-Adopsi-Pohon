<?php

namespace App\Filament\FieldStaff\Resources\Trees\Tables;

use App\Filament\Shared\Tables\ListControls;
use App\Filament\Shared\Tables\TreeConditionColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TreesTable
{
    public static function configure(Table $table): Table
    {
        return ListControls::apply($table, 'Cari kode atau jenis pohon...')
            ->filters([ListControls::speciesFilter(), ListControls::plotFilter()])
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Pohon')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('species.name')
                    ->label('Jenis Pohon')
                    ->searchable()
                    ->sortable()
                    ->default('-'),

                TextColumn::make('plot.code')
                    ->label('Petak')
                    ->searchable()
                    ->sortable()
                    ->default('-'),

                TreeConditionColumn::make(),

                TextColumn::make('planted_on')
                    ->label('Tanggal Tanam')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->emptyStateHeading('Belum ada pohon')
            ->emptyStateDescription('Mulai mencatat pohon baru untuk inventaris.')
            ->defaultSort('code');
    }
}
