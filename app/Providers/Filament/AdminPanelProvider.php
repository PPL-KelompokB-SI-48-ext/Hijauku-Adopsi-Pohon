<?php

namespace App\Providers\Filament;

use App\Providers\Filament\Concerns\ConfiguresHijaukuPanel;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    use ConfiguresHijaukuPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureRolePanel($panel->default(), 'Pengelola', 'app', 'Manager');
    }
}
