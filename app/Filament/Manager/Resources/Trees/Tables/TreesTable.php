<?php

namespace App\Filament\Manager\Resources\Trees\Tables;

use App\Enums\TreeCondition;
use App\Models\Tree;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class TreesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Pohon')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('species.name')
                    ->label('Jenis Pohon')
                    ->searchable()
                    ->sortable()
                    ->default('-'),

                TextColumn::make('plot.code')
                    ->label('Petak')
                    ->searchable()
                    ->sortable()
                    ->default('-'),

                TextColumn::make('plantingBatch.code')
                    ->label('Kelompok')
                    ->searchable()
                    ->default('-')
                    ->toggleable(),

                TextColumn::make('initial_condition')
                    ->label('Kondisi Awal')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state
                        ? (TreeCondition::tryFrom($state)?->getLabel() ?? ucfirst(str_replace('_', ' ', $state)))
                        : '-')
                    ->color(fn (?string $state): string => match ($state) {
                        TreeCondition::SangatBaik->value, TreeCondition::Baik->value => 'success',
                        TreeCondition::Cukup->value => 'warning',
                        TreeCondition::KurangBaik->value => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('planted_on')
                    ->label('Tanggal Tanam')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([
                EditAction::make()
                    ->label('Koreksi')
                    ->button()
                    ->outlined()
                    ->color('gray')
                    ->size('xs'),

                Action::make('history')
                    ->label('Riwayat')
                    ->icon(Heroicon::OutlinedClock)
                    ->button()
                    ->outlined()
                    ->color('info')
                    ->size('xs')
                    ->modalHeading(fn (Tree $record): string => "Riwayat Perubahan: {$record->code}")
                    ->modalDescription('Jejak audit perubahan data inventaris pohon ini.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->form([
                        Placeholder::make('change_history')
                            ->label('Daftar Perubahan')
                            ->content(function (Tree $record): HtmlString {
                                $logs = $record->activityLogs()
                                    ->with('actor')
                                    ->latest('id')
                                    ->get();

                                if ($logs->isEmpty()) {
                                    return new HtmlString('<p class="text-sm text-gray-500 italic">Belum ada riwayat perubahan tercatat untuk pohon ini.</p>');
                                }

                                $fieldLabels = [
                                    'code' => 'Kode Pohon',
                                    'species_id' => 'ID Jenis Pohon',
                                    'plot_id' => 'ID Petak',
                                    'batch_id' => 'ID Kelompok',
                                    'planted_on' => 'Tanggal Tanam',
                                    'initial_condition' => 'Kondisi Awal',
                                ];

                                $html = '<div class="space-y-3">';
                                foreach ($logs as $log) {
                                    $actorName = e($log->actor?->name ?? 'Sistem');
                                    $time = e($log->created_at?->format('d/m/Y H:i') ?? '-');
                                    $reason = e((string) ($log->metadata['reason'] ?? '-'));

                                    $old = (array) ($log->metadata['old'] ?? []);
                                    $new = (array) ($log->metadata['new'] ?? []);

                                    $diffItems = '';
                                    foreach ($fieldLabels as $key => $label) {
                                        $oldVal = $old[$key] ?? null;
                                        $newVal = $new[$key] ?? null;
                                        if ($oldVal !== $newVal) {
                                            $oldText = e($oldVal === null || $oldVal === '' ? '-' : (string) $oldVal);
                                            $newText = e($newVal === null || $newVal === '' ? '-' : (string) $newVal);
                                            $diffItems .= "<li><strong>{$label}:</strong> {$oldText} -> {$newText}</li>";
                                        }
                                    }

                                    $diffHtml = $diffItems !== ''
                                        ? "<ul class='list-disc list-inside text-xs text-gray-600 mt-1 space-y-0.5'>{$diffItems}</ul>"
                                        : '';

                                    $html .= "<div class='p-3 rounded-lg border border-gray-200 bg-white'>
                                        <div class='flex items-center justify-between text-xs text-gray-500 mb-1'>
                                            <span class='font-semibold text-gray-800'>{$actorName}</span>
                                            <span>{$time}</span>
                                        </div>
                                        <div class='text-xs text-gray-700'><strong>Alasan:</strong> {$reason}</div>
                                        {$diffHtml}
                                    </div>";
                                }
                                $html .= '</div>';

                                return new HtmlString($html);
                            }),
                    ]),
            ])
            ->emptyStateHeading('Belum ada inventaris pohon')
            ->emptyStateDescription('Data inventaris pohon yang dicatat petugas lapangan akan tampil di sini.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->defaultSort('code');
    }
}

