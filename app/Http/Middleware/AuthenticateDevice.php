<?php

namespace App\Http\Middleware;

use App\Services\DeviceService;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;

/** Alat mengirim header: Authorization: Bearer TOKEN_ALAT */
class AuthenticateDevice
{
    public function __construct(private DeviceService $devices) {}

    public function handle(Request $request, Closure $next)
    {
        $device = $this->devices->authenticate($request->bearerToken());

        if (! $device) {
            return ApiResponse::error('Token alat tidak valid atau alat dinonaktifkan.', 401);
        }

        // Cukup dicatat tiap 30 detik, supaya tidak menulis ke database di setiap scan.
        if (! $device->last_seen_at || $device->last_seen_at->lt(now()->subSeconds(30))) {
            $device->forceFill(['last_seen_at' => now()])->save();
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
