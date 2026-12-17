<?php

namespace App\Http\Controllers\Api;

use App\Http\Middleware\EnsureEmployee;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return ApiResponse::error('Email atau password salah.', 401);
        }
        if (! EnsureEmployee::allowed($user)) {
            return ApiResponse::error('Akun ini tidak aktif atau bukan akun karyawan.', 403);
        }

        return ApiResponse::ok([
            'token' => $user->createToken($data['device_name'] ?? 'aplikasi')->plainTextToken,
            'user' => EmployeeController::profile($user->employee),
        ], 'Login berhasil.');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::ok(null, 'Anda sudah keluar.');
    }

    /** Ganti password sekaligus mengeluarkan perangkat lain. */
    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:sanctum'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);
        $user = $request->user();
        $user->fill(['password' => $data['password']]);
        $user->setRememberToken(Str::random(60));
        $user->save();
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return ApiResponse::ok(null, 'Password diganti.');
    }
}
