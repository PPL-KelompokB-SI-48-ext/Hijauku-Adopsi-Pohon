<?php

namespace App\Filament\Citizen\Resources\Trees\Tables;

use App\Enums\TreeCondition;
use App\Filament\Citizen\Resources\AdoptionRequests\AdoptionRequestResource;
use App\Models\Site;
use App\Models\Tree;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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

                TextColumn::make('plot.site.name')
                    ->label('Lokasi Tanam')
                    ->searchable()
                    ->sortable()
                    ->default('-'),

                TextColumn::make('plot.code')
                    ->label('Petak')
                    ->sortable()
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

                TextColumn::make('availability_status')
                    ->label('Status Adopsi')
                    ->state(fn (): string => 'Tersedia')
                    ->badge()
                    ->color('success'),
            ])
            ->filters([
                SelectFilter::make('site_id')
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

                SelectFilter::make('species_id')
                    ->label('Jenis Pohon')
                    ->relationship('species', 'name')
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([
                Action::make('detail')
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
                            ->formatStateUsing(fn (?string $state): string => $state
                                ? (TreeCondition::tryFrom($state)?->getLabel() ?? ucfirst(str_replace('_', ' ', $state)))
                                : '-'),
                    ]),

                Action::make('adopt')
                    ->label('Ajukan Adopsi')
                    ->icon(Heroicon::OutlinedHeart)
                    ->button()
                    ->color('primary')
                    ->size('xs')
                    ->url(fn (Tree $record): string => AdoptionRequestResource::getUrl('create', [
                        'tree_id' => $record->getKey(),
                    ])),
            ])
            ->emptyStateHeading('Belum ada pohon tersedia untuk diadopsi')
            ->emptyStateDescription('Seluruh pohon saat ini sudah memiliki alokasi adopsi atau belum ada pohon baru yang dicatat.')
            ->emptyStateIcon('heroicon-o-sparkles')
            ->defaultSort('code');
    }
}

