<?php

namespace App\Providers\Filament\Concerns;

use App\Filament\Shared\Widgets\RoleNavigationWidget;
use App\Http\Middleware\RedirectToSharedLogin;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

trait ConfiguresHijaukuPanel
{
    protected function configureRolePanel(Panel $panel, string $label, string $id, string $directory): Panel
    {
        $path = app_path("Filament/{$directory}");
        $namespace = "App\\Filament\\{$directory}";

        $panel = $this->configureHijaukuPanel($panel, $label)
            ->id($id)
            ->path($id)
            ->login(null)
            ->discoverResources(in: "{$path}/Resources", for: "{$namespace}\\Resources")
            ->discoverPages(in: "{$path}/Pages", for: "{$namespace}\\Pages")
            ->pages([Dashboard::class])
            ->discoverWidgets(in: "{$path}/Widgets", for: "{$namespace}\\Widgets")
            ->widgets([AccountWidget::class, RoleNavigationWidget::class]);

        return $this->configureSharedPanelMiddleware($panel);
    }

    protected function configureHijaukuPanel(Panel $panel, string $roleLabel): Panel
    {
        return $panel
            ->brandName('Hijauku')
            ->brandLogo(asset('images/hijauku-logo.png'))
            ->favicon(asset('images/hijauku-icon.png'))
            ->brandLogoHeight('2.5rem')
            ->font(null)
            ->colors(['primary' => Color::hex('#15803D')])
            ->sidebarWidth('16rem')
            ->maxContentWidth(Width::Full)
            ->darkMode(false)
            ->viteTheme('resources/css/filament/theme.css')
            ->navigationGroups([
                $this->navigationGroup('Program & Lokasi'),
                $this->navigationGroup('Inventaris Pohon'),
                $this->navigationGroup('Kegiatan'),
                $this->navigationGroup('Adopsi'),
                $this->navigationGroup('Laporan Masalah'),
                $this->navigationGroup('Perawatan'),
            ])
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn () => view('filament.shared.navigation-heading'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn () => view('filament.shared.topbar-context', ['roleLabel' => $roleLabel]),
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn () => view('filament.shared.user-context', ['roleLabel' => $roleLabel]),
            );
    }

    protected function configureSharedPanelMiddleware(Panel $panel): Panel
    {
        return $panel
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                RedirectToSharedLogin::class,
            ]);
    }

    private function navigationGroup(string $label): NavigationGroup
    {
        return NavigationGroup::make($label);
    }
}
