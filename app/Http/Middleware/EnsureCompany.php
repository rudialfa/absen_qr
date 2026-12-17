<?php

namespace App\Http\Middleware;

use App\Support\CurrentCompany;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/** HR memakai perusahaannya sendiri. Superadmin harus memilih perusahaan dulu. */
class EnsureCompany
{
    public function handle(Request $request, Closure $next)
    {
        $company = CurrentCompany::find($request);

        if (! $company) {
            abort_unless($request->user()->isSuperAdmin(), 403, 'Akun ini tidak terhubung ke perusahaan.');

            return redirect()->guest(route('companies.index'))->with('ok', 'Pilih perusahaan dulu.');
        }

        $request->attributes->set('company', $company);
        View::share('company', $company);

        return $next($request);
    }
}
