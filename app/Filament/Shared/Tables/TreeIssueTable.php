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
use Filament\Tables\Table;

class TreeIssueTable
{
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

    public static function descriptionColumn(string $label, bool $wrap = false): TextColumn
    {
        $column = TextColumn::make('description')
            ->label($label)
            ->limit(70);

        return $wrap ? $column->wrap() : $column;
    }

    public static function severityColumn(string $label, bool $withColor = false): TextColumn
    {
        $column = TextColumn::make('severity')
            ->label($label)
            ->formatStateUsing(fn (string $state): string => TreeIssue::SEVERITY_OPTIONS[$state] ?? $state)
            ->badge();

        return $withColor
            ? $column->color(fn (string $state): string => match ($state) {
                'urgent' => 'danger',
                'high' => 'warning',
                'normal' => 'info',
                default => 'gray',
            })
            : $column;
    }

    public static function statusColumn(bool $showAssignee = false): TextColumn
    {
        $column = TextColumn::make('status')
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
            });

        return $showAssignee
            ? $column->description(fn (TreeIssue $record): ?string => $record->assignee?->name)
            : $column;
    }

    public static function downloadEvidenceAction(
        bool $requireEvidence = false,
        ?string $icon = null,
    ): Action {
        $action = Action::make('downloadEvidence')
            ->label('Unduh Bukti')
            ->url(fn (TreeIssue $record): string => route('tree-issues.evidence', $record));

        if ($icon !== null) {
            $action->icon($icon);
        }

        return $action->visible(fn (TreeIssue $record): bool => (! $requireEvidence || $record->evidence_path !== null)
            && (bool) (auth()->user()?->can('downloadEvidence', $record) ?? false));
    }

    public static function applyDefaults(Table $table, string $emptyDescription): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 20, 50])
            ->defaultPaginationPageOption(20)
            ->emptyStateHeading('Belum ada laporan masalah pohon')
            ->emptyStateDescription($emptyDescription);
    }

    public static function configure(Table $table): Table
    {
        return self::applyDefaults($table
            ->columns([
                TextColumn::make('tree.code')
                    ->label('Kode Pohon')
                    ->searchable(),

                self::descriptionColumn('Masalah', wrap: true),

                self::severityColumn('Penanganan', withColor: true),

                self::statusColumn(),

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

                self::downloadEvidenceAction(icon: 'heroicon-o-arrow-down-tray'),
            ]), 'Laporan yang Anda kirim akan tampil di sini.');
    }
}
