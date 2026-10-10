<?php

namespace App\Providers;

use App\Models\DocumentShare;
use App\Services\UimContent;
use Illuminate\Support\Facades\Auth;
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
    }
}
