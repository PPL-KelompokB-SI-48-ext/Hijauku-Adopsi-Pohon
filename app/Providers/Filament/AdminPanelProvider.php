<?php

namespace App\Providers\Filament;

use App\Filament\Shared\Widgets\RoleNavigationWidget;
use App\Providers\Filament\Concerns\ConfiguresHijaukuPanel;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Widgets\AccountWidget;

class AdminPanelProvider extends PanelProvider
{
    use ConfiguresHijaukuPanel;

    public function panel(Panel $panel): Panel
    {
        $panel = $this->configureHijaukuPanel($panel, 'Pengelola')
            ->default()
            ->id('app')
            ->path('app')
            ->login(null)
            ->discoverResources(in: app_path('Filament/Manager/Resources'), for: 'App\Filament\Manager\Resources')
            ->discoverPages(in: app_path('Filament/Manager/Pages'), for: 'App\Filament\Manager\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Manager/Widgets'), for: 'App\Filament\Manager\Widgets')
            ->widgets([
                AccountWidget::class,
                RoleNavigationWidget::class,
            ]);

        return $this->configureSharedPanelMiddleware($panel);
    }
}
