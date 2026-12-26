<?php

namespace App\Filament\Citizen\Resources\Trees\Tables;

use App\Filament\Citizen\Resources\AdoptionRequests\AdoptionRequestResource;
use App\Filament\Shared\Tables\ListControls;
use App\Filament\Shared\Tables\TreeColumns;
use App\Filament\Shared\Tables\TreeConditionColumn;
use App\Models\Site;
use App\Models\Tree;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TreesTable
{
    public static function configure(Table $table): Table
    {
        return ListControls::apply($table, 'Cari kode, jenis, atau lokasi...')
            ->columns(self::columns())
            ->filters(self::filters())
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([self::detailAction(), self::adoptAction()])
            ->emptyStateHeading('Belum ada pohon tersedia untuk diadopsi')
            ->emptyStateDescription('Seluruh pohon saat ini sudah memiliki alokasi adopsi atau belum ada pohon baru yang dicatat.')
            ->emptyStateIcon('heroicon-o-sparkles')
            ->defaultSort('code');
    }

    /**
     * @return array<int, TextColumn>
     */
    private static function columns(): array
    {
        return [
            TreeColumns::code(),
            TreeColumns::species(),
            TextColumn::make('plot.site.name')
                ->label('Lokasi Tanam')
                ->searchable()
                ->sortable()
                ->default('-'),
            TreeColumns::plot(searchable: false, toggleable: true),
            TreeConditionColumn::make(),
            TreeColumns::plantedOn(),
            TextColumn::make('availability_status')
                ->label('Status Adopsi')
                ->state(fn (): string => 'Tersedia')
                ->badge()
                ->color('success'),
        ];
    }

    /**
     * @return array<int, SelectFilter>
     */
    private static function filters(): array
    {
        return [
            SelectFilter::make('site_id')
                ->placeholder('Semua Lokasi')
                ->label('Lokasi Tanam')
                ->options(fn (): array => Site::query()
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                    ? $query->whereHas('plot', fn (Builder $plotQuery): Builder => $plotQuery->where('site_id', $data['value']))
                    : $query)
                ->searchable()
                ->preload(),

            ListControls::speciesFilter(),
        ];
    }

    private static function detailAction(): Action
    {
        return Action::make('detail')
            ->label('Detail')
            ->icon(Heroicon::OutlinedEye)
            ->button()
            ->outlined()
            ->color('gray')
            ->size('xs')
            ->modalHeading(fn (Tree $record): string => "Detail Pohon {$record->code}")
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->infolist([
                TextEntry::make('code')->label('Kode Pohon'),
                TextEntry::make('species.name')->label('Jenis Pohon')->default('-'),
                TextEntry::make('species.care_notes')->label('Catatan Perawatan Jenis')->default('-'),
                TextEntry::make('plot.site.name')->label('Lokasi Tanam')->default('-'),
                TextEntry::make('plot.site.address')->label('Alamat Lokasi')->default('-'),
                TextEntry::make('plot.code')->label('Petak')->default('-'),
                TextEntry::make('planted_on')->label('Tanggal Tanam')->date('d/m/Y')->placeholder('-'),
                TextEntry::make('initial_condition')
                    ->label('Kondisi Awal')
                    ->formatStateUsing(fn (?string $state): string => TreeConditionColumn::label($state)),
            ]);
    }

    private static function adoptAction(): Action
    {
        return Action::make('adopt')
            ->label('Ajukan Adopsi')
            ->icon(Heroicon::OutlinedHeart)
            ->button()
            ->color('primary')
            ->size('xs')
            ->url(fn (Tree $record): string => AdoptionRequestResource::getUrl('create', [
                'tree_id' => $record->getKey(),
            ]));
    }
}
