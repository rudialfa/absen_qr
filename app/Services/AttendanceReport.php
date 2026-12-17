<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\Employee;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AttendanceReport
{
    public const STATUS = ['present' => 'Tepat waktu', 'late' => 'Telat', 'off_day' => 'Masuk hari libur'];

    public function query(Company $company, DateRange $range, ?int $employeeId = null, ?string $status = null): Builder
    {
        return Attendance::with(['employee', 'shift'])
            ->where('company_id', $company->id)
            ->whereBetween('work_date', [$range->from->toDateString(), $range->to->toDateString()])
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('work_date')->orderBy('employee_id');
    }

    /**
     * Rekap per karyawan. "Tidak hadir" = hari kerja sampai kemarin tanpa absen, dihitung
     * dari hari kerja shift SEKARANG. Izin, cuti, dan libur nasional belum dibedakan.
     */
    public function recap(Company $company, DateRange $range, ?int $employeeId = null): Collection
    {
        $rows = Attendance::where('company_id', $company->id)
            ->whereBetween('work_date', [$range->from->toDateString(), $range->to->toDateString()])
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->get(['employee_id', 'work_date', 'status', 'late_minutes'])->groupBy('employee_id');
        $yesterday = CarbonImmutable::yesterday($company->timezone);

        return Employee::with('shift')->where('company_id', $company->id)
            ->when($employeeId, fn ($q) => $q->whereKey($employeeId))
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $rows->keys()))
            ->orderBy('name')->get()
            ->map(function (Employee $e) use ($rows, $range, $yesterday, $company) {
                $mine = $rows->get($e->id, collect());
                $dates = $mine->map(fn ($a) => $a->work_date->toDateString())->flip();
                $joined = CarbonImmutable::instance($e->created_at)->setTimezone($company->timezone)->startOfDay();
                $absent = 0;
                if ($e->is_active && $e->shift) {
                    for ($d = $range->from->max($joined); $d <= $range->to && $d <= $yesterday; $d = $d->addDay()) {
                        if ($e->shift->worksOn($d) && ! $dates->has($d->toDateString())) {
                            $absent++;
                        }
                    }
                }

                return (object) [
                    'employee' => $e,
                    'present' => $mine->count(),
                    'late' => $mine->where('status', 'late')->count(),
                    'late_minutes' => (int) $mine->sum('late_minutes'),
                    'absent' => $absent,
                ];
            });
    }

    /** Ringkasan hari ini untuk beranda. */
    public function today(Company $company): array
    {
        $today = CarbonImmutable::today($company->timezone);
        $employees = Employee::with('shift')->where('company_id', $company->id)->where('is_active', true)->get();
        $rows = Attendance::where('company_id', $company->id)->where('work_date', $today->toDateString())->get();
        $due = $employees->filter(fn ($e) => $e->shift?->worksOn($today))->pluck('id');

        return [
            'employees' => $employees->count(),
            'present' => $rows->count(),
            'late' => $rows->where('status', 'late')->count(),
            'waiting' => $due->diff($rows->pluck('employee_id'))->count(),
            'no_shift' => $employees->whereNull('shift_id')->count(),
        ];
    }
}
