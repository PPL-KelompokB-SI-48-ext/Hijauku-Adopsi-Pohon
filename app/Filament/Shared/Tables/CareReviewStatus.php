<?php

namespace App\Filament\Shared\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

final class CareReviewStatus
{
    public static function column(): TextColumn
    {
        return TextColumn::make('status')
            ->label('Status')
            ->badge()
            ->formatStateUsing(fn (string $state): string => match ($state) {
                'submitted', 'diajukan' => 'Diajukan',
                'verified', 'terverifikasi' => 'Terverifikasi',
                'returned', 'dikembalikan' => 'Dikembalikan',
                'draft' => 'Draf',
                default => ucfirst(str_replace('_', ' ', $state)),
            })
            ->color(fn (string $state): string => match ($state) {
                'submitted', 'diajukan' => 'warning',
                'verified', 'terverifikasi' => 'success',
                'returned', 'dikembalikan' => 'danger',
                'draft' => 'gray',
                default => 'gray',
            })
            ->sortable();
    }

    public static function filter(): SelectFilter
    {
        return SelectFilter::make('status')
            ->label('Status')
            ->placeholder('Semua Status')
            ->options([
                'submitted' => 'Diajukan',
                'verified' => 'Terverifikasi',
                'returned' => 'Dikembalikan',
                'draft' => 'Draf',
            ])
            ->native(false);
    }
}
