<?php

namespace App\Filament\Manager\Resources\Programs\Tables;

use App\Actions\Programs\ActivateProgram;
use App\Actions\Programs\ArchiveProgram;
use App\Actions\Programs\CompleteProgram;
use App\Actions\Programs\UpdateProgram;
use App\Filament\Manager\Resources\Programs\Schemas\ProgramForm;
use App\Filament\Shared\Actions\RecordActions;
use App\Filament\Shared\Actions\ResetTableControls;
use App\Models\Program;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProgramsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::tableColumns())
            ->filters(self::tableFilters(), layout: FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->searchPlaceholder('Cari nama program...')
            ->headerActions([ResetTableControls::make()])
            ->recordActionsColumnLabel('Aksi')
            ->recordActions(self::tableRecordActions())
            ->defaultPaginationPageOption(20)
            ->paginationPageOptions([20, 50])
            ->emptyStateHeading('Belum ada program')
            ->emptyStateDescription('Tambahkan program penghijauan untuk mulai mencatat tujuan dan periodenya.')
            ->emptyStateIcon('heroicon-o-rectangle-stack')
            ->defaultSort('starts_on');
    }

    private static function tableColumns(): array
    {
        return [
            TextColumn::make('name')
                ->label('Nama Program')
                ->description(fn (Program $record): string => 'ID: #'.$record->getKey())
                ->icon(Heroicon::OutlinedRectangleStack)
                ->iconColor('success')
                ->searchable()
                ->sortable(),
            TextColumn::make('objective')
                ->label('Tujuan (Ringkas)')
                ->limit(80)
                ->wrap(),
            TextColumn::make('period')
                ->label('Periode')
                ->state(fn (Program $record): string => $record->starts_on->format('d/m/Y')
                    .' - '.($record->ends_on?->format('d/m/Y') ?? 'Tanpa batas')),
            TextColumn::make('status')
                ->label('Status')
                ->badge()
                ->formatStateUsing(fn (string $state): string => self::statusLabel($state))
                ->color(fn (string $state): string => match ($state) {
                    'draft' => 'warning',
                    'active' => 'success',
                    'completed' => 'info',
                    'archived' => 'gray',
                    default => 'warning',
                }),
        ];
    }

    private static function statusLabel(string $state): string
    {
        return match ($state) {
            'draft' => 'Draf',
            'active' => 'Aktif',
            'completed' => 'Selesai',
            'archived' => 'Diarsipkan',
            default => ucfirst(str_replace('_', ' ', $state)),
        };
    }

    private static function tableFilters(): array
    {
        return [
            SelectFilter::make('status')
                ->label('Status')
                ->placeholder('Semua Status')
                ->options([
                    'draft' => 'Draf',
                    'active' => 'Aktif',
                    'completed' => 'Selesai',
                    'archived' => 'Diarsipkan',
                ])
                ->native(false),
        ];
    }

    private static function tableRecordActions(): array
    {
        return [
            ViewAction::make()->label('Lihat')->authorize('view')
                ->modalHeading('Detail program penghijauan')
                ->schema([Grid::make(2)->schema([
                    TextEntry::make('name')->label('Nama program'),
                    TextEntry::make('objective')->label('Tujuan program'),
                    TextEntry::make('periode')->label('Periode')->state(fn (Program $record) => $record->starts_on?->format('d/m/Y').' - '.($record->ends_on?->format('d/m/Y') ?? 'Tanpa batas')),
                    TextEntry::make('status')->label('Status')->formatStateUsing(fn (string $state) => self::statusLabel($state)),
                    TextEntry::make('creator.name')->label('Dibuat oleh')->placeholder('Tidak tercatat'),
                    TextEntry::make('sites_count')->label('Jumlah lokasi')->state(fn (Program $record) => $record->sites()->count()),
                    RepeatableEntry::make('riwayat')->label('Riwayat program')
                        ->state(fn (Program $record) => $record->activityLogs()->with('actor')->latest('id')->get())
                        ->schema([
                            TextEntry::make('action')->label('Perubahan')->formatStateUsing(fn (string $state) => match ($state) {
                                'program.created' => 'Draf dibuat','program.updated' => 'Program diedit','program.activated' => 'Program diaktifkan','program.completed' => 'Program diselesaikan','program.archived' => 'Program diarsipkan',default => $state,
                            }),
                            TextEntry::make('actor.name')->label('Oleh')->placeholder('Tidak tercatat'),
                            TextEntry::make('created_at')->label('Waktu')->dateTime('d/m/Y H:i'),
                            TextEntry::make('metadata.reason')->label('Alasan')->placeholder('Tidak ada catatan'),
                        ])->columns(2)->columnSpanFull(),
                ])]),
            RecordActions::edit('Edit', 'Edit program penghijauan', UpdateProgram::class)
                ->modalDescription(fn (Program $record) => $record->status === 'active' ? 'Program sudah aktif. Hanya nama dan tujuan yang bisa diubah.' : null)
                ->mutateRecordDataUsing(fn (array $data, Program $record) => array_replace($data, ['starts_on' => $record->starts_on?->toDateString(), 'ends_on' => $record->ends_on?->toDateString()]))
                ->schema(fn (Program $record) => [Grid::make(2)->schema([...ProgramForm::fields($record->status === 'active'), RecordActions::reason()])]),
            RecordActions::delete('Hapus draf program', 'Hanya draf tanpa lokasi yang bisa dihapus. Tindakan ini tidak bisa dibatalkan.'),
            Action::make('activate')
                ->label('Aktifkan')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->button()
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Aktifkan Program')
                ->modalDescription('Pastikan nama, tujuan, dan periode program sudah benar. Program aktif dapat digunakan sebagai induk lokasi.')
                ->modalSubmitActionLabel('Ya, Aktifkan')
                ->successNotificationTitle('Program berhasil diaktifkan.')
                ->schema([
                    Textarea::make('reason')
                        ->label('Alasan aktivasi')
                        ->helperText('Catatan ini disimpan di riwayat perubahan program.')
                        ->required()
                        ->maxLength(1000),
                ])
                ->visible(fn (Program $record): bool => $record->status === 'draft')
                ->action(function (Program $record, array $data): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User, 403);

                    app(ActivateProgram::class)->handle(
                        $actor,
                        $record,
                        $data['reason'],
                    );
                }),
            Action::make('complete')
                ->label('Selesaikan')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->button()
                ->color('info')
                ->authorize('complete')
                ->requiresConfirmation()
                ->modalHeading('Selesaikan Program')
                ->modalDescription('Program dapat diarsipkan setelah penyelesaian dicatat.')
                ->modalSubmitActionLabel('Ya, Selesaikan')
                ->successNotificationTitle('Program berhasil diselesaikan.')
                ->schema([
                    Textarea::make('reason')
                        ->label('Alasan penyelesaian')
                        ->helperText('Alasan tersimpan di riwayat perubahan program.')
                        ->required()
                        ->maxLength(1000),
                ])
                ->visible(fn (Program $record): bool => $record->canBeCompleted())
                ->action(function (Action $action, Program $record, array $data): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User, 403);

                    app(CompleteProgram::class)->handle($actor, $record, $data['reason']);

                    $action->success();
                }),
            Action::make('archive')
                ->label('Arsipkan')
                ->icon(Heroicon::OutlinedArchiveBox)
                ->button()
                ->outlined()
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Arsipkan Program')
                ->modalDescription('Program hanya diarsipkan. Data lokasi dan pohon yang sudah tercatat tetap disimpan.')
                ->modalSubmitActionLabel('Ya, Arsipkan')
                ->successNotificationTitle('Program berhasil diarsipkan.')
                ->schema([
                    Textarea::make('reason')
                        ->label('Alasan pengarsipan')
                        ->helperText('Catatan ini disimpan di riwayat perubahan program.')
                        ->required()
                        ->maxLength(1000),
                ])
                ->visible(fn (Program $record): bool => $record->status === 'completed')
                ->action(function (Program $record, array $data): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User, 403);

                    app(ArchiveProgram::class)->handle(
                        $actor,
                        $record,
                        $data['reason'],
                    );
                }),
        ];
    }
}
