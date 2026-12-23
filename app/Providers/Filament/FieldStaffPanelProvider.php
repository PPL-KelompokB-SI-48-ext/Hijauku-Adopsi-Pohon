<?php

namespace App\Providers\Filament;

use App\Providers\Filament\Concerns\ConfiguresHijaukuPanel;
use Filament\Panel;
use Filament\PanelProvider;

class FieldStaffPanelProvider extends PanelProvider
{
    use ConfiguresHijaukuPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureRolePanel($panel->databaseNotifications(), 'Petugas Lapangan', 'petugas', 'FieldStaff');
    }
}
