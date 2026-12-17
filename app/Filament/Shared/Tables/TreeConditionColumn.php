<?php

namespace App\Filament\Shared\Tables;

use App\Enums\TreeCondition;
use Filament\Tables\Columns\TextColumn;

final class TreeConditionColumn
{
    public static function make(): TextColumn
    {
        return TextColumn::make('initial_condition')
            ->label('Kondisi Awal')
            ->badge()
            ->formatStateUsing(fn (?string $state): string => self::label($state))
            ->color(fn (?string $state): string => match ($state) {
                'healthy', TreeCondition::SangatBaik->value, TreeCondition::Baik->value => 'success',
                TreeCondition::Cukup->value => 'warning',
                TreeCondition::KurangBaik->value => 'danger',
                default => 'gray',
            });
    }

    public static function label(?string $state): string
    {
        // Data percontohan lama masih menggunakan nilai "healthy".
        return match ($state) {
            null, '' => '-',
            'healthy' => 'Sehat',
            default => TreeCondition::tryFrom($state)?->getLabel() ?? ucfirst(str_replace('_', ' ', $state)),
        };
    }
}
