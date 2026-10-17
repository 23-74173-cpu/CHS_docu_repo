<?php

namespace App\Providers;

use App\Services\PortalIndicators;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One indicator computation per request, shared by the topbar and the
        // portal layout composers.
        $this->app->singleton(PortalIndicators::class);
        $this->app->singleton(UncompromisedVerifier::class, function ($app): NotPwnedVerifier {
            return new NotPwnedVerifier(
                $app->make(HttpFactory::class),
                (int) config('app.password_breach_check_timeout', 5),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Topbar: committee share alerts and the unread notification bell.
        // Both are scoped to the signed-in user; see PortalIndicators.
        View::composer('components.topbar', function ($view) {
            $indicators = app(PortalIndicators::class)->for(Auth::user());

            $view->with('shareAlerts', $indicators['shareAlerts'])
                ->with('bellNotifications', $indicators['bellNotifications'])
                ->with('bellUnreadCount', $indicators['bellUnreadCount']);
        });

        // Sidebar badge: pending incoming requests for the user's committee
        // (all pending rows for admins).
        View::composer(['layouts.member', 'layouts.admin'], function ($view) {
            $view->with(
                'pendingRequests',
                app(PortalIndicators::class)->for(Auth::user())['pendingRequests'],
            );
        });

        // Safety net: public email domains must never gate production sign-in.
        // The default stays school-only; this only fires if someone adds a
        // public domain via GOOGLE_ALLOWED_DOMAINS in production.
        if (app()->environment('production')) {
            $public = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com'];
            $leaked = array_intersect(
                array_map('strtolower', config('auth-google.allowed_domains', [])),
                $public
            );
            if ($leaked !== []) {
                Log::warning('Google sign-in allows public email domains in production: '.implode(', ', $leaked));
            }
        }
    }
}
