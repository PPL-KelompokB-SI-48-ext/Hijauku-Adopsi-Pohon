<?php

namespace App\Providers\Filament;

use App\Filament\Shared\Widgets\RoleNavigationWidget;
use App\Providers\Filament\Concerns\ConfiguresHijaukuPanel;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Widgets\AccountWidget;

class CitizenPanelProvider extends PanelProvider
{
    use ConfiguresHijaukuPanel;

    public function panel(Panel $panel): Panel
    {
        $panel = $this->configureHijaukuPanel($panel, 'Warga')
            ->id('warga')
            ->path('warga')
            ->login(null)
            ->discoverResources(in: app_path('Filament/Citizen/Resources'), for: 'App\\Filament\\Citizen\\Resources')
            ->discoverPages(in: app_path('Filament/Citizen/Pages'), for: 'App\\Filament\\Citizen\\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Citizen/Widgets'), for: 'App\\Filament\\Citizen\\Widgets')
            ->widgets([AccountWidget::class, RoleNavigationWidget::class]);

        return $this->configureSharedPanelMiddleware($panel);
    }
}
