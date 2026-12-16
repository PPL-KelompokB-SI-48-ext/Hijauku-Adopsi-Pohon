<?php

namespace App\Providers\Filament\Concerns;

use App\Http\Middleware\RedirectToSharedLogin;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

trait ConfiguresHijaukuPanel
{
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
