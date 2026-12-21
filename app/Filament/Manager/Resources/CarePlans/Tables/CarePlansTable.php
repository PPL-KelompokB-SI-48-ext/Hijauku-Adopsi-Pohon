<?php

namespace App\Filament\Manager\Resources\CarePlans\Tables;

use App\Actions\CarePlans\CancelCarePlan;
use App\Actions\CarePlans\CorrectCarePlan;
use App\Actions\CarePlans\UpdateCarePlanPriority;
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

class CarePlansTable
{
    public static function configure(Table $table): Table
    {
        return WorkflowTableComponents::configureStandardTable($table, [
            'columns' => self::columns(),
            'filters' => self::filters(),
            'actions' => self::actions(),
            'searchPlaceholder' => 'Cari pohon atau tindakan...',
            'emptyHeading' => 'Belum ada rencana perawatan',
            'emptyDescription' => 'Susun rencana perawatan pohon berkala sebelum dieksekusi di lapangan.',
            'emptyIcon' => 'heroicon-o-calendar-days',
            'defaultSortColumn' => 'planned_on',
        ]);
    }

    /**
     * @return array<int, TextColumn>
     */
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
                    'draft', 'draf' => 'Draf',
                    'published', 'terbit' => 'Terbit',
                    'completed', 'selesai' => 'Selesai',
                    'cancelled', 'dibatalkan' => 'Dibatalkan',
                    default => ucfirst($state),
                })
                ->color(fn (string $state): string => match ($state) {
                    'draft', 'draf' => 'gray',
                    'published', 'terbit' => 'info',
                    'completed', 'selesai' => 'success',
                    'cancelled', 'dibatalkan' => 'danger',
                    default => 'warning',
                }),
        ];
    }

    /**
     * @return array<int, SelectFilter>
     */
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

    /**
     * @return array<int, Action|ActionGroup>
     */
    private static function actions(): array
    {
        return [
            ViewAction::make('view')
                ->label('Lihat')
                ->icon(Heroicon::OutlinedEye)
                ->button()
                ->outlined()
                ->color('gray')
                ->size('xs'),
            self::publishAction(),
            self::editAction('edit', 'Edit', 'published'),
            self::editAction('edit_draft', 'Edit Draf', 'draft'),
            self::moreActionsGroup(),
        ];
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

    private static function moreActionsGroup(): ActionGroup
    {
        return ActionGroup::make([
            self::changePriorityAction(),
            self::cancelAction(),
            DeleteAction::make('delete_draft')
                ->label('Hapus Draf')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->modalHeading('Hapus Draf Rencana Perawatan')
                ->modalDescription('Apakah Anda yakin ingin menghapus draf ini secara permanen?')
                ->modalSubmitActionLabel('Ya, Hapus Draf')
                ->visible(fn (CarePlan $record): bool => $record->status === 'draft'),
            DeleteAction::make('delete_more')->hidden(),
        ])
            ->icon(Heroicon::EllipsisHorizontal)
            ->color('gray')
            ->size('xs')
            ->iconButton()
            ->tooltip('Aksi lainnya');
    }

    private static function changePriorityAction(): Action
    {
        return Action::make('change_priority')
            ->label('Ubah Prioritas')
            ->icon(Heroicon::OutlinedFlag)
            ->color('warning')
            ->modalHeading('Ubah Prioritas Rencana Perawatan')
            ->modalDescription('Tentukan prioritas baru dan sertakan alasan perubahan.')
            ->modalSubmitActionLabel('Simpan Prioritas')
            ->form([
                Select::make('priority')
                    ->label('Tingkat Prioritas')
                    ->options(WorkflowTableComponents::priorityOptions())
                    ->default(fn (CarePlan $record): string => $record->priority ?? 'normal')
                    ->required(),
                Textarea::make('reason')
                    ->label('Alasan Perubahan')
                    ->placeholder('Contoh: Evaluasi lapangan memerlukan percepatan...')
                    ->required()
                    ->minLength(3)
                    ->maxLength(500)
                    ->rows(3)
                    ->helperText('Alasan perubahan akan tercatat dalam audit log sistem.'),
            ])
            ->action(function (CarePlan $record, array $data): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app(UpdateCarePlanPriority::class)->handle($actor, $record, $data);

                Notification::make()
                    ->title('Prioritas rencana perawatan berhasil diperbarui.')
                    ->success()
                    ->send();
            })
            ->visible(fn (CarePlan $record): bool => auth()->user()?->can('update', $record) && in_array($record->status, ['draft', 'published'], true));
    }

    private static function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label('Batalkan')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalHeading('Batalkan Rencana Perawatan')
            ->modalDescription('Rencana tidak akan dihapus. Status akan diubah menjadi Dibatalkan dan riwayat tetap tersimpan.')
            ->modalSubmitActionLabel('Ya, Batalkan')
            ->form([
                Textarea::make('reason')
                    ->label('Alasan Pembatalan')
                    ->placeholder('Contoh: Kondisi pohon sudah ditangani di luar jadwal...')
                    ->required()
                    ->minLength(3)
                    ->maxLength(500)
                    ->rows(3)
                    ->helperText('Alasan wajib diisi dan akan tercatat dalam audit log sistem.'),
            ])
            ->action(function (CarePlan $record, array $data): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app(CancelCarePlan::class)->handle($actor, $record, $data);

                Notification::make()
                    ->title('Rencana perawatan berhasil dibatalkan.')
                    ->body('Status diubah menjadi Dibatalkan. Riwayat tetap tersimpan.')
                    ->warning()
                    ->send();
            })
            ->visible(fn (CarePlan $record): bool => in_array($record->status, ['draft', 'published'], true));
    }
}
