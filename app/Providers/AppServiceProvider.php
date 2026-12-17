<?php

namespace App\Providers;

use App\Support\ApiResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Throwable;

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

        // API: /api/v1, dengan bentuk jawaban yang seragam termasuk saat error.
        RateLimiter::for('device', fn (Request $r) => Limit::perMinute(120)->by($r->bearerToken() ? hash('sha256', $r->bearerToken()) : $r->ip()));
        RateLimiter::for('api-login', fn (Request $r) => Limit::perMinute(6)->by(Str::lower((string) $r->input('email', '')).'|'.$r->ip()));
        if (! $this->app->routesAreCached()) {
            Route::middleware('api')->prefix('api/v1')->group(base_path('routes/api.php'));
        }
        $this->callAfterResolving(ExceptionHandler::class, function ($handler) {
            if (method_exists($handler, 'renderable')) {
                $handler->renderable(fn (Throwable $e, Request $r) => $r->is('api/*') ? ApiResponse::fromException($e) : null);
            }
        });

        app()->setLocale('id');
        Paginator::defaultView('partials.paging');
    }
}
