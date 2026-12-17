<?php

namespace Tests\Feature;

use App\Enums\ScanResult;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Device;
use App\Models\Employee;
use App\Models\ScanLog;
use App\Models\Shift;
use App\Modules\NameCard\Services\QrCardService;
use App\Services\DeviceService;
use App\Services\ScanService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScanTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Device $device;

    private Employee $employee;

    private string $token;

    private string $deviceToken;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::create(['name' => 'PT A']);
        [$this->device, $this->deviceToken] = app(DeviceService::class)->register($this->company, 'Pintu');
        $shift = $this->shift('08:00', '17:00');
        $this->employee = Employee::create(['company_id' => $this->company->id, 'shift_id' => $shift->id, 'employee_code' => 'E1', 'name' => 'Abi']);
        $this->token = app(QrCardService::class)->forEmployee($this->company->id, $this->employee->id)->token;
    }

    private function shift(string $start, string $end): Shift
    {
        return $this->company->shifts()->create(['name' => 'S', 'start_time' => $start, 'end_time' => $end, 'late_tolerance_minutes' => 10, 'work_days' => [1, 2, 3, 4, 5]]);
    }

    /** Waktu lokal perusahaan. $received diisi bila data dikirim terlambat (offline). */
    private function scan(string $local, ?string $received = null, ?string $qr = null, ?string $id = null): ScanLog
    {
        $at = CarbonImmutable::parse($local, $this->company->timezone);
        $this->travelTo($received ? CarbonImmutable::parse($received, $this->company->timezone) : $at);

        return app(ScanService::class)->handle($this->device->fresh(), $qr ?? $this->token, $id ?? 'scan-'.++$this->n, $received ? $at : null);
    }

    private function row(): Attendance
    {
        return Attendance::sole();
    }

    private function local(?CarbonImmutable $t): ?string
    {
        return $t?->setTimezone($this->company->timezone)->format('Y-m-d H:i');
    }

    public function test_masuk_dobel_lalu_pulang(): void
    {
        $this->assertSame(ScanResult::CheckIn, $this->scan('2026-12-16 07:55')->result);
        $this->assertSame(ScanResult::Duplicate, $this->scan('2026-12-16 08:10')->result);
        $this->assertNull($this->row()->check_out_at);
        $this->assertSame(ScanResult::CheckOut, $this->scan('2026-12-16 12:00')->result);
        $this->assertSame(ScanResult::CheckOut, $this->scan('2026-12-16 17:05')->result);

        $row = $this->row();
        $this->assertSame(['2026-12-16 07:55', '2026-12-16 17:05'], [$this->local($row->check_in_at), $this->local($row->check_out_at)]);
        $this->assertSame(['present', 0, '2026-12-16'], [$row->status, $row->late_minutes, $row->work_date->toDateString()]);

        $this->assertSame(ScanResult::CheckIn, $this->scan('2026-12-17 08:00')->result);
        $this->assertSame(2, Attendance::count());
    }

    public function test_toleransi_telat_dan_hari_libur(): void
    {
        $this->scan('2026-12-16 08:10');
        $this->assertSame(['present', 0], [$this->row()->status, $this->row()->late_minutes]);
        $this->scan('2026-12-17 08:11');
        $this->scan('2026-12-19 09:00'); // Sabtu
        $rows = Attendance::orderBy('work_date')->get();
        $this->assertSame([['present', 0], ['late', 11], ['off_day', 0]], $rows->map(fn ($r) => [$r->status, $r->late_minutes])->all());
    }

    public function test_shift_malam_ikut_tanggal_mulai(): void
    {
        $this->employee->update(['shift_id' => $this->shift('22:00', '06:00')->id]);
        $this->assertSame(ScanResult::CheckIn, $this->scan('2026-12-18 22:30')->result); // Jumat
        $this->assertSame(ScanResult::CheckOut, $this->scan('2026-12-19 06:05')->result); // Sabtu pagi
        $row = $this->row();
        $this->assertSame(['2026-12-18', 'late', 30], [$row->work_date->toDateString(), $row->status, $row->late_minutes]);

        // Datang lewat tengah malam tetap milik shift kemarin.
        $this->assertSame(ScanResult::CheckIn, $this->scan('2026-12-22 00:15')->result);
        $this->assertSame(['2026-12-21', 135], [Attendance::latest('id')->first()->work_date->toDateString(), Attendance::latest('id')->first()->late_minutes]);
    }

    public function test_data_offline_tidak_berurutan(): void
    {
        $this->assertSame(ScanResult::CheckIn, $this->scan('2026-12-16 17:00')->result);
        $this->assertSame('late', $this->row()->status);
        $this->assertSame(ScanResult::CheckIn, $this->scan('2026-12-16 07:50', '2026-12-16 18:00')->result);
        $row = $this->row();
        $this->assertSame(['2026-12-16 07:50', '2026-12-16 17:00', 'present', 0], [$this->local($row->check_in_at), $this->local($row->check_out_at), $row->status, $row->late_minutes]);

        $this->assertSame(ScanResult::InvalidTime, $this->scan('2026-12-10 08:00', '2026-12-16 18:00')->result);
        $this->assertSame(ScanResult::InvalidTime, $this->scan('2026-12-16 20:00', '2026-12-16 18:00')->result);
    }

    public function test_kiriman_ulang_tidak_dobel(): void
    {
        $a = $this->scan('2026-12-16 08:00', null, null, 'sama');
        $b = $this->scan('2026-12-16 10:00', null, null, 'sama');
        $this->assertSame($a->id, $b->id);
        $this->assertNull($this->row()->check_out_at);
    }

    public function test_scan_yang_ditolak(): void
    {
        $this->assertSame(ScanResult::UnknownCard, $this->scan('2026-12-16 08:00', null, 'EMP001')->result);
        $this->assertSame(ScanResult::OutsideSchedule, $this->scan('2026-12-16 02:00')->result);

        $other = Company::create(['name' => 'PT B']);
        $b = Employee::create(['company_id' => $other->id, 'employee_code' => 'E1', 'name' => 'Orang B']);
        $qrB = app(QrCardService::class)->forEmployee($other->id, $b->id)->token;
        $this->assertSame(ScanResult::UnknownCard, $this->scan('2026-12-16 08:00', null, $qrB)->result);

        $this->employee->update(['shift_id' => null]);
        $this->assertSame(ScanResult::NoShift, $this->scan('2026-12-16 08:00')->result);

        $this->employee->update(['is_active' => false]);
        $this->assertSame(ScanResult::UnknownCard, $this->scan('2026-12-16 08:00')->result, 'QR dicabut otomatis');
        $this->assertSame(0, Attendance::count());
        $this->assertSame(5, ScanLog::count());
    }

    public function test_zona_waktu_perusahaan(): void
    {
        $this->company->update(['timezone' => 'Asia/Jayapura']);
        $this->scan('2026-12-16 08:00');
        $this->assertSame(['present', '2026-12-16'], [$this->row()->status, $this->row()->work_date->toDateString()]);
        $this->assertSame('2026-12-15 23:00', $this->row()->check_in_at->utc()->format('Y-m-d H:i'));
    }

    public function test_token_alat(): void
    {
        $s = app(DeviceService::class);
        $this->assertSame($this->device->id, $s->authenticate($this->deviceToken)?->id);
        $this->assertNull($s->authenticate('salah'));
        $this->assertNull($s->authenticate(null));
        $this->assertDatabaseMissing('devices', ['token_hash' => $this->deviceToken]);

        $new = $s->rotateToken($this->device);
        $this->assertNull($s->authenticate($this->deviceToken));
        $this->company->update(['is_active' => false]);
        $this->assertNull($s->authenticate($new));
    }
}
