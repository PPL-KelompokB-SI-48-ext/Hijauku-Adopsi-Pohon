<?php

namespace App\Filament\Shared\Pages;

use App\Filament\Concerns\CreatesTreeIssue;
use Filament\Resources\Pages\CreateRecord;

abstract class CreateTreeIssueRecord extends CreateRecord
{
    use CreatesTreeIssue;

    protected static ?string $title = 'Laporkan Masalah Pohon';

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        $resource = $this->getTreeIssueResource();

        return $resource::getUrl('index');
    }

    /** @return class-string */
    abstract protected function getTreeIssueResource(): string;
}
