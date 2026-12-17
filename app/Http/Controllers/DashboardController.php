<?php

namespace App\Http\Controllers;

use App\Services\AttendanceReport;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class DashboardController
{
    public function __invoke(Request $request, AttendanceReport $report)
    {
        $company = $request->user()->can('manage-company') ? CurrentCompany::find($request) : null;

        return view('dashboard', [
            'company' => $company,
            'today' => $company ? $report->today($company) : null,
            'devices' => $company?->devices()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
