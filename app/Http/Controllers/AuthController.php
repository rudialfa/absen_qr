<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Login web untuk HR dan superadmin. Karyawan masuk lewat aplikasi Flutter. */
class AuthController
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $ok = Auth::attemptWhen($data, fn ($user) => $user->is_active
            && ($user->isSuperAdmin() || ($user->role === Role::HR && $user->company?->is_active)), $request->boolean('remember'));

        if (! $ok) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah, atau akun tidak punya akses.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
