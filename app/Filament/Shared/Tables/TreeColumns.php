<?php

namespace App\Filament\Shared\Tables;

use Filament\Tables\Columns\TextColumn;

class TreeColumns
{
    public static function code(bool $mediumWeight = true): TextColumn
    {
        $column = TextColumn::make('code')
            ->label('Kode Pohon')
            ->searchable()
            ->sortable();

        return $mediumWeight ? $column->weight('medium') : $column;
    }

    public static function species(): TextColumn
    {
        return TextColumn::make('species.name')
            ->label('Jenis Pohon')
            ->searchable()
            ->sortable()
            ->default('-');
    }

    public static function plot(bool $searchable = true, bool $toggleable = false): TextColumn
    {
        $column = TextColumn::make('plot.code')
            ->label('Petak')
            ->sortable()
            ->default('-');

        if ($searchable) {
            $column->searchable();
        }

        return $toggleable ? $column->toggleable() : $column;
    }

    public static function plantedOn(): TextColumn
    {
        return TextColumn::make('planted_on')
            ->label('Tanggal Tanam')
            ->date('d/m/Y')
            ->sortable()
            ->placeholder('-');
    }
}

