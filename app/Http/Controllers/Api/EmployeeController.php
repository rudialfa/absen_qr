<?php

namespace App\Http\Controllers\Api;

use App\Models\Attendance;
use App\Models\Employee;
use App\Modules\NameCard\Contracts\CardData;
use App\Modules\NameCard\Models\CardDesign;
use App\Modules\NameCard\Services\QrCardService;
use App\Services\AttendanceReport;
use App\Support\ApiResponse;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** API aplikasi karyawan. Semua data selalu milik karyawan yang login. */
class EmployeeController
{
    public function me(Request $request)
    {
        $employee = $this->employee($request);
        $today = Attendance::where('employee_id', $employee->id)
            ->where('work_date', '>=', CarbonImmutable::yesterday($employee->company->timezone)->toDateString())
            ->orderByDesc('work_date')->with('shift')->get()
            // Shift malam: sampai absen pulang, yang tampil tetap absen kemarin.
            ->first(fn ($a) => $a->work_date->toDateString() === CarbonImmutable::today($employee->company->timezone)->toDateString()
                || (! $a->check_out_at && $a->shift && $a->shift->end_time <= $a->shift->start_time));

        return ApiResponse::ok(['user' => self::profile($employee), 'today' => $today ? $this->attendance($today, $employee->company->timezone) : null]);
    }

    /** Desain kartu, data, dan isi QR. Aplikasi menggambar kartunya dari sini. */
    public function card(Request $request, CardData $data, QrCardService $cards)
    {
        $employee = $this->employee($request);
        $design = CardDesign::where('company_id', $employee->company_id)->orderByDesc('in_app')->orderByDesc('updated_at')->first()?->design;

        if ($design) {
            foreach ($design['sides'] as &$side) {
                foreach ($side['els'] as &$el) {
                    if ($el['t'] === 'image') {
                        $el['src'] = url($el['src']);
                    }
                }
            }
            unset($side, $el);
        }

        $company = $data->company($employee->company_id);
        $company['logo'] = $company['logo'] ? url($company['logo']) : null;

        return ApiResponse::ok([
            'qr' => $cards->forEmployee($employee->company_id, $employee->id)->token,
            'design' => $design, // null bila HR belum membuat desain
            'company' => $company,
            'employee' => self::profile($employee),
        ]);
    }

    /** Riwayat satu bulan. ?bulan=2026-12, bawaan bulan ini. */
    public function attendances(Request $request, AttendanceReport $report)
    {
        $employee = $this->employee($request);
        $timezone = $employee->company->timezone;
        $month = $request->validate(['bulan' => ['nullable', 'date_format:Y-m']])['bulan'] ?? CarbonImmutable::now($timezone)->format('Y-m');
        $range = DateRange::month($month, $timezone);
        $recap = $report->recap($employee->company, $range, $employee->id)->first();

        return ApiResponse::ok([
            'month' => $month,
            'summary' => ['present' => $recap->present, 'late' => $recap->late, 'late_minutes' => $recap->late_minutes, 'absent' => $recap->absent],
            'items' => $report->query($employee->company, $range, $employee->id)->get()->map(fn ($a) => $this->attendance($a, $timezone))->values(),
        ]);
    }

    public static function profile(Employee $e): array
    {
        $e->loadMissing(['company', 'shift', 'user']);

        return [
            'id' => $e->id,
            'name' => $e->name,
            'code' => $e->employee_code,
            'email' => $e->user?->email,
            'position' => $e->position,
            'department' => $e->department,
            'phone' => $e->phone,
            'photo' => $e->photo ? url('storage/'.$e->photo) : null,
            'company' => $e->company->name,
            'timezone' => $e->company->timezone,
            'shift' => $e->shift ? ['name' => $e->shift->name, 'start' => substr($e->shift->start_time, 0, 5), 'end' => substr($e->shift->end_time, 0, 5)] : null,
        ];
    }

    private function attendance(Attendance $a, string $timezone): array
    {
        return [
            'date' => $a->work_date->toDateString(),
            'shift' => $a->shift?->name,
            'check_in' => $a->check_in_at->setTimezone($timezone)->toIso8601String(),
            'check_out' => $a->check_out_at?->setTimezone($timezone)->toIso8601String(),
            'status' => $a->status,
            'status_label' => AttendanceReport::STATUS[$a->status] ?? $a->status,
            'late_minutes' => $a->late_minutes,
        ];
    }

    private function employee(Request $request): Employee
    {
        return $request->user()->employee;
    }
}
