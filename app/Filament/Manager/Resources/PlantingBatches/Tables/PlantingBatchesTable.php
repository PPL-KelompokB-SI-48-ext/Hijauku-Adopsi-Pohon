<?php

namespace App\Filament\Manager\Resources\PlantingBatches\Tables;

use App\Actions\PlantingBatches\DeletePlantingBatch;
use App\Filament\Shared\Tables\ListControls;
use App\Filament\Shared\Tables\PlantingBatchTable;
use App\Models\PlantingBatch;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class PlantingBatchesTable
{
    public static function configure(Table $table): Table
    {
        return ListControls::apply($table, 'Cari kelompok atau petak...')
            ->filters([ListControls::plotFilter()])
            ->columns(PlantingBatchTable::columns())
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([
                PlantingBatchTable::viewTrees('Kondisi'),

                // 2. Edit kelompok dengan alasan
                EditAction::make()
                    ->label('Edit')
                    ->button()
                    ->outlined()
                    ->color('gray')
                    ->size('xs'),

                // 3. Hapus kelompok (hanya tampil jika belum ada pohon terdaftar)
                DeleteAction::make()
                    ->label('Hapus')
                    ->button()
                    ->outlined()
                    ->color('danger')
                    ->size('xs')
                    ->visible(fn (PlantingBatch $record): bool => (int) $record->trees_count === 0)
                    ->modalHeading('Hapus Kelompok Penanaman')
                    ->modalDescription(fn (PlantingBatch $record): string => "Hapus kelompok \"{$record->code}\" secara permanen? Tindakan ini tidak dapat dibatalkan.")
                    ->modalSubmitActionLabel('Ya, Hapus')
                    ->form([
                        Textarea::make('reason')
                            ->label('Alasan Penghapusan')
                            ->required()
                            ->minLength(3)
                            ->maxLength(1000)
                            ->placeholder('Contoh: Kesalahan input kode batch sebelum pohon ditanam.')
                            ->helperText('Alasan penghapusan kelompok penanaman wajib diisi untuk pencatatan riwayat audit.')
                            ->validationMessages([
                                'required' => 'Alasan penghapusan kelompok penanaman wajib diisi.',
                                'min' => 'Alasan penghapusan kelompok penanaman minimal 3 karakter.',
                            ]),
                    ])
                    ->using(function (PlantingBatch $record, array $data): bool {
                        $actor = auth()->user();
                        abort_unless($actor instanceof User, 403);

                        try {
                            app(DeletePlantingBatch::class)->handle($actor, $record, (string) ($data['reason'] ?? ''));

                            return true;
                        } catch (ValidationException $e) {
                            return false;
                        }
                    })
                    ->successNotificationTitle('Kelompok penanaman berhasil dihapus.'),
            ]);
    }
}
