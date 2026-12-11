<?php

namespace App\Filament\Citizen\Resources\Trees;

use App\Filament\Citizen\Resources\Trees\Pages\ListTrees;
use App\Filament\Citizen\Resources\Trees\Tables\TreesTable;
use App\Models\Tree;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TreeResource extends Resource
{
    protected static ?string $model = Tree::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'Katalog Pohon';

    protected static string|UnitEnum|null $navigationGroup = 'Adopsi';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'pohon';

    protected static ?string $pluralModelLabel = 'katalog pohon';

    public static function canViewAny(): bool
    {
        return auth()->user()?->isCitizen() ?? false;
    }

    public static function can(UnitEnum|string $action, ?Model $record = null): bool
    {
        $actionName = $action instanceof UnitEnum ? $action->name : (string) $action;
        $user = auth()->user();

        if (! $user || ! $user->isCitizen()) {
            return false;
        }

        if (in_array($actionName, ['create', 'edit', 'delete', 'forceDelete', 'restore'], true)) {
            return false;
        }

        if ($record instanceof Tree && ! $record->isAvailableForAdoption()) {
            return false;
        }

        return true;
    }

    public static function table(Table $table): Table
    {
        return TreesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->availableForAdoption()
            ->with(['species', 'plot.site']);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTrees::route('/'),
        ];
    }
}

