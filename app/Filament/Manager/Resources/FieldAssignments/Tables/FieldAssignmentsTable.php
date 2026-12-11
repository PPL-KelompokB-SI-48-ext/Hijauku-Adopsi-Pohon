<?php

namespace App\Filament\Manager\Resources\FieldAssignments\Tables;

use App\Actions\FieldAssignments\UpdateFieldAssignment;
use App\Filament\Manager\Resources\FieldAssignments\Schemas\FieldAssignmentForm;
use App\Filament\Shared\Actions\ResetTableControls;
use App\Models\ActivityLog;
use App\Models\FieldAssignment;
use App\Models\User;
use Filament\Actions\Action;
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
            ->columns([
                TextColumn::make('activity.title')
                    ->label('Kegiatan')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('tree.code')
                    ->label('Kode Pohon')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tree.species.name')
                    ->label('Spesies Pohon')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('activity.site.name')
                    ->label('Lokasi')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('assignee.name')
                    ->label('Petugas Lapangan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('due_at')
                    ->label('Tenggat')
                    ->dateTime('d M Y, H:i')
                    ->formatStateUsing(fn (FieldAssignment $record): string => $record->due_at
                        ? $record->due_at->format('d M Y, H:i').' WIB'
                        : '-')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'assigned' => 'Ditugaskan',
                        'confirmed' => 'Dikonfirmasi',
                        'rejected' => 'Ditolak',
                        'completed' => 'Selesai',
                        default => ucfirst(str_replace('_', ' ', $state)),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'assigned' => 'warning',
                        'confirmed' => 'info',
                        'rejected' => 'danger',
                        'completed' => 'success',
                        default => 'gray',
                    })
                    ->description(function (FieldAssignment $record): ?string {
                        $log = $record->activityLogs
                            ->first(fn (ActivityLog $entry): bool => in_array($entry->action, [
                                'field_assignment.confirmed',
                                'field_assignment.rejected',
                            ], true));

                        if (! $log) {
                            return null;
                        }

                        $timestamp = $log->created_at?->format('d M Y, H:i').' WIB';

                        return match ($record->status) {
                            'confirmed' => 'Dikonfirmasi '.$timestamp,
                            'rejected' => 'Ditolak '.$timestamp
                                .(isset($log->metadata['reason']) ? ': '.Str::limit((string) $log->metadata['reason'], 45) : ''),
                            default => null,
                        };
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Penugasan')
                    ->placeholder('Semua Status')
                    ->options([
                        'assigned' => 'Ditugaskan',
                        'confirmed' => 'Dikonfirmasi',
                        'rejected' => 'Ditolak',
                        'completed' => 'Selesai',
                    ])
                    ->native(false),

                SelectFilter::make('activity_id')
                    ->label('Kegiatan')
                    ->placeholder('Semua Kegiatan')
                    ->relationship('activity', 'title')
                    ->searchable()
                    ->native(false),

                SelectFilter::make('assignee_id')
                    ->label('Petugas')
                    ->placeholder('Semua Petugas')
                    ->relationship('assignee', 'name')
                    ->searchable()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->searchPlaceholder('Cari penugasan...')
            ->headerActions([ResetTableControls::make()])
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([
                Action::make('edit')
                    ->label('Ubah')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('gray')
                    ->authorize('update')
                    ->visible(fn (FieldAssignment $record): bool => $record->status !== FieldAssignment::STATUS_COMPLETED)
                    ->modalHeading('Ubah penugasan lapangan')
                    ->modalDescription('Perubahan penugasan mencatat alasan serta pelaksana dan mengirim notifikasi ke petugas sebelumnya.')
                    ->modalSubmitActionLabel('Simpan perubahan')
                    ->schema(FieldAssignmentForm::components(includeReason: true))
                    ->fillForm(fn (FieldAssignment $record): array => [
                        'activity_id' => $record->activity_id,
                        'tree_id' => $record->tree_id,
                        'assignee_id' => $record->assignee_id,
                        'due_at' => $record->due_at?->format('Y-m-d H:i:s'),
                    ])
                    ->action(function (FieldAssignment $record, array $data): void {
                        $actor = auth()->user();
                        abort_unless($actor instanceof User, 403);

                        app(UpdateFieldAssignment::class)->handle($actor, $record, $data);
                    })
                    ->successNotificationTitle('Penugasan lapangan berhasil diperbarui.'),
                Action::make('history')
                    ->label('Riwayat')
                    ->icon(Heroicon::OutlinedClock)
                    ->color('info')
                    ->authorize('view')
                    ->modalHeading('Riwayat Audit Penugasan')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (FieldAssignment $record) => view(
                        'filament.manager.resources.field-assignments.history',
                        [
                            'record' => $record->loadMissing([
                                'activityLogs' => fn ($logs) => $logs->with('actor')->latest('id'),
                            ]),
                        ],
                    )),
            ])
            ->defaultPaginationPageOption(20)
            ->paginationPageOptions([20, 50])
            ->emptyStateHeading('Belum ada penugasan lapangan')
            ->emptyStateDescription('Tetapkan petugas lapangan pada pohon dan kegiatan yang sesuai lokasi.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->defaultSort('created_at', 'desc');
    }
}
