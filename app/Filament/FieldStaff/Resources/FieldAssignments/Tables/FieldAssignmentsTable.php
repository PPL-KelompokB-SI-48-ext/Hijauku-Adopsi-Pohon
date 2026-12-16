<?php

namespace App\Filament\FieldStaff\Resources\FieldAssignments\Tables;

use App\Actions\FieldAssignments\ConfirmFieldAssignment;
use App\Actions\FieldAssignments\RejectFieldAssignment;
use App\Filament\Shared\Actions\ResetTableControls;
use App\Models\ActivityLog;
use App\Models\FieldAssignment;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class FieldAssignmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->filters(self::filters(), layout: FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->searchPlaceholder('Cari kode pohon/kegiatan...')
            ->headerActions([ResetTableControls::make()])
            ->recordActionsColumnLabel('Aksi')
            ->recordActions(self::assignmentActions())
            ->defaultPaginationPageOption(20)
            ->paginationPageOptions([20, 50])
            ->emptyStateHeading('Belum ada tugas lapangan')
            ->emptyStateDescription('Penugasan yang dialokasikan kepada Anda akan muncul di sini.')
            ->emptyStateIcon('heroicon-o-clipboard-document-check')
            ->defaultSort('due_at', 'asc');
    }

    /**
     * @return array<TextColumn>
     */
    private static function columns(): array
    {
        return [
            TextColumn::make('tree.code')
                ->label('Pohon Terkait')
                ->icon(Heroicon::OutlinedSparkles)
                ->iconColor('success')
                ->description(function (FieldAssignment $record): ?string {
                    if (! $record->tree) {
                        return null;
                    }

                    $parts = array_filter([
                        $record->tree->species?->name,
                        $record->tree->plot?->code ? 'Petak '.$record->tree->plot->code : null,
                    ]);

                    return $parts !== [] ? implode(' - ', $parts) : null;
                })
                ->searchable()
                ->sortable(),

            TextColumn::make('activity.title')
                ->label('Kegiatan Lapangan')
                ->searchable()
                ->sortable()
                ->wrap(),

            TextColumn::make('activity.site.name')
                ->label('Lokasi Tanam')
                ->icon(Heroicon::OutlinedMapPin)
                ->iconColor('gray')
                ->searchable()
                ->sortable(),

            self::dueDateColumn(),
            self::statusColumn(),
        ];
    }

    private static function dueDateColumn(): TextColumn
    {
        return TextColumn::make('due_at')
            ->label('Tenggat Waktu')
            ->formatStateUsing(fn (FieldAssignment $record): string => $record->due_at
                ? $record->due_at->format('d M Y, H:i').' WIB'
                : '-')
            ->description(function (FieldAssignment $record): ?string {
                if ($record->status !== FieldAssignment::STATUS_ASSIGNED || ! $record->due_at) {
                    return null;
                }

                if ($record->due_at->isPast()) {
                    return 'Melewati tenggat';
                }

                if ($record->due_at->lte(now()->addDay())) {
                    return 'Mendekati batas';
                }

                return null;
            })
            ->sortable();
    }

    private static function statusColumn(): TextColumn
    {
        return TextColumn::make('status')
            ->label('Status Tugas')
            ->badge()
            ->formatStateUsing(fn (string $state): string => match ($state) {
                FieldAssignment::STATUS_ASSIGNED => 'Ditugaskan',
                FieldAssignment::STATUS_CONFIRMED => 'Dikonfirmasi',
                FieldAssignment::STATUS_REJECTED => 'Ditolak',
                FieldAssignment::STATUS_COMPLETED => 'Selesai',
                FieldAssignment::STATUS_CANCELLED => 'Dibatalkan',
                default => ucfirst(str_replace('_', ' ', $state)),
            })
            ->color(fn (string $state): string => match ($state) {
                FieldAssignment::STATUS_ASSIGNED => 'info',
                FieldAssignment::STATUS_CONFIRMED => 'success',
                FieldAssignment::STATUS_REJECTED => 'danger',
                FieldAssignment::STATUS_COMPLETED => 'success',
                default => 'gray',
            })
            ->description(function (FieldAssignment $record): ?string {
                $log = self::latestStatusLog($record);
                if (! $log) {
                    return null;
                }

                $timestamp = $log->created_at?->format('d M Y, H:i').' WIB';

                return match ($record->status) {
                    FieldAssignment::STATUS_CONFIRMED => 'Dikonfirmasi '.$timestamp,
                    FieldAssignment::STATUS_CANCELLED => 'Dibatalkan '.$timestamp,
                    FieldAssignment::STATUS_REJECTED => 'Ditolak '.$timestamp
                        .(isset($log->metadata['reason']) ? ' - '.Str::limit((string) $log->metadata['reason'], 40) : ''),
                    default => null,
                };
            });
    }

    /**
     * @return array<SelectFilter>
     */
    private static function filters(): array
    {
        return [
            SelectFilter::make('status')
                ->label('Status')
                ->placeholder('Semua Status')
                ->options([
                    FieldAssignment::STATUS_ASSIGNED => 'Ditugaskan',
                    FieldAssignment::STATUS_CONFIRMED => 'Dikonfirmasi',
                    FieldAssignment::STATUS_REJECTED => 'Ditolak',
                    FieldAssignment::STATUS_COMPLETED => 'Selesai',
                    FieldAssignment::STATUS_CANCELLED => 'Dibatalkan',
                ])
                ->native(false),
        ];
    }

    /**
     * @return array<Action>
     */
    private static function assignmentActions(): array
    {
        return [
            self::viewAssignmentAction(),
            self::confirmAssignmentAction(),
            self::rejectAssignmentAction(),
        ];
    }

    private static function viewAssignmentAction(): Action
    {
        return ViewAction::make()
            ->label('Lihat')
            ->authorize('view')
            ->modalHeading('Detail Penugasan Lapangan')
            ->schema([
                Placeholder::make('tree_info')
                    ->label('Pohon Terkait')
                    ->content(fn (FieldAssignment $record): string => $record->tree
                        ? $record->tree->code.' ('.($record->tree->species?->name ?? 'Jenis tidak diketahui').')'
                        : '-'),
                Placeholder::make('activity_info')
                    ->label('Kegiatan Lapangan')
                    ->content(fn (FieldAssignment $record): string => $record->activity?->title ?? '-'),
                Placeholder::make('site_info')
                    ->label('Lokasi Tanam')
                    ->content(fn (FieldAssignment $record): string => $record->activity?->site?->name ?? '-'),
                Placeholder::make('due_at_info')
                    ->label('Tenggat Waktu')
                    ->content(fn (FieldAssignment $record): string => $record->due_at
                        ? $record->due_at->format('d M Y, H:i').' WIB'
                        : '-'),
                Placeholder::make('status_info')
                    ->label('Status & Waktu Respon')
                    ->content(function (FieldAssignment $record): string {
                        $label = match ($record->status) {
                            FieldAssignment::STATUS_ASSIGNED => 'Ditugaskan',
                            FieldAssignment::STATUS_CONFIRMED => 'Dikonfirmasi',
                            FieldAssignment::STATUS_REJECTED => 'Ditolak (dikembalikan ke pengelola)',
                            FieldAssignment::STATUS_COMPLETED => 'Selesai',
                            FieldAssignment::STATUS_CANCELLED => 'Dibatalkan',
                            default => $record->status,
                        };

                        $log = self::latestStatusLog($record);
                        if ($log && $log->created_at) {
                            $label .= ' pada '.$log->created_at->format('d M Y, H:i').' WIB';
                        }

                        return $label;
                    }),
                Placeholder::make('response_reason')
                    ->label('Catatan / Alasan')
                    ->content(function (FieldAssignment $record): string {
                        $log = self::latestStatusLog($record);

                        return (string) ($log?->metadata['reason']
                            ?? $log?->metadata['note']
                            ?? '-');
                    }),
            ]);
    }

    private static function confirmAssignmentAction(): Action
    {
        return Action::make('confirm')
            ->label('Konfirmasi Tugas')
            ->button()
            ->color('success')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->authorize('confirm')
            ->visible(fn (FieldAssignment $record): bool => $record->status === FieldAssignment::STATUS_ASSIGNED
                && $record->activity?->status !== 'cancelled')
            ->requiresConfirmation()
            ->modalHeading('Konfirmasi Penerimaan Tugas')
            ->modalDescription('Dengan mengonfirmasi, Anda menyatakan siap melaksanakan penugasan ini sebelum tenggat waktu.')
            ->modalSubmitActionLabel('Ya, Konfirmasi')
            ->schema([
                Textarea::make('note')
                    ->label('Catatan petugas (opsional)')
                    ->maxLength(500),
            ])
            ->action(function (FieldAssignment $record, array $data): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app(ConfirmFieldAssignment::class)->handle(
                    $actor,
                    $record,
                    $data['note'] ?? null,
                );
            })
            ->successNotificationTitle('Penugasan berhasil dikonfirmasi.');
    }

    private static function rejectAssignmentAction(): Action
    {
        return Action::make('reject')
            ->label('Tolak Tugas')
            ->button()
            ->outlined()
            ->color('danger')
            ->icon(Heroicon::OutlinedXCircle)
            ->authorize('reject')
            ->visible(fn (FieldAssignment $record): bool => $record->status === FieldAssignment::STATUS_ASSIGNED
                && $record->activity?->status !== 'cancelled')
            ->requiresConfirmation()
            ->modalHeading('Tolak Penugasan')
            ->modalDescription('Penugasan yang ditolak akan dikembalikan ke pengelola beserta alasan penolakan Anda.')
            ->modalSubmitActionLabel('Ya, Tolak Penugasan')
            ->schema([
                Textarea::make('reason')
                    ->label('Alasan penolakan')
                    ->helperText('Alasan ini akan dicatat dan diteruskan ke pengelola.')
                    ->required()
                    ->maxLength(1000),
            ])
            ->action(function (FieldAssignment $record, array $data): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app(RejectFieldAssignment::class)->handle(
                    $actor,
                    $record,
                    $data['reason'],
                );
            })
            ->successNotificationTitle('Penugasan ditolak dan dikembalikan ke pengelola.');
    }

    private static function latestStatusLog(FieldAssignment $record): ?ActivityLog
    {
        return $record->activityLogs
            ->first(fn (ActivityLog $log): bool => in_array($log->action, [
                'field_assignment.confirmed',
                'field_assignment.rejected',
                'field_assignment.cancelled',
            ], true));
    }
}
