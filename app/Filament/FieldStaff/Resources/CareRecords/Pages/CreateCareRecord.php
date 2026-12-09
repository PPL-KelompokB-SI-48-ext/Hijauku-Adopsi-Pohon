<?php

namespace App\Filament\FieldStaff\Resources\CareRecords\Pages;

use App\Filament\FieldStaff\Resources\CareRecords\CareRecordResource;
use App\Models\CareRecord as CareRecordModel;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateCareRecord extends CreateRecord
{
    protected static string $resource = CareRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTitle(): string
    {
        return 'Catat Realisasi Perawatan';
    }

    protected function handleRecordCreation(array $data): CareRecordModel
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        try {
            return app(\App\Actions\CareRecords\CreateCareRecord::class)->handle($actor, $data);
        } catch (ValidationException $e) {
            $mapped = [];
            foreach ($e->errors() as $key => $messages) {
                $prefixedKey = str_starts_with($key, 'data.') ? $key : 'data.'.$key;
                $mapped[$prefixedKey] = $messages;
            }

            throw ValidationException::withMessages($mapped);
        }
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->title('Realisasi perawatan berhasil dicatat.')
            ->success();
    }

    protected function getRedirectUrl(): string
    {
        return CareRecordResource::getUrl('index');
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction(),
            $this->getCancelFormAction(),
        ];
    }
}
