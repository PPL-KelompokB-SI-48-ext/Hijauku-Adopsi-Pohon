<?php

namespace App\Filament\Citizen\Resources\TreeIssues\Pages;

use App\Filament\Citizen\Resources\TreeIssues\TreeIssueResource;
use App\Filament\Shared\Pages\CreateTreeIssueRecord;

class CreateTreeIssue extends CreateTreeIssueRecord
{
    protected static string $resource = TreeIssueResource::class;

    protected function getTreeIssueResource(): string
    {
        return TreeIssueResource::class;
    }
}
