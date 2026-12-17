<?php

namespace App\Filament\FieldStaff\Resources\FieldAssignments;

use App\Filament\FieldStaff\Resources\FieldAssignments\Pages\ListFieldAssignments;
use App\Filament\FieldStaff\Resources\FieldAssignments\Tables\FieldAssignmentsTable;
use App\Models\FieldAssignment;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class FieldAssignmentResource extends Resource
{
    protected static ?string $model = FieldAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Tugas Saya';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'tugas lapangan';

    protected static ?string $pluralModelLabel = 'tugas lapangan';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return FieldAssignmentsTable::configure($table);
    }

    /**
     * Restrict the list query to assignments owned by the authenticated field staff.
     * Policy alone is not sufficient; query scope prevents data leaks.
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        $query = parent::getEloquentQuery()
            ->with([
                'activity.site',
                'tree.species',
                'tree.plot',
                'activityLogs' => fn ($logs) => $logs->latest('id'),
            ]);

        if (! $user instanceof User || ! $user->isFieldStaff()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->forAssignee((int) $user->getKey());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFieldAssignments::route('/'),
        ];
    }
}
