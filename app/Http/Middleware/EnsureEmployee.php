<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\User;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;

/** API aplikasi hanya untuk karyawan aktif dari perusahaan aktif. Dicek di setiap permintaan. */
class EnsureEmployee
{
    public function handle(Request $request, Closure $next)
    {
        if (! self::allowed($request->user())) {
            return ApiResponse::error('Akun tidak aktif atau tidak punya akses ke aplikasi.', 403);
        }

        return $next($request);
    }

    public static function allowed(User $user): bool
    {
        return $user->role === Role::EMPLOYEE && $user->is_active
            && $user->employee?->is_active && $user->employee->company_id === $user->company_id
            && $user->company?->is_active;
    }
}
