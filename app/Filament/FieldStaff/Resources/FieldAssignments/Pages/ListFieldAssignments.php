<?php

namespace App\Filament\FieldStaff\Resources\FieldAssignments\Pages;

use App\Filament\FieldStaff\Resources\FieldAssignments\FieldAssignmentResource;
use Filament\Resources\Pages\ListRecords;

class ListFieldAssignments extends ListRecords
{
    protected static string $resource = FieldAssignmentResource::class;

    protected static ?string $title = 'Tugas Lapangan Saya';

    protected ?string $subheading = 'Daftar penugasan teknis pemeliharaan dan pemantauan pohon yang dialokasikan kepada Anda.';
}
