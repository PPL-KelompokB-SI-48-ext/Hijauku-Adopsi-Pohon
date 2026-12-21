<?php

namespace App\Filament\Citizen\Resources\Trees\Pages;

use App\Filament\Citizen\Resources\Trees\TreeResource;
use Filament\Resources\Pages\ListRecords;

class ListTrees extends ListRecords
{
    protected static string $resource = TreeResource::class;

    protected static ?string $title = 'Katalog Pohon Tersedia';

    protected static ?string $breadcrumb = 'Katalog Pohon';

    protected function getHeaderActions(): array
    {
        return [];
    }
}

