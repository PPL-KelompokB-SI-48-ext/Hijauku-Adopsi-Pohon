<?php

namespace App\Filament\FieldStaff\Resources\CareRecords\Tables;

use App\Actions\CareRecords\ResubmitCareRecord;
use App\Filament\Manager\Resources\CareRecords\Tables\CareRecordsTable as ManagerCareRecordsTable;
use App\Filament\Shared\Tables\WorkflowTableComponents;
use App\Models\CareRecord;
use App\Models\FieldAssignment;
use App\Models\Tree;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class CareRecordsTable
{
    public static function configure(Table $table): Table
    {
        return WorkflowTableComponents::configureStandardTable($table, [
            'columns' => self::columns(),
            'filters' => self::filters(),
            'actions' => [
                self::viewAction(),
                self::resubmitAction(),
            ],
            'searchPlaceholder' => 'Cari pohon atau tindakan...',
            'emptyHeading' => 'Belum ada realisasi perawatan',
            'emptyDescription' => 'Catat tindakan perawatan yang sudah Anda laksanakan di lapangan.',
            'emptyIcon' => 'heroicon-o-clipboard-document-check',
            'defaultSortColumn' => 'performed_on',
        ]);
    }

    /**
     * @return array<int, TextColumn>
     */
    private static function columns(): array
    {
        return [
            WorkflowTableComponents::treeColumn(),

            TextColumn::make('performed_on')
                ->label('Tanggal Pelaksanaan')
                ->date('d M Y')
                ->sortable(),

            TextColumn::make('action')
                ->label('Tindakan (Ringkas)')
                ->limit(60)
                ->searchable()
                ->wrap(),

            TextColumn::make('plan.planned_on')
                ->label('Berdasarkan Rencana')
                ->date('d M Y')
                ->placeholder('-(Langsung/tanpa rencana)')
                ->badge()
                ->color('info'),

            WorkflowTableComponents::reviewStatusColumn(
                description: fn (CareRecord $record): ?string => match ($record->status) {
                    'returned' => $record->review_note ? '⚠️ Perlu perbaikan: '.Str::limit($record->review_note, 35) : 'Perlu perbaikan',
                    'verified' => 'Disetujui'.($record->verifier ? ' oleh '.$record->verifier->name : ''),
                    'submitted' => 'Menunggu verifikasi pengelola',
                    default => null,
                },
            ),
        ];
    }

    /**
     * @return array<int, SelectFilter>
     */
    private static function filters(): array
    {
        return [
            WorkflowTableComponents::treeFilter(function (): array {
                $user = auth()->user();
                if (! $user) {
                    return [];
                }

                $assignedTreeIds = FieldAssignment::query()
                    ->where('assignee_id', $user->getKey())
                    ->pluck('tree_id')
                    ->unique()
                    ->all();

                return Tree::query()
                    ->whereIn('id', $assignedTreeIds)
                    ->with('species')
                    ->get()
                    ->mapWithKeys(fn (Tree $tree) => [
                        $tree->id => $tree->code.($tree->species ? ' ('.$tree->species->name.')' : ''),
                    ])
                    ->all();
            }),
            WorkflowTableComponents::reviewStatusFilter(),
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
            ->modalHeading('Detail Realisasi Perawatan')
            ->form([
                Placeholder::make('status_banner')
                    ->label('')
                    ->columnSpanFull()
                    ->content(fn (CareRecord $record): HtmlString => self::renderStatusBanner($record)),
                WorkflowTableComponents::treeInfoField(),
                ...ManagerCareRecordsTable::sharedDetailFields(),
                WorkflowTableComponents::statusInfoField(),
                WorkflowTableComponents::verifierInfoField(),
                Textarea::make('review_note')
                    ->label('Catatan Evaluasi / Alasan Pengembalian dari Pengelola')
                    ->rows(3)
                    ->disabled()
                    ->columnSpanFull()
                    ->visible(fn (CareRecord $record): bool => ! empty($record->review_note)),
                Placeholder::make('audit_trail')
                    ->label('Riwayat Audit & Verifikasi')
                    ->columnSpanFull()
                    ->content(fn (CareRecord $record): HtmlString => WorkflowTableComponents::renderAuditSummary($record, includeChanges: false)),
            ]);
    }

    private static function renderStatusBanner(CareRecord $record): HtmlString
    {
        return match ($record->status) {
            'returned' => new HtmlString(
                '<div class="p-3 bg-red-50 border border-red-200 rounded-lg text-red-800 text-xs">
                    <div class="font-bold flex items-center gap-1.5 mb-1">
                        <span>⚠️ Laporan Dikembalikan untuk Perbaikan</span>
                    </div>
                    <div><strong>Catatan Pengelola:</strong> '.e($record->review_note ?? 'Perlu perbaikan data/bukti tindakan.').'</div>
                    <div class="mt-1 text-red-600">Silakan gunakan tombol <strong>Perbaiki & Ajukan Ulang</strong> pada tabel untuk mengirimkan perbaikan.</div>
                </div>'
            ),
            'verified' => new HtmlString(
                '<div class="p-3 bg-green-50 border border-green-200 rounded-lg text-green-800 text-xs">
                    <div class="font-bold flex items-center gap-1.5">
                        <span>✓ Laporan Terverifikasi</span>
                    </div>
                    <div class="text-green-700 mt-0.5">Diverifikasi oleh '.e($record->verifier?->name ?? 'Pengelola').' pada '.e($record->verified_at?->format('d M Y H:i') ?? '-').'</div>
                </div>'
            ),
            'submitted' => new HtmlString(
                '<div class="p-3 bg-amber-50 border border-amber-200 rounded-lg text-amber-800 text-xs">
                    <div class="font-bold flex items-center gap-1.5">
                        <span>⏳ Laporan Sedang Ditinjau</span>
                    </div>
                    <div class="text-amber-700 mt-0.5">Laporan telah diajukan dan sedang menunggu proses verifikasi oleh pengelola.</div>
                </div>'
            ),
            default => new HtmlString(''),
        };
    }

    private static function resubmitAction(): Action
    {
        return Action::make('resubmit')
            ->label('Perbaiki & Ajukan Ulang')
            ->icon(Heroicon::OutlinedArrowPath)
            ->button()
            ->color('warning')
            ->size('xs')
            ->visible(fn (CareRecord $record): bool => auth()->user()?->can('resubmit', $record) && $record->status === 'returned')
            ->modalHeading('Perbaiki & Ajukan Ulang Laporan')
            ->modalDescription('Perbaiki rincian tindakan atau perbarui foto sesuai catatan evaluasi pengelola di bawah.')
            ->modalSubmitActionLabel('Ajukan Ulang Laporan')
            ->form([
                Placeholder::make('review_note_info')
                    ->label('Catatan Evaluasi dari Pengelola')
                    ->columnSpanFull()
                    ->content(fn (CareRecord $record): HtmlString => new HtmlString(
                        '<div class="p-3 bg-red-50 border border-red-200 rounded-lg text-red-800 text-xs">
                            <div class="font-bold mb-1">Catatan Pengembalian:</div>
                            <div>'.e($record->review_note ?? '-').'</div>
                        </div>'
                    )),
                DatePicker::make('performed_on')
                    ->label('Tanggal Pelaksanaan')
                    ->default(fn (CareRecord $record) => $record->performed_on?->format('Y-m-d'))
                    ->required(),
                FileUpload::make('photo')
                    ->label('Unggah Bukti Foto Baru (Opsional)')
                    ->disk('private')
                    ->directory('care-records/photos')
                    ->visibility('private')
                    ->preventFilePathTampering()
                    ->image()
                    ->maxSize(5120)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->helperText('Kosongkan jika tidak ada penggantian foto. Format JPG, PNG, atau WebP, maks 5 MB.'),
                Textarea::make('action')
                    ->label('Deskripsi Tindakan yang Telah Diperbaiki')
                    ->default(fn (CareRecord $record) => $record->action)
                    ->required()
                    ->minLength(3)
                    ->maxLength(1000)
                    ->rows(4)
                    ->columnSpanFull()
                    ->helperText('Perjelas tindakan atau hasil perbaikan yang telah Anda lakukan.'),
            ])
            ->action(function (CareRecord $record, array $data): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);

                app(ResubmitCareRecord::class)->handle($actor, $record, $data);

                Notification::make()
                    ->title('Laporan berhasil diperbaiki dan diajukan ulang ke pengelola.')
                    ->success()
                    ->send();
            });
    }
}
