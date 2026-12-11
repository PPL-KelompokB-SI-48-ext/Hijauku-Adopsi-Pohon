<?php

namespace App\Filament\Manager\Resources\TreeIssues\Pages;

use App\Filament\Manager\Resources\TreeIssues\TreeIssueResource;
use Filament\Resources\Pages\ListRecords;

class ListTreeIssues extends ListRecords
{
    protected static string $resource = TreeIssueResource::class;

    public function getSubheading(): ?string
    {
        return 'Daftar keluhan kondisi pohon yang dilaporkan warga dan petugas.';
    }
}
