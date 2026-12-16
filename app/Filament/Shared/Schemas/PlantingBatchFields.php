<?php

namespace App\Filament\Shared\Schemas;

use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

final class PlantingBatchFields
{
    public static function code(Closure $uniqueForPlot): TextInput
    {
        return TextInput::make('code')
            ->label('Kode Kelompok Penanaman')
            ->required()
            ->maxLength(40)
            ->placeholder('Contoh: BATCH-A01')
            ->rules([$uniqueForPlot])
            ->validationMessages([
                'required' => 'Kode kelompok penanaman wajib diisi.',
                'max' => 'Kode kelompok penanaman maksimal 40 karakter.',
                'unique' => 'Kode kelompok penanaman sudah digunakan pada petak ini.',
            ])
            ->columnSpanFull();
    }

    public static function plantedOn(): DatePicker
    {
        return DatePicker::make('planted_on')
            ->label('Tanggal Pelaksanaan Penanaman')
            ->required()
            ->default(now()->toDateString())
            ->maxDate(now())
            ->rules(['before_or_equal:today'])
            ->helperText('Tanggal pelaksanaan penanaman tidak boleh di masa depan.')
            ->validationMessages([
                'required' => 'Tanggal pelaksanaan penanaman wajib diisi.',
                'before_or_equal' => 'Tanggal pelaksanaan penanaman tidak boleh di masa depan.',
            ])
            ->columnSpanFull();
    }

    public static function notes(): Textarea
    {
        return Textarea::make('notes')
            ->label('Catatan Pelaksanaan')
            ->rows(3)
            ->placeholder('Catatan kondisi lapangan atau pelaksanaan penanaman (opsional).')
            ->columnSpanFull();
    }
}
