<?php

namespace App\Filament\FieldStaff\Resources\GrowthObservations\Tables;

use App\Filament\Manager\Resources\GrowthObservations\Tables\GrowthObservationsTable as ManagerGrowthObservationsTable;
use App\Filament\Shared\Tables\WorkflowTableComponents;
use App\Models\GrowthObservation;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class GrowthObservationsTable
{
    public static function configure(Table $table): Table
    {
        $view = WorkflowTableComponents::viewAction(
            modalHeading: 'Detail Pengamatan Pertumbuhan',
            form: self::viewForm(),
        );

        return WorkflowTableComponents::configureStandardTable($table, [
            'columns' => self::columns(),
            'filters' => self::filters(),
            'actions' => [$view],
            'searchPlaceholder' => 'Cari pohon...',
            'emptyHeading' => 'Belum ada pengamatan pertumbuhan',
            'emptyDescription' => 'Catat pengukuran tinggi, diameter batang, dan kondisi fisik pohon secara berkala.',
            'emptyIcon' => 'heroicon-o-arrow-trending-up',
            'defaultSortColumn' => 'observed_on',
        ]);
    }

    /**
     * @return array<int, mixed>
     */
    private static function viewForm(): array
    {
        $note = Textarea::make('review_note')
            ->label('Catatan Evaluasi Pengelola')
            ->rows(3)
            ->disabled()
            ->columnSpanFull()
            ->visible(fn (GrowthObservation $record): bool => ! empty($record->review_note));

        $audit = Placeholder::make('audit_trail')
            ->label('Riwayat Audit Pengamatan')
            ->columnSpanFull()
            ->content(fn (GrowthObservation $record): HtmlString => ManagerGrowthObservationsTable::renderAuditTrail($record));

        return [
            WorkflowTableComponents::treeInfoField(),
            ...ManagerGrowthObservationsTable::measurementInfoFields(),
            WorkflowTableComponents::statusInfoField(),
            WorkflowTableComponents::photoDownloadField('growth-observations.photo'),
            $note,
            $audit,
        ];
    }

    /**
     * @return array<int, TextColumn>
     */
    private static function columns(): array
    {
        return [
            WorkflowTableComponents::treeColumn(),
            ...ManagerGrowthObservationsTable::measurementColumns(),
            WorkflowTableComponents::reviewStatusColumn(
                description: fn (GrowthObservation $record): ?string => self::statusDescription($record),
            ),
        ];
    }

    private static function statusDescription(GrowthObservation $record): ?string
    {
        return match ($record->status) {
            'returned' => $record->review_note
                ? 'Perlu perbaikan: '.Str::limit($record->review_note, 35)
                : 'Perlu perbaikan',
            'verified' => 'Disetujui'.($record->verifier ? ' oleh '.$record->verifier->name : ''),
            'submitted' => 'Menunggu verifikasi pengelola',
            default => null,
        };
    }

    /**
     * @return array<int, SelectFilter>
     */
    private static function filters(): array
    {
        return [
            WorkflowTableComponents::treeFilter(),
            ManagerGrowthObservationsTable::conditionFilter(),
            WorkflowTableComponents::reviewStatusFilter(),
        ];
    }
}
