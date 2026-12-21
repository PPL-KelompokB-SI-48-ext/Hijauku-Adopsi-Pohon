<?php

namespace App\Filament\FieldStaff\Resources\PlantingBatches\Schemas;

use App\Filament\Shared\Schemas\PlantingBatchFields;
use Filament\Forms\Components\Select;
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
                    ->relationship('plot', 'code', fn (Builder $query): Builder => $query->where('plots.status', 'open'))
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->validationMessages([
                        'required' => 'Petak tanam wajib dipilih.',
                    ])
                    ->columnSpanFull(),

                PlantingBatchFields::code(
                    fn ($get) => Rule::unique('planting_batches', 'code')->where(function ($query) use ($get) {
                        return $query->where('plot_id', $get('plot_id'));
                    }),
                ),

                PlantingBatchFields::plantedOn(),

                PlantingBatchFields::notes(),
            ]);
    }
}
