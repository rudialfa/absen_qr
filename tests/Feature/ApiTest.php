<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\Device;
use App\Models\Employee;
use App\Models\ScanLog;
use App\Models\User;
use App\Modules\NameCard\Models\CardDesign;
use App\Modules\NameCard\Services\QrCardService;
use App\Modules\NameCard\Support\BlankDesign;
use App\Services\DeviceService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Device $device;

    private Employee $employee;

    private string $deviceToken;

    private string $qr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->at('2026-12-17 07:55');
        $this->company = Company::create(['name' => 'PT A', 'logo' => 'logos/a.png']);
        [$this->device, $this->deviceToken] = app(DeviceService::class)->register($this->company, 'Pintu');
        $shift = $this->company->shifts()->create(['name' => 'Pagi', 'start_time' => '08:00', 'end_time' => '17:00', 'late_tolerance_minutes' => 10, 'work_days' => [1, 2, 3, 4, 5]]);
        $this->employee = $this->makeEmployee($this->company, 'Abi', 'abi@example.test', $shift->id);
        $this->qr = app(QrCardService::class)->forEmployee($this->company->id, $this->employee->id)->token;
    }

    private function at(string $local): int
    {
        $t = CarbonImmutable::parse($local, 'Asia/Jakarta');
        $this->travelTo($t);

        return $t->timestamp;
    }

    private function makeEmployee(Company $c, string $name, string $email, ?int $shift = null): Employee
    {
        $u = new User(['name' => $name, 'email' => $email, 'password' => 'rahasia123']);
        $u->forceFill(['role' => 'karyawan', 'company_id' => $c->id])->save();

        return $c->employees()->create(['user_id' => $u->id, 'employee_code' => $name, 'name' => $name, 'shift_id' => $shift]);
    }

    private function device(string $path, array $data = [], ?string $token = null)
    {
        return $this->withToken($token ?? $this->deviceToken)->post("/api/v1/device/$path", $data);
    }

    private function login(string $email = 'abi@example.test', string $password = 'rahasia123')
    {
        return $this->post('/api/v1/login', ['email' => $email, 'password' => $password]);
    }

    /** Setiap permintaan HTTP sungguhan dimulai tanpa user yang tersimpan di memori. */
    private function app(string $token, string $method, string $path, array $data = [])
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->call($method, "/api/v1/$path", $data, [], [], $this->transformHeadersToServerVars(['Authorization' => "Bearer $token"]));
    }

    public function test_scan_masuk_dobel_pulang(): void
    {
        $this->device('scan', ['qr' => $this->qr, 'scan_id' => 'a1'])->assertOk()->assertExactJson([
            'status' => 'success', 'message' => 'Absen masuk berhasil.',
            'data' => ['scan_id' => 'a1', 'accepted' => true, 'result' => 'check_in', 'message' => 'Absen masuk berhasil.', 'employee' => 'Abi', 'time' => '07:55'],
        ]);
        $this->at('2026-12-17 07:56');
        $this->device('scan', ['qr' => $this->qr, 'scan_id' => 'a2'])->assertOk()->assertJsonPath('data.accepted', false)->assertJsonPath('data.result', 'duplicate');
        $this->at('2026-12-17 17:05');
        $this->device('scan', ['qr' => $this->qr, 'scan_id' => 'a1'])->assertJsonPath('data.result', 'check_in'); // kirim ulang
        $this->device('scan', ['qr' => $this->qr, 'scan_id' => 'a3'])->assertJsonPath('data.result', 'check_out');
        $this->device('scan', ['qr' => 'https://contoh.example', 'scan_id' => 'a4'])->assertOk()->assertJsonPath('data.result', 'unknown_card')->assertJsonPath('data.employee', null);
        $this->assertSame(1, Attendance::count());
        $this->assertSame(4, ScanLog::count());
    }

    public function test_token_alat_dan_bentuk_error(): void
    {
        $this->post('/api/v1/device/scan')->assertUnauthorized()->assertJsonPath('status', 'error');
        $this->device('scan', [], 'salah')->assertUnauthorized();
        $this->device('scan', ['qr' => 'x', 'scan_id' => 'ada spasi'])->assertUnprocessable()->assertJsonPath('status', 'error')->assertJsonStructure(['message', 'errors' => ['scan_id']]);
        $this->get('/api/v1/tidak-ada')->assertNotFound()->assertJsonPath('message', 'Data tidak ditemukan.');
        $this->get('/api/v1/device/scan')->assertStatus(405)->assertJsonPath('status', 'error');

        $this->device->update(['is_active' => false]);
        $this->device('heartbeat')->assertUnauthorized();
    }

    public function test_heartbeat_dan_scan_offline(): void
    {
        $now = $this->at('2026-12-17 18:00');
        $this->device('heartbeat')->assertOk()->assertJsonPath('data.server_time', $now)->assertJsonPath('data.timezone', 'Asia/Jakarta');
        $this->assertTrue($this->device->fresh()->isOnline());

        $t = fn (string $h) => CarbonImmutable::parse("2026-12-17 $h", 'Asia/Jakarta')->timestamp;
        $scans = [['qr' => $this->qr, 'scan_id' => 'o1', 'scanned_at' => $t('17:01')], ['qr' => $this->qr, 'scan_id' => 'o2', 'scanned_at' => $t('08:00')], ['qr' => 'X', 'scan_id' => 'o3', 'scanned_at' => $t('09:00')]];
        foreach ([1, 2] as $_) { // dikirim dua kali karena jawaban pertama hilang
            $this->device('scans', ['scans' => $scans])->assertOk()->assertJsonCount(3, 'data.results')->assertJsonPath('data.results.2.result', 'unknown_card');
        }
        $a = Attendance::sole();
        $this->assertSame([$t('08:00'), $t('17:01'), 'present'], [$a->check_in_at->timestamp, $a->check_out_at->timestamp, $a->status]);
        $this->device('scans', ['scans' => [['qr' => 'X', 'scan_id' => 'o4']]])->assertUnprocessable();
        $this->device('scans', ['scans' => array_fill(0, 51, $scans[0])])->assertUnprocessable();
    }

    public function test_login_kartu_dan_riwayat(): void
    {
        $this->device('scan', ['qr' => $this->qr, 'scan_id' => 'a1']);
        $token = $this->login()->assertOk()->assertJsonPath('data.user.name', 'Abi')->json('data.token');

        $this->app($token, 'GET', 'me')->assertOk()->assertJsonPath('data.today.status', 'present')->assertJsonPath('data.user.shift.start', '08:00')
            ->assertJsonPath('data.today.check_in', '2026-12-17T07:55:00+07:00');

        $this->app($token, 'GET', 'card')->assertOk()->assertJsonPath('data.qr', $this->qr)->assertJsonPath('data.design', null)
            ->assertJsonPath('data.company.logo', url('storage/logos/a.png'));
        $design = BlankDesign::make(false);
        $design['sides']['back']['els'][] = ['t' => 'image', 'x' => 1, 'y' => 1, 'w' => 5, 'h' => 5, 'r' => 0, 'src' => '/storage/name-card/1/a.png'];
        $first = CardDesign::create(['company_id' => $this->company->id, 'name' => 'Pertama', 'design' => $design]);
        $this->at('2026-12-17 09:00');
        CardDesign::create(['company_id' => $this->company->id, 'name' => 'Kedua', 'design' => BlankDesign::make(true)]);
        $this->app($token, 'GET', 'card')->assertJsonPath('data.design.w', 85.6);

        $hr = new User(['name' => 'HR', 'email' => 'hr@example.test', 'password' => 'rahasia123']);
        $hr->forceFill(['role' => 'hr', 'company_id' => $this->company->id])->save();
        $this->app['auth']->forgetGuards();
        $this->flushHeaders()->actingAs($hr, 'web')->post("/name-card/designs/$first->id/app")->assertRedirect();
        $this->get('/name-card')->assertSee('Tampil di aplikasi HP');
        $this->post('/logout');
        $this->app($token, 'GET', 'card')->assertJsonPath('data.design.w', 54)->assertJsonPath('data.design.sides.back.els.0.src', url('storage/name-card/1/a.png'));

        $this->app($token, 'GET', 'attendances')->assertOk()->assertJsonPath('data.month', '2026-12')->assertJsonPath('data.summary.present', 1)->assertJsonCount(1, 'data.items');
        $this->app($token, 'GET', 'attendances', ['bulan' => '2026-11'])->assertOk()->assertJsonCount(0, 'data.items');
        $this->app($token, 'GET', 'attendances', ['bulan' => 'ngawur'])->assertUnprocessable();

        $this->app($token, 'POST', 'logout')->assertOk();
        $this->app($token, 'GET', 'me')->assertUnauthorized()->assertJsonPath('status', 'error');
    }

    public function test_hanya_data_sendiri(): void
    {
        $other = $this->makeEmployee(Company::create(['name' => 'PT B']), 'Beni', 'beni@example.test');
        $this->device('scan', ['qr' => $this->qr, 'scan_id' => 'a1']);
        $token = $this->login('beni@example.test')->json('data.token');
        $this->app($token, 'GET', 'attendances')->assertOk()->assertJsonCount(0, 'data.items');
        $this->app($token, 'GET', 'me')->assertJsonPath('data.user.company', 'PT B')->assertJsonPath('data.today', null);
        $this->assertNotSame($this->qr, $this->app($token, 'GET', 'card')->json('data.qr'));
        $this->assertNotNull($other);
    }

    public function test_akun_yang_ditolak(): void
    {
        $this->login('abi@example.test', 'salah')->assertUnauthorized()->assertJsonPath('message', 'Email atau password salah.');
        $this->login('tidak@example.test')->assertUnauthorized()->assertJsonPath('message', 'Email atau password salah.');
        $token = $this->login()->json('data.token');
        $user = $this->employee->user;

        $this->company->update(['is_active' => false]);
        $this->app($token, 'GET', 'me')->assertForbidden();
        $this->company->update(['is_active' => true]);
        $this->app($token, 'GET', 'me')->assertOk();
        $user->forceFill(['role' => 'hr'])->save();
        $this->login()->assertForbidden();
        $this->app($token, 'GET', 'me')->assertForbidden();
    }

    public function test_token_dicabut_saat_dinonaktifkan_dan_ganti_password(): void
    {
        $a = $this->login()->json('data.token');
        $b = $this->login()->json('data.token');
        $body = ['current_password' => 'rahasia123', 'password' => 'barubaru1', 'password_confirmation' => 'barubaru1'];
        $this->app($a, 'PUT', 'password', ['current_password' => 'salah'] + $body)->assertUnprocessable();
        $this->app($a, 'PUT', 'password', $body)->assertOk();
        $this->app($a, 'GET', 'me')->assertOk();
        $this->app($b, 'GET', 'me')->assertUnauthorized();

        $hr = new User(['name' => 'HR', 'email' => 'hr@example.test', 'password' => 'rahasia123']);
        $hr->forceFill(['role' => 'hr', 'company_id' => $this->company->id])->save();
        $this->app['auth']->forgetGuards();
        $this->flushHeaders()->actingAs($hr, 'web')->post("/karyawan/{$this->employee->id}/status");
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_batas_percobaan_login(): void
    {
        foreach (range(1, 6) as $_) {
            $this->login('abi@example.test', 'salah')->assertUnauthorized();
        }
        $this->login()->assertStatus(429)->assertJsonPath('status', 'error');
    }

    public function test_perintah_tes_scan(): void
    {
        $this->artisan('scan:tes', ['kode' => 'Abi', '--perusahaan' => $this->company->id])->expectsOutputToContain('Absen masuk berhasil')->assertSuccessful();
        $this->artisan('scan:tes', ['kode' => 'X', '--perusahaan' => $this->company->id])->assertFailed();
    }
}
