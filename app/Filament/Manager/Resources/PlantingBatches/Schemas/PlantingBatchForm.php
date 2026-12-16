<?php

namespace App\Filament\Manager\Resources\PlantingBatches\Schemas;

use App\Filament\Shared\Schemas\PlantingBatchFields;
use App\Models\PlantingBatch;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class PlantingBatchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('plot_id')
                    ->label('Petak Tanam')
                    ->relationship(
                        'plot',
                        'code',
                        fn (Builder $query, ?PlantingBatch $record): Builder => $query
                            ->where(fn (Builder $plots): Builder => $plots
                                ->where('plots.status', 'open')
                                ->when($record, fn (Builder $plots): Builder => $plots->orWhereKey($record->plot_id))),
                    )
                    ->required()
                    ->searchable()
                    ->preload()
                    ->disabled(fn (?PlantingBatch $record) => $record && $record->trees()->exists())
                    ->helperText(fn (?PlantingBatch $record) => $record && $record->trees()->exists() ? 'Petak tidak dapat diubah karena kelompok sudah memiliki pohon terdaftar.' : null)
                    ->validationMessages([
                        'required' => 'Petak tanam wajib dipilih.',
                    ])
                    ->columnSpanFull(),

                PlantingBatchFields::code(
                    fn ($get, ?PlantingBatch $record) => Rule::unique('planting_batches', 'code')
                        ->where(function ($query) use ($get, $record) {
                            $plotId = $get('plot_id') ?? $record?->plot_id;

                            return $query->where('plot_id', $plotId);
                        })
                        ->ignore($record?->getKey()),
                ),

                PlantingBatchFields::plantedOn(),

                PlantingBatchFields::notes(),

                Textarea::make('reason')
                    ->label('Alasan Koreksi')
                    ->required()
                    ->minLength(3)
                    ->maxLength(1000)
                    ->placeholder('Contoh: Penyesuaian tanggal tanam aktual dan perbaikan catatan petak.')
                    ->helperText('Alasan koreksi data kelompok wajib diisi untuk pencatatan riwayat audit.')
                    ->validationMessages([
                        'required' => 'Alasan koreksi wajib diisi.',
                        'min' => 'Alasan koreksi minimal 3 karakter.',
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
