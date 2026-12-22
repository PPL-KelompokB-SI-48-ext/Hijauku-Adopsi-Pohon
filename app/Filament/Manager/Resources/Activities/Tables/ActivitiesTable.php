<?php

namespace App\Filament\Manager\Resources\Activities\Tables;

use App\Actions\Activities\CancelActivity;
use App\Actions\Activities\CloseActivity;
use App\Actions\Activities\OpenActivity;
use App\Actions\Activities\UpdateActivity;
use App\Actions\Activities\UpdateActivityQuota;
use App\Filament\Manager\Resources\Activities\Schemas\ActivityForm;
use App\Filament\Manager\Resources\FieldAssignments\FieldAssignmentResource;
use App\Filament\Manager\Resources\Registrations\RegistrationResource;
use App\Filament\Shared\Actions\RecordActions;
use App\Filament\Shared\Actions\ResetTableControls;
use App\Filament\Shared\Tables\ActivityTableControls;
use App\Models\Activity;
use Filament\Actions\ActionGroup;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->filters([
                ActivityTableControls::statusFilter(),
                ActivityTableControls::kindFilter(),
            ], layout: FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->searchPlaceholder('Cari kegiatan...')
            ->headerActions([ResetTableControls::make()])
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([self::activityActions()])
            ->defaultPaginationPageOption(20)
            ->paginationPageOptions([20, 50])
            ->emptyStateHeading('Belum ada kegiatan lapangan')
            ->emptyStateDescription('Tambahkan kegiatan lapangan baru untuk mulai menjadwalkan aksi di lokasi.')
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->defaultSort('starts_at');
    }

    /**
     * @return array<TextColumn>
     */
    private static function columns(): array
    {
        return [
            TextColumn::make('title')
                ->label('Judul Kegiatan')
                ->searchable()
                ->sortable()
                ->wrap(),
            ActivityTableControls::kindColumn(),
            TextColumn::make('site.name')
                ->label('Lokasi')
                ->searchable()
                ->sortable(),
            ActivityTableControls::scheduleColumn(),
            TextColumn::make('quota')
                ->label('Kuota Peserta')
                ->state(fn (Activity $record): string => $record->quota ? "{$record->quota} Peserta" : 'Tanpa kuota'),
            ActivityTableControls::statusColumn(),
        ];
    }

    private static function activityActions(): ActionGroup
    {
        $lifecycleDefinitions = [
            'open' => [
                'label' => 'Buka Kegiatan',
                'icon' => 'heroicon-o-lock-open',
                'color' => 'success',
                'visible' => fn (Activity $record): bool => auth()->user()?->can('open', $record) ?? false,
                'heading' => 'Buka Pendaftaran Kegiatan',
                'description' => 'Ubah status kegiatan menjadi Terbuka agar pendaftaran dapat diakses oleh warga.',
                'submitLabel' => 'Buka Kegiatan',
                'form' => fn (Activity $record): array => ActivityTableControls::quotaFormComponents(
                    $record,
                    'Batas kuota peserta',
                    'Tentukan batas kuota peserta. Kosongkan jika tanpa batasan kuota.',
                ),
                'actionClass' => OpenActivity::class,
                'notificationTitle' => 'Kegiatan berhasil dibuka.',
            ],
            'updateQuota' => [
                'label' => 'Ubah Kuota',
                'icon' => 'heroicon-o-adjustments-horizontal',
                'color' => 'gray',
                'visible' => fn (Activity $record): bool => $record->status === 'open'
                    && (auth()->user()?->can('updateQuota', $record) ?? false),
                'heading' => 'Ubah Kuota Peserta',
                'description' => 'Sesuaikan batas kuota peserta untuk kegiatan yang sedang dibuka ini.',
                'submitLabel' => 'Simpan Kuota',
                'form' => fn (Activity $record): array => ActivityTableControls::quotaFormComponents(
                    $record,
                    'Kuota peserta',
                    'Isi bilangan positif atau kosongkan jika tanpa batas kuota.',
                ),
                'actionClass' => UpdateActivityQuota::class,
                'notificationTitle' => 'Kuota kegiatan berhasil diperbarui.',
            ],
            'close' => [
                'label' => 'Tutup Kegiatan',
                'icon' => 'heroicon-o-check-circle',
                'color' => 'info',
                'visible' => fn (Activity $record): bool => auth()->user()?->can('close', $record) ?? false,
                'heading' => 'Tutup Kegiatan Lapangan',
                'description' => 'Ubah status kegiatan menjadi Selesai. Masukkan catatan atau alasan penutupan kegiatan.',
                'submitLabel' => 'Tutup Kegiatan',
                'form' => [
                    ActivityTableControls::reasonTextarea(
                        'Catatan / alasan penutupan kegiatan',
                        'Contoh: Kegiatan penanaman pohon telah selesai terlaksana dengan lancar.',
                        'Tercatat dalam log riwayat kegiatan.',
                        'Catatan/alasan penutupan kegiatan',
                    ),
                ],
                'actionClass' => CloseActivity::class,
                'notificationTitle' => 'Kegiatan berhasil ditutup dan ditandai selesai.',
            ],
            'cancel' => [
                'label' => 'Batalkan Kegiatan',
                'icon' => 'heroicon-o-x-circle',
                'color' => 'danger',
                'visible' => fn (Activity $record): bool => config('hijauku.activity_cancellation_enabled', false)
                    && (auth()->user()?->can('cancel', $record) ?? false),
                'heading' => 'Batalkan Kegiatan Lapangan',
                'description' => 'Pendaftar aktif dan penugasan yang belum selesai ikut dibatalkan. Kehadiran, tugas selesai, dan riwayat tetap tersimpan. Masukkan alasan pembatalan.',
                'submitLabel' => 'Batalkan Kegiatan',
                'form' => [
                    ActivityTableControls::reasonTextarea(
                        'Alasan pembatalan kegiatan',
                        'Contoh: Kegiatan dibatalkan karena kendala cuaca buruk dan banjir di lokasi.',
                        'Wajib diisi dan tercatat dalam log riwayat kegiatan.',
                        'Alasan pembatalan kegiatan',
                    ),
                ],
                'actionClass' => CancelActivity::class,
                'notificationTitle' => 'Kegiatan lapangan telah dibatalkan.',
                'dangerNotification' => true,
            ],
        ];

        $actions = [
            RecordActions::edit('Edit draf', 'Edit draf kegiatan', UpdateActivity::class)
                ->mutateRecordDataUsing(fn (array $data, Activity $record) => array_replace($data, [
                    'starts_at' => $record->starts_at?->toDateTimeString(),
                    'ends_at' => $record->ends_at?->toDateTimeString(),
                ]))
                ->schema([Grid::make(2)->schema([...ActivityForm::fields(), RecordActions::reason()])]),
        ];

        foreach ($lifecycleDefinitions as $name => $config) {
            $actions[] = ActivityTableControls::lifecycleAction($name, $config);
        }

        $actions[] = ActivityTableControls::filteredResourceAction(
            'attendance',
            'Kehadiran Peserta',
            'heroicon-o-clipboard-document-check',
            'info',
            RegistrationResource::class,
        );
        $actions[] = ActivityTableControls::filteredResourceAction(
            'assignments',
            'Penugasan Petugas',
            'heroicon-o-clipboard-document-list',
            'warning',
            FieldAssignmentResource::class,
        );

        return ActionGroup::make($actions)
            ->icon('heroicon-m-ellipsis-horizontal')
            ->tooltip('Aksi Kegiatan');
    }
}
