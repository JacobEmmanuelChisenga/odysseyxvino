<?php

namespace App\Providers\Filament\Concerns;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\StaffLogin;
use App\Filament\Pages\StaffProfile;
use App\Filament\Pages\StaffSettings;
use App\Support\StaffNavigation;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use App\Http\Middleware\RegenerateSessionOnLoginPage;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Support\Facades\Blade;

trait ConfiguresStaffPanel
{
    protected function configureStaffPanel(Panel $panel, string $panelId): Panel
    {
        $config = config("staff.panels.{$panelId}", []);

        $brandLabel = $config['brand'] ?? 'Staff';
        $brandName = $brandLabel === 'Odyssey X Vino'
            ? 'Odyssey X Vino'
            : "Odyssey X Vino · {$brandLabel}";

        $panel = $panel
            ->id($panelId)
            ->path($config['path'] ?? $panelId)
            ->login(StaffLogin::class)
            ->brandName($brandName)
            ->brandLogo(asset('images/odyssey-x-vino-logo.png'))
            ->darkModeBrandLogo(asset('images/odyssey-x-vino-logo.png'))
            ->brandLogoHeight('3.5rem')
            ->favicon(asset('images/odyssey-x-vino-logo.png'))
            ->colors([
                'danger' => Color::Rose,
                'gray' => Color::Zinc,
                'info' => Color::Sky,
                'primary' => Color::hex('#9B011D'),
                'success' => Color::Emerald,
                'warning' => Color::Amber,
            ])
            ->font('Outfit')
            ->viteTheme('resources/css/filament/odyssey-theme.css')
            ->homeUrl(fn (): string => Filament::getUrl())
            ->breadcrumbs(true)
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): string => Blade::render('@include(\'filament.hooks.staff-login-styles\')'),
            )
            ->renderHook(
                PanelsRenderHook::PAGE_START,
                fn (): string => view('filament.hooks.staff-home-nav', StaffNavigation::homeNavContext())->render(),
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn (): string => StaffNavigation::isStaffLoginPage()
                    ? view('filament.hooks.staff-home-nav', StaffNavigation::portalHomeContext())->render()
                    : '',
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => StaffNavigation::isStaffLoginPage()
                    ? view('filament.hooks.staff-login-footer', ['homeUrl' => StaffNavigation::portalHomeUrl()])->render()
                    : '',
            )
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::Full);

        $pages = $this->isLoginEntryPanel()
            ? []
            : array_values(array_unique([
                ...($this->includeSharedDashboard() ? [Dashboard::class] : []),
                StaffProfile::class,
                StaffSettings::class,
                ...$this->panelPages(),
            ]));

        if ($pages !== []) {
            $panel->pages($pages);
        }

        $panel = $panel
            ->widgets($this->panelWidgets())
            ->navigationGroups($this->navigationGroups())
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                RegenerateSessionOnLoginPage::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);

        $resources = $this->panelResources();
        if ($resources !== []) {
            $panel->resources($resources);
        }

        return $panel;
    }

    protected function includeSharedDashboard(): bool
    {
        return true;
    }

    protected function isLoginEntryPanel(): bool
    {
        return false;
    }

    /**
     * @return list<string>
     */
    protected function navigationGroups(): array
    {
        return [
            'Sales',
            'Catalog',
            'Experiences',
            'Operations',
            'People',
            'Engagement',
            'System',
            'Settings',
        ];
    }

    /**
     * @return list<class-string>
     */
    protected function panelResources(): array
    {
        return [];
    }

    /**
     * @return list<class-string>
     */
    protected function panelPages(): array
    {
        return [];
    }

    /**
     * @return list<class-string>
     */
    protected function panelWidgets(): array
    {
        return [];
    }
}
