<?php

namespace App\Filament\Citizen\Resources\AdoptionRequests\Pages;

use App\Actions\Adoptions\CreateAdoptionRequestAction;
use App\Filament\Citizen\Resources\AdoptionRequests\AdoptionRequestResource;
use App\Models\Tree;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAdoptionRequest extends CreateRecord
{
    protected static string $resource = AdoptionRequestResource::class;

    protected static ?string $title = 'Ajukan Adopsi Pohon';

    protected static ?string $breadcrumb = 'Ajukan';

    protected static bool $canCreateAnother = false;

    public function mount(): void
    {
        parent::mount();

        $requestedTreeId = request()->integer('tree_id');
        $actor = auth()->user();

        if ($requestedTreeId > 0 && $actor instanceof User) {
            $tree = Tree::query()
                ->eligibleForAdoptionRequest($actor)
                ->find($requestedTreeId);

            if ($tree) {
                $this->form->fill([
                    'tree_id' => $tree->getKey(),
                ]);
            } else {
                Notification::make()
                    ->warning()
                    ->title('Pohon tidak tersedia untuk diajukan')
                    ->body('Pohon yang dipilih sudah dialokasikan atau sudah memiliki permohonan aktif dari akun Anda.')
                    ->send();
            }
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();

        abort_unless($actor instanceof User, 403);

        return app(CreateAdoptionRequestAction::class)
            ->handle($actor, $data);
    }

    protected function getRedirectUrl(): string
    {
        return AdoptionRequestResource::getUrl('index');
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Kirim Permohonan');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()
            ->label('Batal');
    }
}
