<?php

namespace App\Filament\Shared\Tables;

use App\Models\PlantingBatch;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\HtmlString;

final class PlantingBatchTable
{
    public static function columns(): array
    {
        return [
            TextColumn::make('code')
                ->label('Kode Kelompok')
                ->searchable()
                ->sortable(),

            TextColumn::make('plot.code')
                ->label('Petak Tanam')
                ->searchable()
                ->sortable(),

            TextColumn::make('planted_on')
                ->label('Tanggal Tanam')
                ->date('d/m/Y')
                ->sortable(),

            TextColumn::make('trees_count')
                ->label('Pohon')
                ->counts('trees')
                ->sortable(),

            TextColumn::make('notes')
                ->label('Catatan')
                ->limit(60)
                ->wrap()
                ->default('-'),

            TextColumn::make('created_at')
                ->label('Dicatat Pada')
                ->dateTime('d/m/Y H:i')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    public static function viewTrees(string $conditionLabel): Action
    {
        return Action::make('viewTrees')
            ->label('Daftar Pohon')
            ->icon(Heroicon::OutlinedEye)
            ->button()
            ->outlined()
            ->color('gray')
            ->size('xs')
            ->modalHeading(fn (PlantingBatch $record) => "Daftar Pohon: {$record->code} (Petak {$record->plot?->code})")
            ->modalDescription(fn (PlantingBatch $record): string => filled($record->notes) ? 'Catatan penanaman: '.$record->notes : 'Pohon-pohon yang terdaftar pada pelaksanaan penanaman ini.')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->form([
                Placeholder::make('trees_list')
                    ->label('Pohon Terdaftar')
                    ->content(fn (PlantingBatch $record) => new HtmlString(view('filament.shared.batch-trees', [
                        'trees' => $record->trees()->with('species')->get(),
                        'conditionLabel' => $conditionLabel,
                    ])->render())),
            ]);
    }
}
