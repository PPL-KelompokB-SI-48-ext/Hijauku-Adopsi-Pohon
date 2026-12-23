<?php

namespace App\Filament\FieldStaff\Resources\TreeIssues;

use App\Filament\FieldStaff\Resources\TreeIssues\Pages\CreateTreeIssue;
use App\Filament\FieldStaff\Resources\TreeIssues\Pages\ListTreeIssues;
use App\Filament\Shared\Resources\ReportedTreeIssueResource;
use Illuminate\Database\Eloquent\Builder;

class TreeIssueResource extends ReportedTreeIssueResource
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('assignee');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTreeIssues::route('/'),
            'create' => CreateTreeIssue::route('/create'),
        ];
    }
}
