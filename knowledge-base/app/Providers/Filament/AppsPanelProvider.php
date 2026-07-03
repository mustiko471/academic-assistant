<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Widgets\AiAssistantReadinessWidget;
use App\Models\User;
use DutchCodingCompany\FilamentSocialite\FilamentSocialitePlugin;
use DutchCodingCompany\FilamentSocialite\Models\SocialiteUser;
use DutchCodingCompany\FilamentSocialite\Provider;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AppsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('apps')
            ->path('apps')
            ->spa()
            ->login()
            ->passwordReset()
            ->profile(EditProfile::class, isSimple: false)
            ->favicon(asset('favicon.ico', true))
            ->brandName('Academic Assistant')
            // ->brandLogo(asset('filament.jpg', true))
            ->brandLogoHeight('6rem')
            ->defaultThemeMode(ThemeMode::Dark)
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Transaction'),
                NavigationGroup::make()
                    ->label('Master'),
                NavigationGroup::make()
                    ->label('Config'),
                NavigationGroup::make()
                    ->label('System Management'),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->renderHook(
                PanelsRenderHook::FOOTER, // or PanelsRenderHook::BODY_END for full-width footer
                fn() => view('filament.footer')
            )
            ->colors([
                'primary' => Color::Amber,
                'secondary' => Color::Gray,
                'success' => Color::Green,
                'warning' => Color::Yellow,
                'danger' => Color::Red,
                'info' => Color::Blue,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AiAssistantReadinessWidget::class,
                // AccountWidget::class,
                // FilamentInfoWidget::class,
            ])
            ->viteTheme('resources/css/filament/apps/theme.css')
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
                Authenticate::class,
            ])
            ->plugin(
                FilamentSocialitePlugin::make()
                    // (required) Add providers corresponding with providers in `config/services.php`. 
                    ->providers([
                        // Create a provider 'azure' corresponding to the Socialite driver with the same name.
                        Provider::make('microsoft-azure')
                            ->label('Microsoft Office 365')
                            ->icon('fab-microsoft')
                            ->color('info')
                            // ->color(Color::hex('#0078D4'))
                            ->outlined(false)
                            ->stateless(false)
                            ->scopes([
                                'openid',
                                'profile',
                                'email',
                                'offline_access',  // Ensures refresh token
                                'User.Read',
                            ])
                        // ->with(['...']),
                    ])
                    // (optional) Override the panel slug to be used in the oauth routes. Defaults to the panel ID.
                    // ->slug('admin')
                    // (optional) Enable/disable registration of new (socialite-) users.
                    ->registration(true)
                    // (optional) Enable/disable registration of new (socialite-) users using a callback.
                    // In this example, a login flow can only continue if there exists a user (Authenticatable) already.
                    // ->registration(fn(string $provider, SocialiteUserContract $oauthUser, ?Authenticatable $user) => (bool) $user)
                    // (optional) Change the associated model class.
                    ->userModelClass(User::class)
                    // (optional) Change the associated socialite class (see below).
                    ->socialiteUserModelClass(SocialiteUser::class)
                // ->domainAllowList(['localhost'])
                // ->createUserUsing(function (string $provider, SocialiteUserContract $oauthUser, FilamentSocialitePlugin $plugin) {
                //     return User::create([
                //         'name' => $oauthUser->getName(),
                //         'email' => $oauthUser->getEmail(),
                //         'password' => bcrypt('12345678'),
                //     ]);
                // })
                // ->resolveUserUsing(function (string $provider, SocialiteUserContract $oauthUser, FilamentSocialitePlugin $plugin) {
                //     // Logic to retrieve an existing user.
                // })
                // ->authorizeUserUsing(function (FilamentSocialitePlugin $plugin, SocialiteUserContract $oauthUser) {
                //     // Logic to authorize the user.
                //     return FilamentSocialitePlugin::checkDomainAllowList($plugin, $oauthUser);
                // })
            );
    }
}
