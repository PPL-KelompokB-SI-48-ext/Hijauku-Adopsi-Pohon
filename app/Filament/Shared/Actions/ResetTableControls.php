<?php

namespace App\Filament\Shared\Actions;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;

class ResetTableControls
{
    public static function make(): Action
    {
        return Action::make('reset')
            ->label('Atur Ulang')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->action(function (HasTable $livewire): void {
                $livewire->removeTableFilters();
                $livewire->resetTableSearch();
            });
    }
}
