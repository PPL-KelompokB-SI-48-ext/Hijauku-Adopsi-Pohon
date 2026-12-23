<?php

namespace App\Filament\Shared\Resources;

use App\Filament\Shared\Schemas\TreeIssueForm;
use App\Filament\Shared\Tables\TreeIssueTable;
use App\Models\TreeIssue;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

abstract class TreeIssueResource extends Resource
{
    protected static ?string $model = TreeIssue::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $navigationLabel = 'Laporan Pohon';

    protected static ?string $modelLabel = 'Laporan Masalah Pohon';

    protected static ?string $pluralModelLabel = 'Laporan Masalah Pohon';

    protected static ?string $slug = 'laporan-pohon';

    public static function form(Schema $schema): Schema
    {
        return TreeIssueForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TreeIssueTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(static::getEagerLoads());
        $user = auth()->user();

        return $user instanceof User
            ? $query->accessibleTo($user)
            : $query->whereKey([]);
    }

    /**
     * @return array<int, string>
     */
    protected static function getEagerLoads(): array
    {
        return ['tree.species'];
    }
}
