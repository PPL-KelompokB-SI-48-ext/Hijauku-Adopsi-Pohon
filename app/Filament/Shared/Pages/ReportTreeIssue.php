<?php

namespace App\Filament\Shared\Pages;

use App\Filament\Concerns\CreatesTreeIssue;
use Filament\Resources\Pages\CreateRecord;

abstract class ReportTreeIssue extends CreateRecord
{
    use CreatesTreeIssue;

    protected static ?string $title = 'Laporkan Masalah Pohon';

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
