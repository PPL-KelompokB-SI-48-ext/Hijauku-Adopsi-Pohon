<?php

namespace App\Filament\Manager\Resources\Trees;

use App\Filament\Manager\Resources\Trees\Pages\EditTree;
use App\Filament\Manager\Resources\Trees\Pages\ListTrees;
use App\Filament\Manager\Resources\Trees\Schemas\TreeForm;
use App\Filament\Manager\Resources\Trees\Tables\TreesTable;
use App\Models\Tree;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TreeResource extends Resource
{
    protected static ?string $model = Tree::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Inventaris Pohon';

    protected static string|UnitEnum|null $navigationGroup = 'Inventaris Pohon';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'pohon';

    protected static ?string $pluralModelLabel = 'inventaris pohon';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return TreeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TreesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['species', 'plot.site', 'plantingBatch']);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTrees::route('/'),
            'edit' => EditTree::route('/{record}/edit'),
        ];
    }
}

