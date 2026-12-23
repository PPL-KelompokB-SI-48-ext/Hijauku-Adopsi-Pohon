<?php

namespace App\Filament\Manager\Resources\CareRecords\Tables;

use App\Actions\CareRecords\CorrectCareRecord;
use App\Actions\CareRecords\ReturnCareRecord;
use App\Actions\CareRecords\VerifyCareRecord;
use App\Filament\Shared\Tables\CareReviewStatus;
use App\Filament\Shared\Tables\WorkflowTableComponents;
use App\Models\CareRecord;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class CareRecordsTable
{
    public static function configure(Table $table): Table
    {
        return WorkflowTableComponents::configureStandardTable($table, [
            'columns' => self::columns(),
            'filters' => self::filters(),
            'actions' => self::recordActions(),
            'searchPlaceholder' => 'Cari pohon atau pelaksana...',
            'emptyHeading' => 'Belum ada realisasi perawatan',
            'emptyDescription' => 'Bukti perawatan pohon yang dicatat oleh petugas akan muncul di sini untuk diverifikasi.',
            'emptyIcon' => 'heroicon-o-clipboard-document-check',
            'defaultSortColumn' => 'performed_on',
        ]);
    }

    /** @return list<TextColumn> */
    private static function columns(): array
    {
        return [
            WorkflowTableComponents::treeColumn(),

            TextColumn::make('performer.name')
                ->label('Pelaksana')
                ->description('Petugas Lapangan')
                ->searchable()
                ->sortable(),

            TextColumn::make('performed_on')
                ->label('Tanggal Pelaksanaan')
                ->date('d M Y')
                ->sortable(),

            TextColumn::make('action')
                ->label('Tindakan (Ringkas)')
                ->limit(60)
                ->wrap()
                ->description(fn (CareRecord $record): ?string => $record->photo_path ? '📷 Ada bukti foto' : null),

            CareReviewStatus::column(),
        ];
    }

    /** @return list<SelectFilter> */
    private static function filters(): array
    {
        return [
            WorkflowTableComponents::treeFilter(),
            CareReviewStatus::filter(),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function sharedDetailFields(): array
    {
        return [
            DatePicker::make('performed_on')
                ->label('Tanggal Pelaksanaan')
                ->disabled(),
            TextInput::make('plan_info')
                ->label('Rujukan Rencana Perawatan')
                ->formatStateUsing(fn (CareRecord $record): string => $record->plan
                    ? ($record->plan->planned_on?->format('d M Y') ?? '-').' - '.$record->plan->action
                    : 'Tanpa rencana (Perawatan langsung)')
                ->disabled(),
            Textarea::make('action')
                ->label('Tindakan yang Dilaksanakan')
                ->rows(3)
                ->disabled()
                ->columnSpanFull(),
            Placeholder::make('photo_preview')
                ->label('Bukti Foto')
                ->content(fn (CareRecord $record): HtmlString => new HtmlString(
                    '<img src="'.e(route('care-records.photo', ['record' => $record, 'preview' => 1])).'" alt="Foto bukti perawatan" style="max-width:100%;max-height:18rem;object-fit:contain">',
                ))
                ->columnSpanFull()
                ->visible(fn (CareRecord $record): bool => ! empty($record->photo_path)),
        ];
    }

    /** @return list<Action> */
    private static function recordActions(): array
    {
        return [
            self::viewAction(),
            WorkflowTableComponents::verifyAction([
                'modalHeading' => 'Verifikasi Realisasi Perawatan',
                'modalDescription' => 'Apakah Anda yakin hasil pelaksanaan perawatan pohon ini sudah sesuai dan dapat diverifikasi?',
                'actionClass' => VerifyCareRecord::class,
                'successTitle' => 'Realisasi perawatan berhasil diverifikasi.',
            ]),
            WorkflowTableComponents::returnAction([
                'modalHeading' => 'Kembalikan Realisasi Perawatan',
                'modalDescription' => 'Tuliskan catatan alasan pengembalian/penolakan agar petugas dapat membaca dan memperbaiki laporan.',
                'reasonLabel' => 'Alasan Penolakan / Catatan Perbaikan',
                'placeholder' => 'Contoh: Foto dokumentasi kurang jelas, harap lampirkan foto dari sudut yang memperlihatkan kondisi pangkal pohon...',
                'helperText' => 'Alasan wajib diisi dan akan dapat dibaca langsung oleh petugas di panel tugasnya.',
                'allowedStatuses' => ['submitted', 'verified'],
                'actionClass' => ReturnCareRecord::class,
                'warningTitle' => 'Realisasi perawatan dikembalikan kepada petugas.',
            ]),
            self::correctAction(),
        ];
    }

    private static function viewAction(): ViewAction
    {
        return WorkflowTableComponents::viewAction(
            modalHeading: 'Detail Realisasi Perawatan',
            form: [
                WorkflowTableComponents::treeInfoField(),
                TextInput::make('performer_info')
                    ->label('Pelaksana')
                    ->formatStateUsing(fn (CareRecord $record): string => ($record->performer?->name ?? '-').' (Petugas Lapangan)')
                    ->disabled(),
                ...self::sharedDetailFields(),
                WorkflowTableComponents::photoDownloadField('care-records.photo'),
                WorkflowTableComponents::statusInfoField('Status Saat Ini'),
                WorkflowTableComponents::verifierInfoField(),
                Textarea::make('review_note')
                    ->label('Catatan Evaluasi / Alasan Pengembalian')
                    ->rows(3)
                    ->disabled()
                    ->columnSpanFull()
                    ->visible(fn (CareRecord $record): bool => ! empty($record->review_note)),
                Placeholder::make('audit_trail')
                    ->label('Riwayat Audit & Verifikasi')
                    ->columnSpanFull()
                    ->content(fn (CareRecord $record): HtmlString => WorkflowTableComponents::renderAuditSummary($record)),
            ],
        );
    }

    private static function correctAction(): Action
    {
        return WorkflowTableComponents::correctAction([
            'modalHeading' => 'Koreksi Realisasi Perawatan Terverifikasi',
            'modalDescription' => 'Perubahan data terverifikasi wajib menyertakan alasan keputusan dan akan dicatat dalam riwayat audit.',
            'fields' => [
                DatePicker::make('performed_on')
                    ->label('Tanggal Pelaksanaan')
                    ->default(fn (CareRecord $record) => $record->performed_on?->format('Y-m-d'))
                    ->required(),
                Textarea::make('action')
                    ->label('Tindakan yang Dilaksanakan')
                    ->default(fn (CareRecord $record) => $record->action)
                    ->required()
                    ->minLength(3)
                    ->maxLength(1000)
                    ->rows(3),
            ],
            'reasonPlaceholder' => 'Contoh: Penyesuaian deskripsi volume pupuk sesuai bukti nota lapangan...',
            'actionClass' => CorrectCareRecord::class,
            'successTitle' => 'Data realisasi perawatan berhasil dikoreksi dengan keputusan tercatat.',
        ]);
    }
}
