<?php

namespace App\Providers\Filament;

use Filament\Panel;
use Filament\PanelProvider;
use Filament\Pages;
use Filament\Widgets;

use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;
use Filament\Http\Middleware\DispatchServingFilamentEvent;

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;

use Filament\Support\Facades\FilamentView;

class AdminPanelProvider extends PanelProvider
{
	public function boot(): void
	{
		FilamentView::registerRenderHook(
			'panels::body.end',
			fn () => view('filament.footer')
		);
	}
    public function panel(Panel $panel): Panel
    {
        // ✅ REGISTER CKEDITOR AS A FILAMENT ASSET (CORRECT PLACE)
      


        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('web')
            ->login()

            // Branding
            ->brandLogo(asset('assets/img/BlindsMarket_BackOffice_Logo01.png'))
            ->brandLogoHeight('3rem')

            ->colors([
                'primary' => '#1f2937',
            ])

            // Discovery
            ->discoverResources(
                in: app_path('Filament/Resources'),
                for: 'App\\Filament\\Resources'
            )
            ->discoverPages(
                in: app_path('Filament/Pages'),
                for: 'App\\Filament\\Pages'
            )
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(
                in: app_path('Filament/Widgets'),
                for: 'App\\Filament\\Widgets'
            )
            ->widgets([
                Widgets\AccountWidget::class,
            ])

            ->favicon(asset('assets/img/BackOffice_Favicon01.png'))

            // Middleware
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])

            ->authMiddleware([
                FilamentAuthenticate::class,
            ]);
    }
}
