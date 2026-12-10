<?php

namespace App\Filament\Manager\Resources\Trees\Schemas;

use App\Enums\TreeCondition;
use App\Models\FieldAssignment;
use App\Models\PlantingBatch;
use App\Models\Plot;
use App\Models\Tree;
use App\Models\TreeSpecies;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class TreeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode Pohon')
                    ->required()
                    ->maxLength(60)
                    ->unique(Tree::class, 'code', ignoreRecord: true)
                    ->disabled(fn (?Tree $record): bool => $record !== null && $record->hasTransactions())
                    ->helperText(fn (?Tree $record): ?string => $record !== null && $record->hasTransactions()
                        ? 'Kode pohon tidak dapat diubah karena pohon sudah memiliki riwayat transaksi.'
                        : 'Kode pohon harus unik secara global.')
                    ->validationMessages([
                        'required' => 'Kode pohon wajib diisi.',
                        'unique' => 'Kode pohon sudah terdaftar.',
                    ])
                    ->columnSpanFull(),

                Select::make('species_id')
                    ->label('Jenis Pohon')
                    ->required()
                    ->options(fn (?Tree $record) => TreeSpecies::query()
                        ->where('is_active', true)
                        ->when($record, fn ($q) => $q->orWhere('id', $record->species_id))
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->searchable()
                    ->preload()
                    ->validationMessages([
                        'required' => 'Jenis pohon wajib dipilih.',
                    ])
                    ->columnSpanFull(),

                Select::make('plot_id')
                    ->label('Petak Tanam')
                    ->options(fn () => Plot::query()
                        ->orderBy('code')
                        ->pluck('code', 'id'))
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(fn ($set) => $set('batch_id', null))
                    ->rules([
                        fn (?Tree $record) => function (string $attribute, $value, \Closure $fail) use ($record): void {
                            if (! $record || (int) $value === (int) $record->plot_id) {
                                return;
                            }

                            $currentPlot = Plot::find($record->plot_id);
                            $targetPlot = Plot::find($value);

                            if (! $currentPlot || ! $targetPlot || (int) $targetPlot->site_id === (int) $currentPlot->site_id) {
                                return;
                            }

                            $hasConflictingActiveAssignment = $record->fieldAssignments()
                                ->whereIn('status', [
                                    FieldAssignment::STATUS_ASSIGNED,
                                    FieldAssignment::STATUS_CONFIRMED,
                                ])
                                ->whereHas('activity', fn ($query) => $query->where('site_id', '!=', $targetPlot->site_id))
                                ->exists();

                            if ($hasConflictingActiveAssignment) {
                                $fail('Pohon tidak dapat dipindahkan ke lokasi lain karena masih memiliki penugasan lapangan aktif pada lokasi kegiatan saat ini.');
                            }
                        },
                    ])
                    ->validationMessages([
                        'required' => 'Petak tanam wajib dipilih.',
                    ])
                    ->columnSpanFull(),

                Select::make('batch_id')
                    ->label('Kelompok Penanaman (Opsional)')
                    ->options(function ($get) {
                        $plotId = $get('plot_id');
                        if (! $plotId) {
                            return [];
                        }

                        return PlantingBatch::query()
                            ->where('plot_id', $plotId)
                            ->orderBy('code')
                            ->pluck('code', 'id');
                    })
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->rules([
                        fn ($get) => Rule::exists('planting_batches', 'id')
                            ->where('plot_id', $get('plot_id')),
                    ])
                    ->validationMessages([
                        'exists' => 'Kelompok penanaman harus berada pada petak yang sama.',
                    ])
                    ->columnSpanFull(),

                DatePicker::make('planted_on')
                    ->label('Tanggal Tanam')
                    ->required()
                    ->maxDate(now())
                    ->rules(['before_or_equal:today'])
                    ->validationMessages([
                        'required' => 'Tanggal tanam wajib diisi.',
                        'before_or_equal' => 'Tanggal tanam tidak boleh di masa depan.',
                    ])
                    ->columnSpanFull(),

                Select::make('initial_condition')
                    ->label('Kondisi Awal')
                    ->options(TreeCondition::class)
                    ->required()
                    ->validationMessages([
                        'required' => 'Kondisi awal pohon wajib dipilih.',
                    ])
                    ->columnSpanFull(),

                Textarea::make('reason')
                    ->label('Alasan Koreksi')
                    ->required()
                    ->minLength(3)
                    ->maxLength(1000)
                    ->rows(3)
                    ->placeholder('Contoh: Penyesuaian jenis pohon dan tanggal tanam berdasarkan verifikasi lapangan.')
                    ->helperText('Alasan koreksi wajib diisi dan dicatat pada riwayat perubahan bersama aktor dan nilai sebelum/sesudah.')
                    ->validationMessages([
                        'required' => 'Alasan koreksi wajib diisi.',
                        'min' => 'Alasan koreksi minimal 3 karakter.',
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

