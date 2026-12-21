<?php

namespace App\Filament\Manager\Resources\GrowthObservations\Tables;

use App\Actions\GrowthObservations\CorrectGrowthObservation;
use App\Actions\GrowthObservations\ReturnGrowthObservation;
use App\Actions\GrowthObservations\VerifyGrowthObservation;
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
use Filament\Support\Icons\Heroicon;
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
            'actions' => [
                self::viewAction(),
                self::verifyAction(),
                self::returnAction(),
                self::correctAction(),
            ],
            'searchPlaceholder' => 'Cari pohon atau pengamat...',
            'emptyHeading' => 'Belum ada pengamatan pertumbuhan',
            'emptyDescription' => 'Pengamatan terukur yang dicatat oleh petugas lapangan akan muncul di sini untuk diverifikasi.',
            'emptyIcon' => 'heroicon-o-arrow-trending-up',
            'defaultSortColumn' => 'observed_on',
        ]);
    }

    /**
     * @return array<int, TextColumn>
     */
    private static function columns(): array
    {
        return [
            WorkflowTableComponents::treeColumn(),

            TextColumn::make('observer.name')
                ->label('Pengamat')
                ->description('Petugas Lapangan')
                ->searchable()
                ->sortable(),

            ...self::measurementColumns(sortableCondition: true),

            WorkflowTableComponents::reviewStatusColumn(sortable: true),
        ];
    }

    /**
     * @return array<int, TextColumn>
     */
    public static function measurementColumns(bool $sortableCondition = false): array
    {
        $conditionColumn = TextColumn::make('condition')
            ->label('Kondisi')
            ->badge()
            ->formatStateUsing(fn (string $state): string => GrowthObservation::conditionLabel($state))
            ->color(fn (string $state): string => match ($state) {
                GrowthObservation::CONDITION_HEALTHY => 'success',
                GrowthObservation::CONDITION_FAIR => 'info',
                GrowthObservation::CONDITION_NEEDS_RECOVERY => 'warning',
                default => 'gray',
            });

        if ($sortableCondition) {
            $conditionColumn->sortable();
        }

        return [
            TextColumn::make('observed_on')
                ->label('Tanggal')
                ->date('d M Y')
                ->sortable(),

            TextColumn::make('height_cm')
                ->label('Tinggi (cm)')
                ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.').' cm')
                ->sortable(),

            TextColumn::make('diameter_cm')
                ->label('Diameter (cm)')
                ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.').' cm')
                ->sortable(),

            $conditionColumn,
        ];
    }

    public static function conditionFilter(): SelectFilter
    {
        return SelectFilter::make('condition')
            ->label('Kondisi')
            ->placeholder('Semua Kondisi')
            ->options(GrowthObservation::conditionOptions())
            ->native(false);
    }

    /**
     * @return array<int, Component>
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

    /**
     * @return array<int, SelectFilter>
     */
    private static function filters(): array
    {
        return [
            WorkflowTableComponents::reviewStatusFilter(),
            self::conditionFilter(),
            WorkflowTableComponents::treeFilter(),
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
                    ->content(fn (GrowthObservation $record): HtmlString => self::renderAuditTrail($record)),
            ]);
    }

    private static function verifyAction(): Action
    {
        return WorkflowTableComponents::verifyAction([
            'modalHeading' => 'Verifikasi Pengamatan Pertumbuhan',
            'modalDescription' => 'Hanya pengamatan terverifikasi yang akan dimasukkan ke ringkasan dan grafik perkembangan pohon.',
            'actionClass' => VerifyGrowthObservation::class,
            'successTitle' => 'Pengamatan pertumbuhan berhasil diverifikasi.',
        ]);
    }

    private static function returnAction(): Action
    {
        return WorkflowTableComponents::returnAction([
            'modalHeading' => 'Kembalikan Pengamatan Pertumbuhan',
            'modalDescription' => 'Tuliskan alasan pengembalian agar petugas dapat memeriksa ulang pengukuran atau bukti foto.',
            'placeholder' => 'Contoh: Angka diameter tidak konsisten dengan pengukuran bulan lalu, mohon ukur ulang...',
            'helperText' => 'Alasan wajib diisi dan dapat dibaca langsung oleh petugas lapangan.',
            'actionClass' => ReturnGrowthObservation::class,
            'warningTitle' => 'Pengamatan pertumbuhan dikembalikan kepada petugas.',
        ]);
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

    /**
     * Render riwayat audit dan rincian perubahan pengamatan untuk modal detail.
     */
    public static function renderAuditTrail(GrowthObservation $record): HtmlString
    {
        $logs = $record->getAuditSummary();
        if (empty($logs)) {
            return new HtmlString('<p class="text-xs text-gray-500 italic">Belum ada riwayat audit tercatat.</p>');
        }

        $cards = array_map(fn (array $log): string => self::renderAuditLogCard($log), $logs);

        return new HtmlString('<div class="space-y-2 mt-1">'.implode('', $cards).'</div>');
    }

    /**
     * @param  array<string, mixed>  $log
     */
    private static function renderAuditLogCard(array $log): string
    {
        $noteHtml = $log['note']
            ? '<div class="text-xs mt-1 text-gray-600 bg-gray-50 p-2 rounded border border-gray-100"><strong>Catatan / Alasan:</strong> '.e($log['note']).'</div>'
            : '';

        $changesHtml = self::formatAuditChanges($log['changes'] ?? null);

        return sprintf(
            '<div class="p-2.5 rounded-lg border border-gray-200 bg-white text-xs">
                <div class="flex items-center justify-between text-gray-500 mb-1">
                    <span class="font-medium text-gray-700">%s (%s)</span>
                    <span>%s</span>
                </div>
                <div class="font-semibold text-gray-800">%s</div>
                %s
                %s
            </div>',
            e($log['actor']),
            e($log['role']),
            e($log['time']),
            e($log['action']),
            $noteHtml,
            $changesHtml,
        );
    }

    private static function formatAuditChanges(mixed $changes): string
    {
        if (empty($changes) || ! is_array($changes)) {
            return '';
        }

        $fieldLabels = [
            'observed_on' => 'Tanggal',
            'height_cm' => 'Tinggi (cm)',
            'diameter_cm' => 'Diameter (cm)',
            'condition' => 'Kondisi',
        ];

        $parts = [];
        foreach ($changes as $field => $diff) {
            $label = $fieldLabels[$field] ?? $field;
            $from = (string) ($diff['from'] ?? '-');
            $to = (string) ($diff['to'] ?? '-');
            if ($field === 'condition') {
                $from = GrowthObservation::conditionLabel($from);
                $to = GrowthObservation::conditionLabel($to);
            }
            $parts[] = e($label).': '.e($from).' -> '.e($to);
        }

        return $parts !== []
            ? '<div class="text-xs mt-1 text-gray-600"><strong>Perubahan data:</strong> '.implode('; ', $parts).'</div>'
            : '';
    }
}
