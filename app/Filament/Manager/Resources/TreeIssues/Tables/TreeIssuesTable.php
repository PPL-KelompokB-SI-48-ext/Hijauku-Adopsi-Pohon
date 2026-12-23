<?php

namespace App\Filament\Manager\Resources\TreeIssues\Tables;

use App\Actions\TreeIssues\HandleTreeIssue;
use App\Actions\TreeIssues\RejectTreeIssue;
use App\Enums\UserRole;
use App\Filament\Shared\Actions\ResetTableControls;
use App\Filament\Shared\Tables\TreeIssueTable;
use App\Models\TreeIssue;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TreeIssuesTable
{
    public static function configure(Table $table): Table
    {
        return TreeIssueTable::applyDefaults($table
            ->columns([
                TextColumn::make('tree.code')
                    ->label('Pohon')
                    ->description(fn (TreeIssue $record): string => ($record->tree?->species?->name ?? '-')
                        .' - Petak '.($record->tree?->plot?->code ?? '-'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('reporter.name')
                    ->label('Pelapor')
                    ->searchable()
                    ->sortable(),

                TreeIssueTable::descriptionColumn('Masalah (Ringkas)'),

                TreeIssueTable::severityColumn('Tingkat Penanganan'),

                TreeIssueTable::statusColumn(showAssignee: true),
            ])
            ->filters([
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
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->filtersFormWidth('2xl')
            ->deferFilters(false)
            ->searchPlaceholder('Cari pohon/pelapor...')
            ->headerActions([ResetTableControls::make()->label('Reset')])
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([
                TreeIssueTable::viewAction(),

                Action::make('handle')
                    ->label('Tugaskan dan Tangani')
                    ->button()
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Tugaskan Tindak Lanjut')
                    ->modalDescription('Pilih petugas lapangan untuk menangani laporan ini.')
                    ->modalSubmitActionLabel('Tugaskan dan Tandai Ditangani')
                    ->successNotificationTitle('Laporan ditugaskan dan ditandai ditangani.')
                    ->schema([
                        Select::make('assignee_id')
                            ->label('Petugas Tindak Lanjut')
                            ->options(fn (): array => User::query()
                                ->where('role', UserRole::FieldStaff->value)
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->required()
                            ->native(),
                    ])
                    ->visible(fn (TreeIssue $record): bool => $record->status === 'submitted'
                        && (bool) (auth()->user()?->can('handle', $record) ?? false))
                    ->action(function (TreeIssue $record, array $data): void {
                        $actor = auth()->user();

                        abort_unless($actor instanceof User, 403);

                        app(HandleTreeIssue::class)->handle($actor, $record, $data);
                    }),

                Action::make('reject')
                    ->label('Tolak')
                    ->button()
                    ->color('danger')
                    ->modalHeading('Tolak Laporan Masalah')
                    ->modalDescription('Masukkan alasan penolakan laporan.')
                    ->modalSubmitActionLabel('Tolak Laporan')
                    ->successNotificationTitle('Laporan ditolak.')
                    ->schema([
                        Textarea::make('reason')
                            ->label('Alasan Penolakan')
                            ->helperText('Alasan ini disimpan dalam riwayat laporan.')
                            ->required()
                            ->maxLength(1000)
                            ->rows(4),
                    ])
                    ->visible(fn (TreeIssue $record): bool => $record->status === 'submitted'
                        && (bool) (auth()->user()?->can('reject', $record) ?? false))
                    ->action(function (TreeIssue $record, array $data): void {
                        $actor = auth()->user();

                        abort_unless($actor instanceof User, 403);

                        app(RejectTreeIssue::class)->handle($actor, $record, $data['reason']);
                    }),

                TreeIssueTable::downloadEvidenceAction(requireEvidence: true),
            ]), 'Laporan warga dan petugas akan muncul di halaman ini.');
    }
}
