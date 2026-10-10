<?php

namespace App\Providers;

use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Services\UimContent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Bell alerts: latest documents shared with the member's committee.
        // Scoped to visible shares only; admins and unassigned members get none.
        View::composer('components.topbar', function ($view) {
            $alerts = collect();
            $user = Auth::user();
            if ($user && $user->isMember() && UimContent::isKnownCommitteeKey($user->committee_key)) {
                $alerts = DocumentShare::with('document')
                    ->where('committee_key', $user->committee_key)
                    ->orderByDesc('created_at')
                    ->limit(5)
                    ->get();
            }
            $view->with('shareAlerts', $alerts);
        });

        // Sidebar badge: pending incoming requests for the user's
        // committee (all pending rows for admins).
        View::composer(['layouts.member', 'layouts.admin'], function ($view) {
            $count = 0;
            $user = Auth::user();
            if ($user && $user->isAdmin()) {
                $count = DocumentRequest::pending()->count();
            } elseif ($user && $user->isMember() && UimContent::isKnownCommitteeKey($user->committee_key)) {
                $count = DocumentRequest::pending()
                    ->where('to_committee_key', $user->committee_key)
                    ->count();
            }
            $view->with('pendingRequests', $count);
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
