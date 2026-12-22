<?php

namespace App\Filament\Shared\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class RegistrationTableControls
{
    public const DATE_TIME_FORMAT = 'd M Y, H:i \W\I\B';

    public const DATE_TIME_SECONDS_FORMAT = 'd M Y, H:i:s \W\I\B';

    /**
     * @return array<string, string>
     */
    public static function statusLabels(bool $detailed = false): array
    {
        return [
            'registered' => $detailed ? 'Terdaftar (Belum Hadir)' : 'Terdaftar',
            'attended' => 'Hadir',
            'cancelled' => 'Dibatalkan',
        ];
    }

    public static function statusColumn(string $label, bool $detailed = false): TextColumn
    {
        $labels = self::statusLabels($detailed);

        return TextColumn::make('status')
            ->label($label)
            ->badge()
            ->formatStateUsing(fn (string $state): string => $labels[$state] ?? ucfirst(str_replace('_', ' ', $state)))
            ->color(fn (string $state): string => match ($state) {
                'registered' => $detailed ? 'warning' : 'success',
                'attended' => $detailed ? 'success' : 'info',
                'cancelled' => 'danger',
                default => 'gray',
            });
    }

    public static function statusFilter(string $label, bool $detailed = false): SelectFilter
    {
        return SelectFilter::make('status')
            ->label($label)
            ->placeholder('Semua Status')
            ->options(self::statusLabels($detailed))
            ->native(false);
    }
}
