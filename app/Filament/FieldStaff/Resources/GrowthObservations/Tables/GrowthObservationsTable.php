<?php

namespace App\Filament\FieldStaff\Resources\GrowthObservations\Tables;

use App\Filament\Manager\Resources\GrowthObservations\Tables\GrowthObservationsTable as ManagerGrowthObservationsTable;
use App\Filament\Shared\Tables\CareReviewStatus;
use App\Filament\Shared\Tables\GrowthObservationAuditTrail;
use App\Filament\Shared\Tables\GrowthObservationTableControls;
use App\Filament\Shared\Tables\WorkflowTableComponents;
use App\Models\GrowthObservation;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class GrowthObservationsTable
{
    public static function configure(Table $table): Table
    {
        return WorkflowTableComponents::configureStandardTable($table, [
            'columns' => [
                GrowthObservationTableControls::treeColumn(),
                GrowthObservationTableControls::dateColumn(),
                GrowthObservationTableControls::heightColumn(),
                GrowthObservationTableControls::diameterColumn(),
                GrowthObservationTableControls::conditionColumn(),
                WorkflowTableComponents::reviewStatusColumn(
                    description: fn (GrowthObservation $record): ?string => match ($record->status) {
                        'returned' => $record->review_note ? 'Perlu perbaikan: '.Str::limit($record->review_note, 35) : 'Perlu perbaikan',
                        'verified' => 'Disetujui'.($record->verifier ? ' oleh '.$record->verifier->name : ''),
                        'submitted' => 'Menunggu verifikasi pengelola',
                        default => null,
                    },
                ),
            ],
            'filters' => [
                GrowthObservationTableControls::treeFilter(),
                GrowthObservationTableControls::conditionFilter(),
                CareReviewStatus::filter(),
            ],
            'actions' => [
                WorkflowTableComponents::viewAction(
                    modalHeading: 'Detail Pengamatan Pertumbuhan',
                    form: [
                        WorkflowTableComponents::treeInfoField(),
                        ...ManagerGrowthObservationsTable::measurementInfoFields(),
                        WorkflowTableComponents::statusInfoField(),
                        WorkflowTableComponents::photoDownloadField('growth-observations.photo'),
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
                    ],
                ),
            ],
            'searchPlaceholder' => 'Cari pohon...',
            'emptyHeading' => 'Belum ada pengamatan pertumbuhan',
            'emptyDescription' => 'Catat pengukuran tinggi, diameter batang, dan kondisi fisik pohon secara berkala.',
            'emptyIcon' => 'heroicon-o-arrow-trending-up',
            'defaultSortColumn' => 'observed_on',
        ]);
    }
}
