<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Services\DeviceService;
use Illuminate\Http\Request;

class DeviceController
{
    public function __construct(private DeviceService $devices) {}

    public function index(Request $request)
    {
        return view('devices.index', ['devices' => $request->attributes->get('company')->devices()->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        [$device, $token] = $this->devices->register($request->attributes->get('company'), $data['name'], $data['location'] ?? null);

        return $this->showToken($device, $token);
    }

    public function update(Request $request, int $device)
    {
        $device = $this->find($request, $device);
        $device->update($this->data($request));

        return back()->with('ok', "{$device->name} disimpan.");
    }

    public function toggle(Request $request, int $device)
    {
        $device = $this->find($request, $device);
        $device->update(['is_active' => ! $device->is_active]);

        return back()->with('ok', $device->name.($device->is_active ? ' aktif lagi.' : ' dinonaktifkan dan tidak bisa mengirim scan.'));
    }

    public function token(Request $request, int $device)
    {
        $device = $this->find($request, $device);

        return $this->showToken($device, $this->devices->rotateToken($device));
    }

    private function showToken(Device $device, string $token)
    {
        return redirect()->route('devices.index')->with('token', ['name' => $device->name, 'value' => $token]);
    }

    private function data(Request $request): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:100'], 'location' => ['nullable', 'string', 'max:150']]);
    }

    private function find(Request $request, int $id): Device
    {
        return $request->attributes->get('company')->devices()->findOrFail($id);
    }
}
