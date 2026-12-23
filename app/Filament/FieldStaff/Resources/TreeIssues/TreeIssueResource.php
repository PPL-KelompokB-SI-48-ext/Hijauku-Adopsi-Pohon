<?php

namespace App\Filament\FieldStaff\Resources\TreeIssues;

use App\Filament\FieldStaff\Resources\TreeIssues\Pages\CreateTreeIssue;
use App\Filament\FieldStaff\Resources\TreeIssues\Pages\ListTreeIssues;
use App\Filament\Shared\Resources\TreeIssueResource as BaseTreeIssueResource;

class TreeIssueResource extends BaseTreeIssueResource
{
    protected static function getEagerLoads(): array
    {
        return ['tree.species', 'assignee'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTreeIssues::route('/'),
            'create' => CreateTreeIssue::route('/create'),
        ];
    }
}
