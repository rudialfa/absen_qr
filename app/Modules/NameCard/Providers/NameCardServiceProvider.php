<?php

namespace App\Modules\NameCard\Providers;

use App\Modules\NameCard\Contracts\CardData;
use App\Modules\NameCard\Services\EloquentCardData;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class NameCardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CardData::class, EloquentCardData::class);
    }

    public function boot(): void
    {
        Gate::define('manage-name-card', fn ($user) => in_array(
            $user->getAttribute(config('namecard.user_role_key')),
            [...config('namecard.allowed_roles'), ...config('namecard.super_admin_roles')],
            true,
        ));

        Gate::define('manage-card-templates', fn ($user) => in_array(
            $user->getAttribute(config('namecard.user_role_key')),
            config('namecard.super_admin_roles'),
            true,
        ));

        $this->loadViewsFrom(__DIR__.'/../views', 'namecard');

        Route::middleware(config('namecard.middleware'))
            ->prefix(config('namecard.prefix'))
            ->name('namecard.')
            ->group(__DIR__.'/../routes/web.php');

        Route::middleware(config('namecard.admin_middleware'))
            ->prefix(config('namecard.admin_prefix'))
            ->name('namecard.admin.')
            ->group(__DIR__.'/../routes/admin.php');
    }
}
