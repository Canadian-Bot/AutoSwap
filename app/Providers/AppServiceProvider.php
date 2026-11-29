<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('admin', fn (User $user) => (bool) $user->is_admin);
        Gate::define('manage-admins', fn (User $user) => $user->canManageAdmins());
        Gate::policy(\App\Models\Car::class, \App\Policies\CarPolicy::class);
        Gate::policy(\App\Models\Message::class, \App\Policies\MessagePolicy::class);
        Gate::policy(\App\Models\Offer::class, \App\Policies\OfferPolicy::class);

        // Admin › Site settings override the config/autoswap.php defaults (cached; no query per request).
        \App\Support\SiteSettings::apply();
    }
}
