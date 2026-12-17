<?php

namespace App\Filament\Shared\Actions;

use App\Actions\DeleteUnusedRecord;
use App\Actions\Sites\DeleteUnusedSite;
use App\Models\Site;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

final class RecordActions
{
    public static function edit(string $label, string $heading, string $handler): EditAction
    {
        return EditAction::make()
            ->label($label)
            ->authorize('update')
            ->modalHeading($heading)
            ->modalSubmitActionLabel('Simpan perubahan')
            ->successNotificationTitle('Perubahan disimpan.')
            ->using(function (Model $record, array $data, Action $action) use ($handler): Model {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                try {
                    return app($handler)->handle($actor, $record, $data);
                } catch (ValidationException $exception) {
                    $prefix = "mountedActions.{$action->getNestingIndex()}.data.";
                    throw ValidationException::withMessages(
                        collect($exception->errors())->mapWithKeys(fn ($messages, $key) => [$prefix.$key => $messages])->all()
                    );
                }
            });
    }

    public static function reason(string $label = 'Alasan perubahan'): Textarea
    {
        return Textarea::make('reason')->label($label)->required()->minLength(3)->maxLength(1000)->rows(2)->columnSpanFull();
    }

    public static function delete(string $heading, string $description, string $name = 'delete'): Action
    {
        return Action::make($name)
            ->label('Hapus')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->authorize('delete')
            ->requiresConfirmation()
            ->modalHeading($heading)
            ->modalDescription($description)
            ->modalSubmitActionLabel('Ya, hapus')
            ->schema([self::reason('Alasan penghapusan')])
            ->successNotificationTitle('Data dihapus. Riwayat tetap tersimpan.')
            ->action(function (Model $record, array $data, Action $action): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                $handler = $record instanceof Site ? DeleteUnusedSite::class : DeleteUnusedRecord::class;
                app($handler)->handle($actor, $record, $data['reason']);
                $action->success();
            });
    }
}
