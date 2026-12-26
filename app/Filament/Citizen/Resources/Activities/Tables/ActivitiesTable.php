<?php

namespace App\Filament\Citizen\Resources\Activities\Tables;

use App\Actions\Activities\RegisterForActivity;
use App\Filament\Shared\Actions\ResetTableControls;
use App\Filament\Shared\Tables\ActivityTableControls;
use App\Models\Activity;
use App\Models\ActivityRegistration;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->filters([ActivityTableControls::kindFilter()], layout: FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->searchPlaceholder('Cari kegiatan...')
            ->headerActions([ResetTableControls::make()])
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([self::registerAction()])
            ->defaultPaginationPageOption(20)
            ->paginationPageOptions([20, 50])
            ->emptyStateHeading('Belum ada kegiatan yang tersedia')
            ->emptyStateDescription('Saat ini belum ada agenda kegiatan lapangan terbuka untuk pendaftaran.')
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->defaultSort('starts_at');
    }

    /**
     * @return array<int, TextColumn>
     */
    private static function columns(): array
    {
        return [
            TextColumn::make('title')
                ->label('Kegiatan')
                ->searchable()
                ->sortable()
                ->wrap(),
            ActivityTableControls::kindColumn(),
            TextColumn::make('site.name')
                ->label('Lokasi')
                ->searchable()
                ->sortable(),
            ActivityTableControls::scheduleColumn(),
            TextColumn::make('quota_info')
                ->label('Kuota Peserta')
                ->state(fn (Activity $record): string => $record->quota === null
                    ? 'Tanpa batas kuota'
                    : "{$record->occupiedSeatsCount()} / {$record->quota} Peserta")
                ->badge()
                ->color(fn (Activity $record): string => match (true) {
                    $record->quota === null => 'gray',
                    $record->occupiedSeatsCount() >= $record->quota => 'danger',
                    default => 'success',
                }),
        ];
    }

    private static function registerAction(): Action
    {
        return Action::make('register')
            ->label(fn (Activity $record): string => match (self::currentRegistration($record)?->status) {
                'attended' => 'Sudah Hadir',
                'registered' => 'Sudah Terdaftar',
                default => 'Daftar Kegiatan',
            })
            ->icon('heroicon-o-user-plus')
            ->color(fn (Activity $record): string => self::isRegistered($record) ? 'gray' : 'success')
            ->disabled(fn (Activity $record): bool => self::cannotRegister($record))
            ->requiresConfirmation()
            ->modalHeading('Konfirmasi Pendaftaran Kegiatan')
            ->modalDescription(fn (Activity $record): string => "Apakah Anda yakin ingin mendaftar pada kegiatan \"{$record->title}\"?")
            ->modalSubmitActionLabel('Ya, Daftarkan Saya')
            ->action(function (Activity $record): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app(RegisterForActivity::class)->handle($actor, $record);

                Notification::make()
                    ->title('Pendaftaran berhasil!')
                    ->body("Anda telah resmi terdaftar pada kegiatan {$record->title}.")
                    ->success()
                    ->send();
            });
    }

    private static function currentRegistration(Activity $record): ?ActivityRegistration
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        return $record->registrations()->where('user_id', $user->getKey())->first();
    }

    private static function isRegistered(Activity $record): bool
    {
        $registration = self::currentRegistration($record);

        return $registration !== null
            && in_array($registration->status, ActivityRegistration::OCCUPIED_STATUSES, true);
    }

    private static function cannotRegister(Activity $record): bool
    {
        if (! auth()->user() || self::isRegistered($record)) {
            return true;
        }

        return $record->quota !== null && $record->occupiedSeatsCount() >= $record->quota;
    }
}
