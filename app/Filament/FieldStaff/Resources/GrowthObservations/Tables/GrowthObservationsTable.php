<?php

namespace App\Filament\FieldStaff\Resources\GrowthObservations\Tables;

use App\Filament\Shared\Actions\ResetTableControls;
use App\Filament\Shared\Tables\CareReviewStatus;
use App\Filament\Shared\Tables\GrowthObservationAuditTrail;
use App\Filament\Shared\Tables\GrowthObservationTableControls;
use App\Models\GrowthObservation;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class GrowthObservationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->filters(self::filters(), layout: FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([self::viewAction()])
            ->searchPlaceholder('Cari pohon...')
            ->headerActions([
                ResetTableControls::make(),
            ])
            ->emptyStateHeading('Belum ada pengamatan pertumbuhan')
            ->emptyStateDescription('Catat pengukuran tinggi, diameter batang, dan kondisi fisik pohon secara berkala.')
            ->emptyStateIcon('heroicon-o-arrow-trending-up')
            ->defaultPaginationPageOption(20)
            ->paginationPageOptions([20, 50])
            ->defaultSort('observed_on', 'desc');
    }

    /** @return list<TextColumn> */
    private static function columns(): array
    {
        return [
            GrowthObservationTableControls::treeColumn(),

            GrowthObservationTableControls::dateColumn(),

            GrowthObservationTableControls::heightColumn(),

            GrowthObservationTableControls::diameterColumn(),

            GrowthObservationTableControls::conditionColumn(),

            TextColumn::make('status')
                ->label('Status')
                ->badge()
                ->formatStateUsing(fn (string $state): string => match ($state) {
                    'submitted', 'diajukan' => 'Diajukan',
                    'verified', 'terverifikasi' => 'Terverifikasi',
                    'returned', 'dikembalikan' => 'Dikembalikan',
                    'draft' => 'Draf',
                    default => ucfirst(str_replace('_', ' ', $state)),
                })
                ->color(fn (string $state): string => match ($state) {
                    'submitted', 'diajukan' => 'warning',
                    'verified', 'terverifikasi' => 'success',
                    'returned', 'dikembalikan' => 'danger',
                    'draft' => 'gray',
                    default => 'gray',
                })
                ->description(fn (GrowthObservation $record): ?string => match ($record->status) {
                    'returned' => $record->review_note ? 'Perlu perbaikan: '.Str::limit($record->review_note, 35) : 'Perlu perbaikan',
                    'verified' => 'Disetujui'.($record->verifier ? ' oleh '.$record->verifier->name : ''),
                    'submitted' => 'Menunggu verifikasi pengelola',
                    default => null,
                }),
        ];
    }

    /** @return list<SelectFilter> */
    private static function filters(): array
    {
        return [
            GrowthObservationTableControls::treeFilter(),

            GrowthObservationTableControls::conditionFilter(),

            CareReviewStatus::filter(),
        ];
    }

    private static function viewAction(): ViewAction
    {
        return ViewAction::make('view')
            ->label('Lihat')
            ->icon(Heroicon::OutlinedEye)
            ->button()
            ->outlined()
            ->color('gray')
            ->size('xs')
            ->modalHeading('Detail Pengamatan Pertumbuhan')
            ->form([
                TextInput::make('tree_info')
                    ->label('Pohon')
                    ->formatStateUsing(fn (GrowthObservation $record): string => $record->tree
                        ? $record->tree->code.' ('.($record->tree->species?->name ?? '-').', Petak '.($record->tree->plot?->code ?? '-').')'
                        : '-')
                    ->disabled(),

                DatePicker::make('observed_on')
                    ->label('Tanggal Pengamatan')
                    ->disabled(),

                TextInput::make('height_info')
                    ->label('Tinggi Pohon')
                    ->formatStateUsing(fn (GrowthObservation $record): string => number_format((float) $record->height_cm, 2, ',', '.').' cm')
                    ->disabled(),

                TextInput::make('diameter_info')
                    ->label('Diameter Batang')
                    ->formatStateUsing(fn (GrowthObservation $record): string => number_format((float) $record->diameter_cm, 2, ',', '.').' cm')
                    ->disabled(),

                TextInput::make('condition_info')
                    ->label('Kondisi Pohon')
                    ->formatStateUsing(fn (GrowthObservation $record): string => GrowthObservation::conditionLabel($record->condition))
                    ->disabled(),

                TextInput::make('status_info')
                    ->label('Status')
                    ->formatStateUsing(fn (GrowthObservation $record): string => match ($record->status) {
                        'submitted' => 'Diajukan (Menunggu verifikasi pengelola)',
                        'verified' => 'Terverifikasi',
                        'returned' => 'Dikembalikan',
                        'draft' => 'Draf',
                        default => ucfirst($record->status),
                    })
                    ->disabled(),

                Placeholder::make('photo_download')
                    ->label('Bukti Foto Privat')
                    ->columnSpanFull()
                    ->visible(fn (GrowthObservation $record): bool => ! empty($record->photo_path))
                    ->content(fn (GrowthObservation $record): HtmlString => new HtmlString(
                        '<a href="'.e(route('growth-observations.photo', $record)).'" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">Unduh Bukti Foto</a>'
                    )),

                Textarea::make('review_note')
                    ->label('Catatan Evaluasi Pengelola')
                    ->rows(3)
                    ->disabled()
                    ->columnSpanFull()
                    ->visible(fn (GrowthObservation $record): bool => ! empty($record->review_note)),

                Placeholder::make('audit_trail')
                    ->label('Riwayat Audit Pengamatan')
                    ->columnSpanFull()
                    ->content(fn (GrowthObservation $record): HtmlString => GrowthObservationAuditTrail::render($record)),
            ]);
    }
}
