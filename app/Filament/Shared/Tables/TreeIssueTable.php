<?php

namespace App\Filament\Shared\Tables;

use App\Actions\TreeIssues\ResolveTreeIssue;
use App\Models\TreeIssue;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TreeIssueTable
{
    public static function tableFilters(): array
    {
        return [
            SelectFilter::make('status')
                ->label('Status')
                ->placeholder('Semua Status')
                ->options([
                    'submitted' => 'Dilaporkan',
                    'in_progress' => 'Ditangani',
                    'rejected' => 'Ditolak',
                    'resolved' => 'Selesai',
                ])
                ->native(false),
            SelectFilter::make('severity')
                ->label('Tingkat Penanganan')
                ->placeholder('Semua Tingkat')
                ->options(TreeIssue::SEVERITY_OPTIONS)
                ->native(false),
        ];
    }

    public static function viewAction(): ViewAction
    {
        return ViewAction::make('view')
            ->label('Lihat')
            ->icon(Heroicon::OutlinedEye)
            ->authorize('view')
            ->modalHeading('Detail Laporan Masalah Pohon')
            ->modalWidth('3xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->form([
                Textarea::make('description')
                    ->label('Uraian Masalah')
                    ->rows(6)
                    ->disabled()
                    ->columnSpanFull(),

                Textarea::make('resolution')
                    ->label('Catatan Tindak Lanjut / Alasan')
                    ->placeholder('Belum ada catatan tindak lanjut.')
                    ->rows(6)
                    ->disabled()
                    ->columnSpanFull(),
            ]);
    }

    public static function configure(Table $table): Table
    {
        return ListControls::apply($table, 'Cari kode pohon...')
            ->filters(self::tableFilters())
            ->recordActionsColumnLabel('Aksi')
            ->columns([
                TextColumn::make('tree.code')
                    ->label('Kode Pohon')
                    ->searchable(),

                TextColumn::make('description')
                    ->label('Masalah')
                    ->limit(70)
                    ->wrap(),

                TextColumn::make('severity')
                    ->label('Penanganan')
                    ->formatStateUsing(fn (string $state): string => TreeIssue::SEVERITY_OPTIONS[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'urgent' => 'danger',
                        'high' => 'warning',
                        'normal' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'submitted' => 'Dilaporkan',
                        'in_progress' => 'Ditangani',
                        'rejected' => 'Ditolak',
                        'resolved' => 'Selesai',
                        default => str($state)->headline()->toString(),
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'submitted' => 'warning',
                        'in_progress' => 'success',
                        'rejected' => 'danger',
                        'resolved' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('resolution')
                    ->label('Catatan tindak lanjut')
                    ->placeholder('-')
                    ->limit(70)
                    ->wrap(),

                TextColumn::make('created_at')
                    ->label('Dilaporkan')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                self::viewAction(),

                Action::make('resolve')
                    ->label('Catat Penyelesaian')
                    ->color('success')
                    ->modalHeading('Catat Penyelesaian Laporan')
                    ->modalDescription('Tuliskan tindakan yang sudah dilakukan pada pohon.')
                    ->modalSubmitActionLabel('Selesaikan Laporan')
                    ->successNotificationTitle('Penyelesaian laporan tersimpan.')
                    ->schema([
                        Textarea::make('resolution')
                            ->label('Catatan Penyelesaian')
                            ->helperText('Catatan ini akan terlihat oleh pelapor.')
                            ->required()
                            ->maxLength(1000)
                            ->rows(4),
                    ])
                    ->visible(fn (TreeIssue $record): bool => $record->status === 'in_progress'
                        && (bool) (auth()->user()?->can('resolve', $record) ?? false))
                    ->action(function (TreeIssue $record, array $data): void {
                        $actor = auth()->user();

                        abort_unless($actor instanceof User, 403);

                        app(ResolveTreeIssue::class)->handle($actor, $record, $data['resolution']);
                    }),

                Action::make('downloadEvidence')
                    ->label('Unduh Bukti')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (TreeIssue $record): string => route('tree-issues.evidence', $record))
                    ->visible(fn (TreeIssue $record): bool => auth()->user()?->can('downloadEvidence', $record) ?? false),
            ])
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(20)
            ->emptyStateHeading('Belum ada laporan masalah pohon')
            ->emptyStateDescription('Laporan yang Anda kirim akan tampil di sini.');
    }
}
