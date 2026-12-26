<?php

namespace App\Filament\Manager\Resources\Trees\Tables;

use App\Filament\Shared\Tables\ListControls;
use App\Filament\Shared\Tables\TreeColumns;
use App\Filament\Shared\Tables\TreeConditionColumn;
use App\Models\ActivityLog;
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
        return ListControls::apply($table, 'Cari kode atau jenis pohon...')
            ->filters([ListControls::speciesFilter(), ListControls::plotFilter()])
            ->columns([
                TreeColumns::code(),
                TreeColumns::species(),
                TreeColumns::plot(),
                TextColumn::make('plantingBatch.code')
                    ->label('Kelompok')
                    ->searchable()
                    ->default('-')
                    ->toggleable(),
                TreeConditionColumn::make(),
                TreeColumns::plantedOn(),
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
                            ->content(fn (Tree $record): HtmlString => self::renderHistoryContent($record)),
                    ]),
            ])
            ->emptyStateHeading('Belum ada inventaris pohon')
            ->emptyStateDescription('Data inventaris pohon yang dicatat petugas lapangan akan tampil di sini.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->defaultSort('code');
    }

    private static function renderHistoryContent(Tree $record): HtmlString
    {
        $logs = $record->activityLogs()
            ->with('actor')
            ->latest('id')
            ->get();

        if ($logs->isEmpty()) {
            return new HtmlString('<p class="text-sm text-gray-500 italic">Belum ada riwayat perubahan tercatat untuk pohon ini.</p>');
        }

        $cards = $logs->map(fn (ActivityLog $log): string => self::renderLogCard($log))->implode('');

        return new HtmlString("<div class='space-y-3'>{$cards}</div>");
    }

    private static function renderLogCard(ActivityLog $log): string
    {
        $actorName = e($log->actor?->name ?? 'Sistem');
        $time = e($log->created_at?->format('d/m/Y H:i') ?? '-');
        $reason = e((string) ($log->metadata['reason'] ?? '-'));
        $diffHtml = self::renderDiffList(
            (array) ($log->metadata['old'] ?? []),
            (array) ($log->metadata['new'] ?? []),
        );

        return "<div class='p-3 rounded-lg border border-gray-200 bg-white'>
            <div class='flex items-center justify-between text-xs text-gray-500 mb-1'>
                <span class='font-semibold text-gray-800'>{$actorName}</span>
                <span>{$time}</span>
            </div>
            <div class='text-xs text-gray-700'><strong>Alasan:</strong> {$reason}</div>
            {$diffHtml}
        </div>";
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private static function renderDiffList(array $old, array $new): string
    {
        $fieldLabels = [
            'code' => 'Kode Pohon',
            'species_id' => 'ID Jenis Pohon',
            'plot_id' => 'ID Petak',
            'batch_id' => 'ID Kelompok',
            'planted_on' => 'Tanggal Tanam',
            'initial_condition' => 'Kondisi Awal',
        ];

        $items = '';
        foreach ($fieldLabels as $key => $label) {
            $oldVal = $old[$key] ?? null;
            $newVal = $new[$key] ?? null;
            if ($oldVal === $newVal) {
                continue;
            }

            $oldText = self::formatLogValue($oldVal);
            $newText = self::formatLogValue($newVal);
            $items .= "<li><strong>{$label}:</strong> {$oldText} -> {$newText}</li>";
        }

        if ($items === '') {
            return '';
        }

        return "<ul class='list-disc list-inside text-xs text-gray-600 mt-1 space-y-0.5'>{$items}</ul>";
    }

    private static function formatLogValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return e((string) $value);
    }
}
