<?php

namespace App\Filament\Manager\Resources\Programs\Tables;

use App\Actions\Programs\ActivateProgram;
use App\Actions\Programs\ArchiveProgram;
use App\Actions\Programs\CompleteProgram;
use App\Actions\Programs\ProgramTransition;
use App\Actions\Programs\UpdateProgram;
use App\Filament\Manager\Resources\Programs\Schemas\ProgramForm;
use App\Filament\Shared\Actions\RecordActions;
use App\Filament\Shared\Tables\ListControls;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProgramsTable
{
    private const STATUS_LABELS = [
        'draft' => 'Draf',
        'active' => 'Aktif',
        'completed' => 'Selesai',
        'archived' => 'Diarsipkan',
    ];

    public static function configure(Table $table): Table
    {
        return ListControls::apply($table, 'Cari nama program...')
            ->columns(self::tableColumns())
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->placeholder('Semua Status')
                    ->options(self::STATUS_LABELS)
                    ->native(false),
            ])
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
                ->state(self::period(...)),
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
        return self::STATUS_LABELS[$state] ?? ucfirst(str_replace('_', ' ', $state));
    }

    private static function period(Program $record): string
    {
        $start = $record->starts_on?->format('d/m/Y') ?? 'Belum ditentukan';
        $end = $record->ends_on?->format('d/m/Y') ?? 'Tanpa batas';

        return $start.' - '.$end;
    }

    private static function tableRecordActions(): array
    {
        return [
            ViewAction::make()->label('Lihat')->authorize('view')
                ->modalHeading('Detail program penghijauan')
                ->schema([Grid::make(2)->schema([
                    TextEntry::make('name')->label('Nama program'),
                    TextEntry::make('objective')->label('Tujuan program'),
                    TextEntry::make('periode')->label('Periode')->state(self::period(...)),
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
            self::transition(ActivateProgram::class, 'Aktifkan', 'Program berhasil diaktifkan.')
                ->modalDescription('Pastikan nama, tujuan, dan periode program sudah benar. Program aktif dapat digunakan sebagai induk lokasi.')
                ->color('success'),
            self::transition(CompleteProgram::class, 'Selesaikan', 'Program berhasil diselesaikan.')
                ->modalDescription('Program dapat diarsipkan setelah penyelesaian dicatat.')
                ->color('info')
                ->visible(fn (Program $record): bool => $record->canBeCompleted()),
            self::transition(ArchiveProgram::class, 'Arsipkan', 'Program berhasil diarsipkan.')
                ->modalDescription('Program hanya diarsipkan. Data lokasi dan pohon yang sudah tercatat tetap disimpan.')
                ->icon(Heroicon::OutlinedArchiveBox)
                ->outlined()
                ->color('gray'),
        ];
    }

    /** @param class-string<ProgramTransition> $handler */
    private static function transition(string $handler, string $label, string $success): Action
    {
        return Action::make($handler::ABILITY)
            ->authorize($handler::ABILITY)
            ->visible(fn (Program $record): bool => $record->status === $handler::FROM)
            ->label($label)
            ->icon(Heroicon::OutlinedCheckCircle)
            ->button()
            ->requiresConfirmation()
            ->modalHeading($label.' Program')
            ->modalSubmitActionLabel('Ya, '.$label)
            ->successNotificationTitle($success)
            ->schema([
                Textarea::make('reason')
                    ->label('Alasan '.$handler::REASON_LABEL)
                    ->helperText('Catatan ini disimpan di riwayat perubahan program.')
                    ->required()
                    ->maxLength(1000),
            ])
            ->action(function (Action $action, Program $record, array $data) use ($handler): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);
                app($handler)->handle($actor, $record, $data['reason']);
                $action->success();
            });
    }
}
