<?php

namespace App\Providers\Filament;

use App\Filament\Shared\Widgets\RoleNavigationWidget;
use App\Providers\Filament\Concerns\ConfiguresHijaukuPanel;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Widgets\AccountWidget;

class FieldStaffPanelProvider extends PanelProvider
{
    use ConfiguresHijaukuPanel;

    public function panel(Panel $panel): Panel
    {
        $panel = $this->configureHijaukuPanel($panel, 'Petugas Lapangan')
            ->id('petugas')
            ->path('petugas')
            ->login(null)
            ->databaseNotifications()
            ->discoverResources(in: app_path('Filament/FieldStaff/Resources'), for: 'App\\Filament\\FieldStaff\\Resources')
            ->discoverPages(in: app_path('Filament/FieldStaff/Pages'), for: 'App\\Filament\\FieldStaff\\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/FieldStaff/Widgets'), for: 'App\\Filament\\FieldStaff\\Widgets')
            ->widgets([AccountWidget::class, RoleNavigationWidget::class]);

        return $this->configureSharedPanelMiddleware($panel);
    }
}
