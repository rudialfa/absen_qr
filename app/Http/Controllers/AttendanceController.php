<?php

namespace App\Http\Controllers;

use App\Enums\ScanResult;
use App\Models\ScanLog;
use App\Services\AttendanceReport;
use App\Support\DateRange;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController
{
    public function __construct(private AttendanceReport $report) {}

    public function index(Request $request)
    {
        $company = $request->attributes->get('company');
        [$range, $employee, $status] = $this->filters($request);

        return view('attendance.index', [
            'range' => $range,
            'employeeId' => $employee,
            'status' => $status,
            'employees' => $company->employees()->orderBy('name')->get(['id', 'name', 'employee_code']),
            'rows' => $this->report->query($company, $range, $employee, $status)->paginate(50)->withQueryString(),
            'recap' => $this->report->recap($company, $range, $employee),
        ]);
    }

    /** CSV untuk Excel Indonesia: pemisah titik koma dan UTF-8 BOM. */
    public function export(Request $request)
    {
        $company = $request->attributes->get('company');
        [$range, $employee, $status] = $this->filters($request);
        $query = $this->report->query($company, $range, $employee, $status);
        $time = fn ($t) => $t?->setTimezone($company->timezone)->format('Y-m-d H:i') ?? '';

        return response()->streamDownload(function () use ($query, $time) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $put = fn (array $row) => fputcsv($out, array_map(self::safeCell(...), $row), ';', '"', '');
            $put(['Tanggal', 'ID', 'Nama', 'Departemen', 'Shift', 'Masuk', 'Pulang', 'Status', 'Telat (menit)']);
            foreach ($query->lazy(500) as $a) {
                $put([$a->work_date->toDateString(), $a->employee->employee_code, $a->employee->name, $a->employee->department, $a->shift?->name,
                    $time($a->check_in_at), $time($a->check_out_at), AttendanceReport::STATUS[$a->status] ?? $a->status, $a->late_minutes]);
            }
            fclose($out);
        }, "absensi-{$range->from->toDateString()}-{$range->to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function scans(Request $request)
    {
        $company = $request->attributes->get('company');
        $range = DateRange::fromRequest($request, $company->timezone, 7);
        $result = $request->validate(['hasil' => ['nullable', Rule::enum(ScanResult::class)]])['hasil'] ?? null;

        return view('attendance.scans', [
            'range' => $range,
            'result' => $result,
            'logs' => ScanLog::with(['employee', 'device'])->where('company_id', $company->id)
                ->where('scanned_at', '>=', $range->from->utc())->where('scanned_at', '<', $range->to->addDay()->utc())
                ->when($result, fn ($q) => $q->where('result', $result))
                ->orderByDesc('scanned_at')->orderByDesc('id')->paginate(50)->withQueryString(),
        ]);
    }

    private function filters(Request $request): array
    {
        $company = $request->attributes->get('company');
        $data = $request->validate([
            'karyawan' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('company_id', $company->id)],
            'status' => ['nullable', Rule::in(array_keys(AttendanceReport::STATUS))],
        ]);

        return [DateRange::fromRequest($request, $company->timezone, 7), isset($data['karyawan']) ? (int) $data['karyawan'] : null, $data['status'] ?? null];
    }

    /** Cegah isi sel dijalankan sebagai rumus saat file dibuka di Excel. */
    private static function safeCell(mixed $v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}
