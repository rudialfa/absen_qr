<?php

namespace App\Services;

use App\Enums\ScanResult;
use App\Models\Attendance;
use App\Models\Device;
use App\Models\Employee;
use App\Models\ScanLog;
use App\Models\Shift;
use App\Modules\NameCard\Services\QrCardService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Satu-satunya jalur pencatatan absen dari QR. */
class ScanService
{
    public function __construct(private QrCardService $cards) {}

    /**
     * @param  string  $scanId  ID unik dari alat. Kiriman ulang dengan ID sama mengembalikan hasil pertama.
     * @param  CarbonInterface|null  $scannedAt  waktu scan di alat (untuk data offline), null = sekarang
     */
    public function handle(Device $device, string $qr, string $scanId, ?CarbonInterface $scannedAt = null): ScanLog
    {
        if ($log = $this->existing($device, $scanId)) {
            return $log;
        }

        $now = CarbonImmutable::now('UTC');
        // Dibulatkan ke detik, sama dengan ketelitian kolom di database.
        $at = CarbonImmutable::instance($scannedAt ?? $now)->utc()->startOfSecond();

        try {
            return DB::transaction(function () use ($device, $qr, $scanId, $at, $now) {
                [$result, $employee, $attendance] = $this->process($device, $qr, $at, $now);

                return ScanLog::create([
                    'company_id' => $device->company_id,
                    'device_id' => $device->id,
                    'employee_id' => $employee?->id,
                    'attendance_id' => $attendance?->id,
                    'scan_id' => $scanId,
                    'result' => $result,
                    'scanned_at' => $at,
                    'received_at' => $now,
                ]);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            // Kiriman yang sama masuk bersamaan: transaksi ini batal, pakai hasil yang pertama.
            return $this->existing($device, $scanId) ?? throw $e;
        }
    }

    /** @return array{0: ScanResult, 1: ?Employee, 2: ?Attendance} */
    private function process(Device $device, string $qr, CarbonImmutable $at, CarbonImmutable $now): array
    {
        if ($at > $now->addMinutes(config('attendance.clock_skew_minutes'))
            || $at < $now->subDays(config('attendance.offline_max_days'))) {
            return [ScanResult::InvalidTime, null, null];
        }

        $card = $this->cards->resolve($qr, $device->company_id);
        // Baris karyawan dikunci supaya dua alat tidak mencatat bersamaan.
        $employee = $card ? Employee::whereKey($card->employee_id)
            ->where('company_id', $device->company_id)->lockForUpdate()->first() : null;

        if (! $employee) {
            return [ScanResult::UnknownCard, null, null];
        }
        if (! $employee->is_active) {
            return [ScanResult::InactiveEmployee, $employee, null];
        }
        if (! $shift = $employee->shift) {
            return [ScanResult::NoShift, $employee, null];
        }

        $local = $at->setTimezone($device->company->timezone);
        if (! $date = $this->workDate($employee, $shift, $local)) {
            return [ScanResult::OutsideSchedule, $employee, null];
        }

        return $this->record($employee, $shift, $date, $at);
    }

    /** Tanggal mulai shift yang cocok dengan waktu scan. Shift malam ikut tanggal kemarin. */
    private function workDate(Employee $employee, Shift $shift, CarbonImmutable $local): ?CarbonImmutable
    {
        $matches = [];
        foreach ([1, 0, -1] as $offset) {
            $date = $local->startOfDay()->addDays($offset);
            [$start, $end] = $shift->periodOn($date);

            if ($local >= $start->subMinutes(config('attendance.open_before_minutes'))
                && $local <= $end->addMinutes(config('attendance.close_after_minutes'))) {
                $matches[] = $date;
            }
        }

        if (count($matches) < 2) {
            return $matches[0] ?? null;
        }

        // Shift sangat panjang: dua hari bisa cocok. Dahulukan yang belum absen pulang.
        foreach ($matches as $date) {
            $open = Attendance::where('employee_id', $employee->id)
                ->where('work_date', $date->toDateString())->whereNull('check_out_at')->exists();
            if ($open) {
                return $date;
            }
        }

        return $matches[0];
    }

    /**
     * Scan paling awal = masuk, paling akhir = pulang. Karena memakai waktu scan,
     * hasilnya tetap benar walaupun data offline datang tidak berurutan.
     */
    private function record(Employee $employee, Shift $shift, CarbonImmutable $date, CarbonImmutable $at): array
    {
        // lockForUpdate membaca data terbaru, termasuk yang baru disimpan alat lain.
        $row = Attendance::where('employee_id', $employee->id)
            ->where('work_date', $date->toDateString())->lockForUpdate()->first();
        $isNew = ! $row;
        $row ??= new Attendance([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'work_date' => $date->toDateString(),
        ]);

        $times = array_filter([$row->check_in_at, $row->check_out_at, $at]);
        $first = min($times);
        $last = max($times);
        if ($first->diffInMinutes($last) < config('attendance.min_gap_minutes')) {
            $last = null;
        }

        $result = match (true) {
            $isNew, $first->notEqualTo($row->check_in_at) => ScanResult::CheckIn,
            $last && (! $row->check_out_at || $last->notEqualTo($row->check_out_at)) => ScanResult::CheckOut,
            default => ScanResult::Duplicate,
        };

        if ($result !== ScanResult::Duplicate) {
            [$status, $late] = $this->status($isNew ? $shift : ($row->shift ?? $shift), $date, $first);
            $row->fill(['check_in_at' => $first, 'check_out_at' => $last, 'status' => $status, 'late_minutes' => $late])->save();
        }

        return [$result, $employee, $row];
    }

    /** @return array{0: string, 1: int} */
    private function status(Shift $shift, CarbonImmutable $date, CarbonImmutable $checkIn): array
    {
        if (! $shift->worksOn($date)) {
            return ['off_day', 0];
        }

        $late = (int) floor(max(0, $shift->periodOn($date)[0]->diffInMinutes($checkIn, false)));

        return $late > $shift->late_tolerance_minutes ? ['late', $late] : ['present', 0];
    }

    private function existing(Device $device, string $scanId): ?ScanLog
    {
        return ScanLog::where('device_id', $device->id)->where('scan_id', $scanId)->first();
    }
}
