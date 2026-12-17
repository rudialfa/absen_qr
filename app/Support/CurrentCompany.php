<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Http\Request;

class CurrentCompany
{
    /** Session yang sama dipakai modul name card, jadi pilihan superadmin berlaku di semua halaman. */
    public const SESSION = 'namecard.company_id';

    public static function find(Request $request): ?Company
    {
        $user = $request->user();

        return Company::find($user->isSuperAdmin() ? $request->session()->get(self::SESSION) : $user->company_id);
    }
}
