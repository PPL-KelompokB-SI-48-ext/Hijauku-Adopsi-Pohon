<?php

namespace App\Filament\Manager\Resources\CarePlans\Tables;

use App\Actions\CarePlans\CancelCarePlan;
use App\Actions\CarePlans\CorrectCarePlan;
use App\Actions\CarePlans\UpdateCarePlanPriority;
use App\Filament\Shared\Actions\RecordActions;
use App\Filament\Shared\Tables\WorkflowTableComponents;
use App\Models\CarePlan;
use App\Models\Site;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CarePlansTable
{
    public static function configure(Table $table): Table
    {
        return WorkflowTableComponents::configureStandardTable($table, [
            'columns' => self::columns(),
            'filters' => self::filters(),
            'actions' => self::recordActions(),
            'searchPlaceholder' => 'Cari pohon atau tindakan...',
            'emptyHeading' => 'Belum ada rencana perawatan',
            'emptyDescription' => 'Susun rencana perawatan pohon berkala sebelum dieksekusi di lapangan.',
            'emptyIcon' => 'heroicon-o-calendar-days',
            'defaultSortColumn' => 'planned_on',
        ]);
    }

    /** @return list<TextColumn> */
    private static function columns(): array
    {
        return [
            WorkflowTableComponents::treeColumn(),

            TextColumn::make('planned_on')
                ->label('Tanggal Rencana')
                ->date('d M Y')
                ->sortable(),

            TextColumn::make('priority')
                ->label('Prioritas')
                ->badge()
                ->formatStateUsing(fn (?string $state): string => match ($state) {
                    'low' => 'Rendah',
                    'normal', 'medium', null, '' => 'Normal',
                    'high' => 'Tinggi',
                    'urgent' => 'Mendesak',
                    default => ucfirst((string) $state),
                })
                ->color(fn (?string $state): string => match ($state) {
                    'low' => 'gray',
                    'normal', 'medium', null, '' => 'info',
                    'high' => 'warning',
                    'urgent' => 'danger',
                    default => 'gray',
                })
                ->sortable(),

            TextColumn::make('action')
                ->label('Tindakan (Ringkas)')
                ->limit(60)
                ->searchable()
                ->wrap(),

            TextColumn::make('assignment_info')
                ->label('Penugasan (Opsional)')
                ->state(function (CarePlan $record): string {
                    if (! $record->assignment) {
                        return '-(Belum ditugaskan)';
                    }
                    $code = 'TGS-'.str_pad((string) $record->assignment->id, 4, '0', STR_PAD_LEFT);
                    $assignee = $record->assignment->assignee?->name;

                    return $assignee ? "{$code} ({$assignee})" : $code;
                })
                ->badge()
                ->color(fn (CarePlan $record): string => $record->assignment ? 'info' : 'gray'),

            TextColumn::make('status')
                ->label('Status')
                ->badge()
                ->formatStateUsing(fn (string $state): string => match ($state) {
                    'draft' => 'Draf',
                    'published', 'terbit' => 'Terbit',
                    'completed', 'selesai' => 'Selesai',
                    'cancelled', 'dibatalkan' => 'Dibatalkan',
                    default => ucfirst(str_replace('_', ' ', $state)),
                })
                ->color(fn (string $state): string => match ($state) {
                    'draft' => 'gray',
                    'published', 'terbit' => 'info',
                    'completed', 'selesai' => 'success',
                    'cancelled', 'dibatalkan' => 'danger',
                    default => 'warning',
                }),
        ];
    }

    /** @return list<SelectFilter> */
    private static function filters(): array
    {
        return [
            WorkflowTableComponents::treeFilter(),

            SelectFilter::make('site_id')
                ->label('Lokasi')
                ->placeholder('Semua Lokasi')
                ->options(fn () => Site::query()->pluck('name', 'id'))
                ->query(function (Builder $query, array $data): Builder {
                    if (! empty($data['value'])) {
                        $query->whereHas('tree.plot', fn (Builder $q) => $q->where('site_id', $data['value']));
                    }

                    return $query;
                })
                ->searchable()
                ->preload(),

            SelectFilter::make('priority')
                ->label('Prioritas')
                ->placeholder('Semua Prioritas')
                ->options(WorkflowTableComponents::priorityOptions())
                ->native(false),

            SelectFilter::make('status')
                ->label('Status')
                ->placeholder('Semua Status')
                ->options([
                    'draft' => 'Draf',
                    'published' => 'Terbit',
                    'completed' => 'Selesai',
                    'cancelled' => 'Dibatalkan',
                ])
                ->native(false),
        ];
    }

    /** @return list<Action|ActionGroup> */
    private static function recordActions(): array
    {
        return [
            self::viewAction(),
            self::publishAction(),
            self::editAction('edit', 'Edit', 'published'),
            self::editAction('edit_draft', 'Edit Draf', 'draft'),
            self::moreActions(),
        ];
    }

    private static function viewAction(): ViewAction
    {
        return ViewAction::make('view')
            ->label('Lihat')
            ->icon(Heroicon::OutlinedEye)
            ->button()
            ->outlined()
            ->color('gray')
            ->size('xs');
    }

    private static function publishAction(): Action
    {
        return Action::make('publish')
            ->label('Terbitkan')
            ->button()
            ->color('success')
            ->size('xs')
            ->requiresConfirmation()
            ->modalHeading('Terbitkan Rencana Perawatan')
            ->modalDescription('Apakah Anda yakin ingin menerbitkan rencana perawatan ini agar siap dieksekusi?')
            ->modalSubmitActionLabel('Ya, Terbitkan')
            ->visible(fn (CarePlan $record): bool => $record->status === 'draft')
            ->action(function (CarePlan $record): void {
                $actor = auth()->user();

                DB::transaction(function () use ($record, $actor): void {
                    $record = CarePlan::query()->lockForUpdate()->findOrFail($record->getKey());
                    Gate::forUser($actor)->authorize('publish', $record);
                    $oldStatus = $record->status;
                    $record->status = 'published';
                    $record->save();

                    $record->activityLogs()->create([
                        'actor_id' => $actor?->getKey(),
                        'action' => 'care_plan.published',
                        'from_status' => $oldStatus,
                        'to_status' => 'published',
                    ]);
                });

                Notification::make()
                    ->title('Rencana perawatan berhasil diterbitkan.')
                    ->success()
                    ->send();
            });
    }

    private static function editAction(string $name, string $label, string $status): EditAction
    {
        return EditAction::make($name)
            ->label($label)
            ->button()
            ->outlined()
            ->color('gray')
            ->size('xs')
            ->using(function (CarePlan $record, array $data): CarePlan {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                return app(CorrectCarePlan::class)->handle($actor, $record, $data);
            })
            ->visible(fn (CarePlan $record): bool => $record->status === $status);
    }

    private static function moreActions(): ActionGroup
    {
        return ActionGroup::make([
            self::reasonAction([
                'name' => 'change_priority',
                'label' => 'Ubah Prioritas',
                'icon' => Heroicon::OutlinedFlag,
                'color' => 'warning',
                'modalHeading' => 'Ubah Prioritas Rencana Perawatan',
                'modalDescription' => 'Tentukan prioritas baru dan sertakan alasan perubahan.',
                'submitLabel' => 'Simpan Prioritas',
                'extraFields' => [
                    Select::make('priority')
                        ->label('Tingkat Prioritas')
                        ->options(WorkflowTableComponents::priorityOptions())
                        ->default(fn (CarePlan $record): string => $record->priority ?? 'normal')
                        ->required(),
                ],
                'reasonLabel' => 'Alasan Perubahan',
                'reasonPlaceholder' => 'Contoh: Evaluasi lapangan memerlukan percepatan...',
                'reasonHelper' => 'Alasan perubahan akan tercatat dalam audit log sistem.',
                'actionClass' => UpdateCarePlanPriority::class,
                'notificationTitle' => 'Prioritas rencana perawatan berhasil diperbarui.',
                'notificationType' => 'success',
                'checkUpdatePolicy' => true,
            ]),
            self::reasonAction([
                'name' => 'cancel',
                'label' => 'Batalkan',
                'icon' => Heroicon::OutlinedXCircle,
                'color' => 'danger',
                'modalHeading' => 'Batalkan Rencana Perawatan',
                'modalDescription' => 'Rencana tidak akan dihapus. Status akan diubah menjadi Dibatalkan dan riwayat tetap tersimpan.',
                'submitLabel' => 'Ya, Batalkan',
                'reasonLabel' => 'Alasan Pembatalan',
                'reasonPlaceholder' => 'Contoh: Kondisi pohon sudah ditangani di luar jadwal...',
                'reasonHelper' => 'Alasan wajib diisi dan akan tercatat dalam audit log sistem.',
                'actionClass' => CancelCarePlan::class,
                'notificationTitle' => 'Rencana perawatan berhasil dibatalkan.',
                'notificationBody' => 'Status diubah menjadi Dibatalkan. Riwayat tetap tersimpan.',
                'notificationType' => 'warning',
            ]),
            // Hapus Draf (HANYA untuk status draft, TIDAK untuk rencana yang sudah berjalan/dibatalkan - AC 1 HJK-039)
            RecordActions::delete('Hapus Draf Rencana Perawatan', 'Hanya draf tanpa laporan perawatan yang bisa dihapus.', 'delete_draft')->label('Hapus Draf'),
            DeleteAction::make('delete_more')->hidden(),
        ])
            ->icon(Heroicon::EllipsisHorizontal)
            ->color('gray')
            ->size('xs')
            ->iconButton()
            ->tooltip('Aksi lainnya');
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function reasonAction(array $config): Action
    {
        $actionClass = $config['actionClass'];
        $checkUpdatePolicy = $config['checkUpdatePolicy'] ?? false;

        return Action::make($config['name'])
            ->label($config['label'])
            ->icon($config['icon'])
            ->color($config['color'])
            ->modalHeading($config['modalHeading'])
            ->modalDescription($config['modalDescription'])
            ->modalSubmitActionLabel($config['submitLabel'])
            ->form([
                ...($config['extraFields'] ?? []),
                Textarea::make('reason')
                    ->label($config['reasonLabel'])
                    ->placeholder($config['reasonPlaceholder'])
                    ->required()
                    ->minLength(3)
                    ->maxLength(500)
                    ->rows(3)
                    ->helperText($config['reasonHelper']),
            ])
            ->action(function (CarePlan $record, array $data) use ($actionClass, $config): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app($actionClass)->handle($actor, $record, $data);

                $notification = Notification::make()->title($config['notificationTitle']);
                if (! empty($config['notificationBody'])) {
                    $notification->body($config['notificationBody']);
                }
                ($config['notificationType'] ?? 'success') === 'warning'
                    ? $notification->warning()->send()
                    : $notification->success()->send();
            })
            ->visible(fn (CarePlan $record): bool => (! $checkUpdatePolicy || auth()->user()?->can('update', $record))
                && in_array($record->status, ['draft', 'published'], true));
    }
}
