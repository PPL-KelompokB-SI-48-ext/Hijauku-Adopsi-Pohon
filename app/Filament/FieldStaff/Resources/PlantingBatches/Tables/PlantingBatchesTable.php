<?php

namespace App\Filament\FieldStaff\Resources\PlantingBatches\Tables;

use App\Actions\PlantingBatches\AssignTreesToPlantingBatch;
use App\Filament\Shared\Tables\ListControls;
use App\Filament\Shared\Tables\PlantingBatchTable;
use App\Models\PlantingBatch;
use App\Models\Tree;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PlantingBatchesTable
{
    public static function configure(Table $table): Table
    {
        return ListControls::apply($table, 'Cari kelompok atau petak...')
            ->filters([ListControls::plotFilter()])
            ->columns(PlantingBatchTable::columns())
            ->recordActionsColumnLabel('Aksi')
            ->recordActions(self::tableRecordActions())
            ->emptyStateHeading('Belum ada kelompok penanaman')
            ->emptyStateDescription('Catat pelaksanaan penanaman baru pada petak tanam.')
            ->emptyStateIcon('heroicon-o-rectangle-stack')
            ->defaultSort('planted_on', 'desc');
    }

    private static function tableRecordActions(): array
    {
        return [
            PlantingBatchTable::viewTrees('Kondisi Awal'),

            // AC 1 & 2: Tambahkan pohon dalam kelompok (satu petak & satu kelompok)
            Action::make('assignTrees')
                ->label('Tambah Pohon')
                ->icon(Heroicon::OutlinedPlus)
                ->button()
                ->outlined()
                ->color('primary')
                ->size('xs')
                ->modalHeading(fn (PlantingBatch $record) => "Tambah Pohon ke {$record->code}")
                ->modalDescription(fn (PlantingBatch $record) => "Pilih pohon pada Petak {$record->plot?->code} untuk dikelompokkan ke dalam batch ini.")
                ->form([
                    Select::make('tree_ids')
                        ->label('Pilih Pohon')
                        ->multiple()
                        ->required()
                        ->searchable()
                        ->preload()
                        ->live()
                        ->options(function (PlantingBatch $record) {
                            return Tree::query()
                                ->where('plot_id', $record->plot_id)
                                ->where(function ($q) use ($record) {
                                    $q->whereNull('batch_id')
                                        ->orWhere('batch_id', '!=', $record->getKey());
                                })
                                ->get()
                                ->mapWithKeys(function (Tree $tree) {
                                    $batchInfo = $tree->batch_id ? ' (saat ini di batch lain)' : '';

                                    return [$tree->getKey() => "{$tree->code} - {$tree->species?->name}{$batchInfo}"];
                                });
                        })
                        ->helperText('Hanya pohon pada petak yang sama yang ditampilkan.'),

                    Textarea::make('reason')
                        ->label('Alasan Pemindahan / Koreksi')
                        ->rows(2)
                        ->placeholder('Wajib diisi jika terdapat pohon yang dipindahkan dari kelompok lain...')
                        ->helperText('Jika memilih pohon yang saat ini terdaftar di kelompok lain, alasan pemindahan wajib diisi untuk riwayat audit.')
                        ->required(function ($get) {
                            $selectedTreeIds = (array) ($get('tree_ids') ?? []);
                            if (empty($selectedTreeIds)) {
                                return false;
                            }

                            return Tree::whereIn('id', $selectedTreeIds)
                                ->whereNotNull('batch_id')
                                ->exists();
                        })
                        ->validationMessages([
                            'required' => 'Alasan pemindahan wajib diisi karena terdapat pohon yang dipindahkan dari kelompok lain.',
                        ]),
                ])
                ->action(function (PlantingBatch $record, array $data): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User, 403);

                    app(AssignTreesToPlantingBatch::class)->handle(
                        $actor,
                        $record,
                        array_map('intval', (array) ($data['tree_ids'] ?? [])),
                        $data['reason'] ?? null
                    );
                })
                ->successNotificationTitle('Pohon berhasil ditambahkan ke kelompok penanaman.'),
        ];
    }
}
