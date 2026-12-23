<?php

namespace App\Filament\Manager\Resources\GrowthObservations\Tables;

use App\Actions\GrowthObservations\CorrectGrowthObservation;
use App\Actions\GrowthObservations\ReturnGrowthObservation;
use App\Actions\GrowthObservations\VerifyGrowthObservation;
use App\Filament\Shared\Tables\CareReviewStatus;
use App\Filament\Shared\Tables\GrowthObservationAuditTrail;
use App\Filament\Shared\Tables\GrowthObservationTableControls;
use App\Filament\Shared\Tables\WorkflowTableComponents;
use App\Models\GrowthObservation;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class GrowthObservationsTable
{
    public static function configure(Table $table): Table
    {
        return WorkflowTableComponents::configureStandardTable($table, [
            'columns' => self::columns(),
            'filters' => self::filters(),
            'actions' => self::recordActions(),
            'searchPlaceholder' => 'Cari pohon atau pengamat...',
            'emptyHeading' => 'Belum ada pengamatan pertumbuhan',
            'emptyDescription' => 'Pengamatan terukur yang dicatat oleh petugas lapangan akan muncul di sini untuk diverifikasi.',
            'emptyIcon' => 'heroicon-o-arrow-trending-up',
            'defaultSortColumn' => 'observed_on',
        ]);
    }

    /** @return list<TextColumn> */
    private static function columns(): array
    {
        return [
            GrowthObservationTableControls::treeColumn(),

            TextColumn::make('observer.name')
                ->label('Pengamat')
                ->description('Petugas Lapangan')
                ->searchable()
                ->sortable(),

            GrowthObservationTableControls::dateColumn(),
            GrowthObservationTableControls::heightColumn(),
            GrowthObservationTableControls::diameterColumn(),
            GrowthObservationTableControls::conditionColumn()->sortable(),
            CareReviewStatus::column(),
        ];
    }

    /** @return list<SelectFilter> */
    private static function filters(): array
    {
        return [
            CareReviewStatus::filter(),
            GrowthObservationTableControls::conditionFilter(),
            GrowthObservationTableControls::treeFilter(),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function measurementInfoFields(string $conditionLabel = 'Kondisi Pohon'): array
    {
        return [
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
                ->label($conditionLabel)
                ->formatStateUsing(fn (GrowthObservation $record): string => GrowthObservation::conditionLabel($record->condition))
                ->disabled(),
        ];
    }

    /** @return list<Action> */
    private static function recordActions(): array
    {
        return [
            self::viewAction(),
            WorkflowTableComponents::verifyAction([
                'modalHeading' => 'Verifikasi Pengamatan Pertumbuhan',
                'modalDescription' => 'Hanya pengamatan terverifikasi yang akan dimasukkan ke ringkasan dan grafik perkembangan pohon.',
                'actionClass' => VerifyGrowthObservation::class,
                'successTitle' => 'Pengamatan pertumbuhan berhasil diverifikasi.',
            ]),
            WorkflowTableComponents::returnAction([
                'modalHeading' => 'Kembalikan Pengamatan Pertumbuhan',
                'modalDescription' => 'Tuliskan alasan pengembalian agar petugas dapat memeriksa ulang pengukuran atau bukti foto.',
                'placeholder' => 'Contoh: Angka diameter tidak konsisten dengan pengukuran bulan lalu, mohon ukur ulang...',
                'helperText' => 'Alasan wajib diisi dan dapat dibaca langsung oleh petugas lapangan.',
                'actionClass' => ReturnGrowthObservation::class,
                'warningTitle' => 'Pengamatan pertumbuhan dikembalikan kepada petugas.',
            ]),
            self::correctAction(),
        ];
    }

    private static function viewAction(): ViewAction
    {
        return WorkflowTableComponents::viewAction(
            modalHeading: 'Detail Pengamatan Pertumbuhan',
            form: [
                WorkflowTableComponents::treeInfoField(),
                TextInput::make('observer_info')
                    ->label('Pengamat')
                    ->formatStateUsing(fn (GrowthObservation $record): string => ($record->observer?->name ?? '-').' (Petugas Lapangan)')
                    ->disabled(),
                ...self::measurementInfoFields('Kondisi Fisik Pohon'),
                WorkflowTableComponents::statusInfoField('Status Saat Ini'),
                WorkflowTableComponents::verifierInfoField(),
                WorkflowTableComponents::photoDownloadField('growth-observations.photo'),
                Textarea::make('review_note')
                    ->label('Catatan Evaluasi / Alasan Pengembalian')
                    ->rows(3)
                    ->disabled()
                    ->columnSpanFull()
                    ->visible(fn (GrowthObservation $record): bool => ! empty($record->review_note)),
                Placeholder::make('audit_trail')
                    ->label('Riwayat Audit & Verifikasi')
                    ->columnSpanFull()
                    ->content(fn (GrowthObservation $record): HtmlString => GrowthObservationAuditTrail::render($record)),
            ],
        );
    }

    private static function correctAction(): Action
    {
        return WorkflowTableComponents::correctAction([
            'modalHeading' => 'Koreksi Pengamatan Pertumbuhan Tercatat',
            'modalDescription' => 'Perubahan data pengamatan wajib menyertakan alasan keputusan dan akan dicatat dalam riwayat audit.',
            'fields' => [
                DatePicker::make('observed_on')
                    ->label('Tanggal Pengamatan')
                    ->default(fn (GrowthObservation $record) => $record->observed_on?->format('Y-m-d'))
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->required(),
                TextInput::make('height_cm')
                    ->label('Tinggi Pohon (cm)')
                    ->numeric()
                    ->minValue(0.01)
                    ->step(0.01)
                    ->default(fn (GrowthObservation $record): float => (float) $record->height_cm)
                    ->required(),
                TextInput::make('diameter_cm')
                    ->label('Diameter Batang (cm)')
                    ->numeric()
                    ->minValue(0.01)
                    ->step(0.01)
                    ->default(fn (GrowthObservation $record): float => (float) $record->diameter_cm)
                    ->required(),
                Select::make('condition')
                    ->label('Kondisi Fisik Pohon')
                    ->options(GrowthObservation::conditionOptions())
                    ->default(fn (GrowthObservation $record): string => $record->condition)
                    ->native(false)
                    ->required(),
            ],
            'reasonPlaceholder' => 'Contoh: Penyesuaian angka tinggi pohon sesuai catatan ulang lapangan...',
            'actionClass' => CorrectGrowthObservation::class,
            'successTitle' => 'Data pengamatan pertumbuhan berhasil dikoreksi dengan keputusan tercatat.',
        ]);
    }
}
