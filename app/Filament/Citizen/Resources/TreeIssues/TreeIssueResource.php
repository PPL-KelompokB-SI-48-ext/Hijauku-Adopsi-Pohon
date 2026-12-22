<?php

namespace App\Filament\Citizen\Resources\TreeIssues;

use App\Filament\Citizen\Resources\TreeIssues\Pages\CreateTreeIssue;
use App\Filament\Citizen\Resources\TreeIssues\Pages\ListTreeIssues;
use App\Filament\Shared\Resources\ReportedTreeIssueResource;

class TreeIssueResource extends ReportedTreeIssueResource
{
    public static function getPages(): array
    {
        return [
            'index' => ListTreeIssues::route('/'),
            'create' => CreateTreeIssue::route('/create'),
        ];
    }
}
