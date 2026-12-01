<?php

namespace App\Filament\FieldStaff\Resources\Trees\Pages;

use App\Actions\Trees\CreateTree as CreateTreeAction;
use App\Filament\FieldStaff\Resources\Trees\TreeResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTree extends CreateRecord
{
    protected static ?string $title = 'Catat Pohon Baru';

    protected static ?string $breadcrumb = 'Catat Pohon';

    protected static string $resource = TreeResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();

        abort_unless($actor instanceof User, 403);

        return app(CreateTreeAction::class)->handle($actor, $data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Pohon berhasil dicatat ke dalam inventaris.';
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Simpan Pohon');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->label('Batal');
    }
}
