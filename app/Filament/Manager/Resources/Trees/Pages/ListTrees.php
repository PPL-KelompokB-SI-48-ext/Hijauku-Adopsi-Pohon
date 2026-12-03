<?php

namespace App\Filament\Manager\Resources\Trees\Pages;

use App\Filament\Manager\Resources\Trees\TreeResource;
use Filament\Resources\Pages\ListRecords;

class ListTrees extends ListRecords
{
    protected static string $resource = TreeResource::class;

    protected static ?string $title = 'Inventaris Pohon';

    protected static ?string $breadcrumb = 'Daftar';

    protected function getHeaderActions(): array
    {
        return [];
    }
}

