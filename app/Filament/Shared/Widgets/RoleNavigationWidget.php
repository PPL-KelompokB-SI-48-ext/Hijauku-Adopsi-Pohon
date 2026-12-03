<?php

namespace App\Filament\Shared\Widgets;

use App\Models\User;
use Filament\Widgets\Widget;

class RoleNavigationWidget extends Widget
{
    protected string $view = 'filament.shared.widgets.role-navigation';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -2;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active;
    }

    protected function getViewData(): array
    {
        $user = auth()->user();

        $items = match (true) {
            $user instanceof User && $user->isManager() => [
                ['Program Penghijauan', 'Kelola tujuan dan periode program.', '/app/programs'],
                ['Lokasi Tanam', 'Kelola lokasi penanaman.', '/app/sites'],
                ['Petak Tanam', 'Pantau kapasitas petak.', '/app/plots'],
            ],
            $user instanceof User && $user->isFieldStaff() => [
                ['Inventaris Pohon', 'Lihat dan catat pohon di lapangan.', '/petugas/trees'],
                ['Kelompok Penanaman', 'Catat pelaksanaan penanaman.', '/petugas/planting-batches'],
                ['Realisasi Perawatan', 'Lihat catatan perawatan Anda.', '/petugas/care-records'],
            ],
            $user instanceof User && $user->isCitizen() => [
                ['Kegiatan Tersedia', 'Lihat kegiatan yang masih tersedia.', '/warga/activities'],
                ['Pendaftaran Saya', 'Pantau pendaftaran kegiatan Anda.', '/warga/registrations'],
                ['Adopsi Saya', 'Pantau permohonan dan kesepakatan Anda.', '/warga/adopsi-saya'],
            ],
            default => [],
        };

        return ['items' => $items];
    }
}
