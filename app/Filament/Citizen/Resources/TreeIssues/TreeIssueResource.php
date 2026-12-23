<?php

namespace App\Filament\Citizen\Resources\TreeIssues;

use App\Filament\Citizen\Resources\TreeIssues\Pages\CreateTreeIssue;
use App\Filament\Citizen\Resources\TreeIssues\Pages\ListTreeIssues;
use App\Filament\Shared\Resources\TreeIssueResource as BaseTreeIssueResource;

class TreeIssueResource extends BaseTreeIssueResource
{
    public static function getPages(): array
    {
        return [
            'index' => ListTreeIssues::route('/'),
            'create' => CreateTreeIssue::route('/create'),
        ];
    }
}
