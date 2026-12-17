<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        // Akun atau perusahaan yang dinonaktifkan langsung kehilangan akses, walaupun masih login.
        Gate::before(fn ($user) => $user->is_active === false || $user->company?->is_active === false ? false : null);
        Gate::define('manage-company', fn ($user) => $user->isHr() || $user->isSuperAdmin());
        Gate::define('superadmin', fn ($user) => $user->isSuperAdmin());

        app()->setLocale('id');
        Paginator::defaultView('partials.paging');
    }
}
