<?php

namespace App\Filament\Manager\Resources\Trees\Pages;

use App\Actions\Trees\UpdateTree;
use App\Filament\Manager\Resources\Trees\TreeResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTree extends EditRecord
{
    protected static string $resource = TreeResource::class;

    protected static ?string $title = 'Koreksi Inventaris Pohon';

    protected static ?string $breadcrumb = 'Koreksi';

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = auth()->user();

        abort_unless($actor instanceof User, 403);

        return app(UpdateTree::class)->handle($actor, $record, $data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Data inventaris pohon berhasil dikoreksi.';
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Simpan Perubahan');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->label('Batal');
    }
}

