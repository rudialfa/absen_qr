<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Device;
use Illuminate\Support\Str;

class DeviceService
{
    /** @return array{0: Device, 1: string} alat dan token asli. Token hanya bisa dilihat sekali ini. */
    public function register(Company $company, string $name, ?string $location = null): array
    {
        $device = new Device(['company_id' => $company->id, 'name' => $name, 'location' => $location]);

        return [$device, $this->rotateToken($device)];
    }

    /** Token bocor atau alat diganti: token lama langsung tidak berlaku. */
    public function rotateToken(Device $device): string
    {
        $token = Str::random(48);
        $device->forceFill(['token_hash' => hash('sha256', $token)])->save();

        return $token;
    }

    /** Dipakai API: token -> alat aktif dari perusahaan aktif, atau null. */
    public function authenticate(?string $token): ?Device
    {
        if (! $token) {
            return null;
        }

        return Device::with('company')
            ->where('token_hash', hash('sha256', $token))
            ->where('is_active', true)
            ->whereHas('company', fn ($q) => $q->where('is_active', true))
            ->first();
    }
}
