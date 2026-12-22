<?php

namespace App\Filament\Shared\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

final class CareReviewStatus
{
    public static function column(): TextColumn
    {
        return WorkflowTableComponents::reviewStatusColumn(sortable: true);
    }

    public static function filter(): SelectFilter
    {
        return WorkflowTableComponents::reviewStatusFilter();
    }
}
