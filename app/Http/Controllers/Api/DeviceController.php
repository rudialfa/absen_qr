<?php

namespace App\Http\Controllers\Api;

use App\Models\Device;
use App\Models\ScanLog;
use App\Services\ScanService;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** API untuk ESP32-CAM. */
class DeviceController
{
    private const SCAN = [
        'qr' => ['required', 'string', 'max:255'],
        // ID unik buatan alat. Kirim ulang dengan ID yang sama bila koneksi putus.
        'scan_id' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/D'],
    ];

    /** Scan langsung. Jawabannya menentukan LED dan buzzer. */
    public function scan(Request $request, ScanService $service)
    {
        // scanned_at: detik Unix, hanya diisi untuk scan yang sempat tertunda.
        $data = $request->validate(self::SCAN + ['scanned_at' => ['nullable', 'integer', 'min:0', 'max:4102444800']]);
        $log = $service->handle($this->device($request), $data['qr'], $data['scan_id'], $this->time($data['scanned_at'] ?? null));

        return ApiResponse::ok($this->result($log, $this->device($request)), $log->result->message());
    }

    /** Kirim scan yang tersimpan selama offline, maksimal 50 sekaligus. */
    public function batch(Request $request, ScanService $service)
    {
        $rules = ['scans' => ['required', 'array', 'list', 'max:50'], 'scans.*.scanned_at' => ['required', 'integer', 'min:0', 'max:4102444800']];
        foreach (self::SCAN as $key => $rule) {
            $rules["scans.*.$key"] = $rule;
        }
        $data = $request->validate($rules);
        $device = $this->device($request);

        $results = array_map(
            fn ($s) => $this->result($service->handle($device, $s['qr'], $s['scan_id'], $this->time($s['scanned_at'])), $device),
            $data['scans'],
        );

        return ApiResponse::ok(['results' => $results], count($results).' scan diproses.');
    }

    /** Dipanggil tiap 1-2 menit: menandai alat online dan memberi jam server. */
    public function heartbeat(Request $request)
    {
        $device = $this->device($request);

        return ApiResponse::ok(['device' => $device->name, 'server_time' => now()->timestamp, 'timezone' => $device->company->timezone]);
    }

    private function result(ScanLog $log, Device $device): array
    {
        return [
            'scan_id' => $log->scan_id,
            'accepted' => $log->result->accepted(),
            'result' => $log->result->value,
            'message' => $log->result->message(),
            'employee' => $log->employee?->name,
            'time' => $log->scanned_at->setTimezone($device->company->timezone)->format('H:i'),
        ];
    }

    private function time(?int $unix): ?CarbonImmutable
    {
        return $unix === null ? null : CarbonImmutable::createFromTimestampUTC($unix);
    }

    private function device(Request $request): Device
    {
        return $request->attributes->get('device');
    }
}
