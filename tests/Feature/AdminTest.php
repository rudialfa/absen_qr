<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\Employee;
use App\Models\ScanLog;
use App\Models\User;
use App\Modules\NameCard\Services\QrCardService;
use App\Modules\NameCard\Services\TemplateAccess;
use App\Services\DeviceService;
use App\Services\ScanService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private Company $a;

    private Company $b;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->travelTo(CarbonImmutable::parse('2026-12-17 09:00', 'Asia/Jakarta')); // Kamis
        $this->a = Company::create(['name' => 'PT Alfa']);
        $this->b = Company::create(['name' => 'PT Beta']);
        foreach ([$this->a, $this->b] as $c) {
            $c->shifts()->create(['name' => 'Pagi '.$c->name, 'start_time' => '08:00', 'end_time' => '17:00', 'late_tolerance_minutes' => 10, 'work_days' => [1, 2, 3, 4, 5]]);
        }
    }

    private function user(string $role, ?Company $company, string $email = 'u@example.test'): User
    {
        $u = new User(['name' => 'U', 'email' => $email, 'password' => 'rahasia123']);
        $u->forceFill(['role' => $role, 'company_id' => $company?->id])->save();

        return $u->fresh();
    }

    private function employee(Company $c, string $name = 'Abi', string $code = 'E1'): Employee
    {
        return $c->employees()->create(['employee_code' => $code, 'name' => $name, 'shift_id' => $c->shifts()->first()->id]);
    }

    private function form(array $x = []): array
    {
        return $x + ['employee_code' => 'E1', 'name' => 'Abi', 'shift_id' => $this->a->shifts()->first()->id];
    }

    public function test_karyawan_tambah_ubah_dengan_foto_dan_akun(): void
    {
        $this->actingAs($this->user('hr', $this->a));
        $this->post('/karyawan', $this->form(['photo' => UploadedFile::fake()->image('a.jpg'), 'email' => 'abi@example.test', 'password' => 'rahasia123']))->assertRedirect('/karyawan');
        $e = Employee::sole();
        Storage::disk('public')->assertExists($e->photo);
        $this->assertSame(['karyawan', $this->a->id], [$e->user->role, $e->user->company_id]);
        $this->get('/karyawan')->assertOk()->assertSee('Abi');
        $this->get('/karyawan?cari=%25')->assertOk()->assertDontSee('Abi');

        $old = $e->photo;
        $this->put("/karyawan/$e->id", $this->form(['name' => 'Abi Baru', 'photo' => UploadedFile::fake()->image('b.png'), 'email' => 'abi@example.test']))->assertRedirect();
        Storage::disk('public')->assertMissing($old);
        $this->assertSame('Abi Baru', $e->fresh()->user->name);
        $this->assertTrue(password_verify('rahasia123', $e->user->fresh()->password));

        $this->post('/karyawan', $this->form())->assertSessionHasErrors(['employee_code' => 'ID karyawan sudah dipakai.']);
        $this->post('/karyawan', $this->form(['employee_code' => 'E2', 'shift_id' => $this->b->shifts()->first()->id]))->assertSessionHasErrors('shift_id');
        $this->post('/karyawan', $this->form(['employee_code' => 'E2', 'email' => 'x@example.test']))->assertSessionHasErrors('password');
        $this->post('/karyawan', $this->form(['employee_code' => 'E2', 'photo' => UploadedFile::fake()->create('a.php', 1)]))->assertSessionHasErrors('photo');
        $this->get("/karyawan/$e->id")->assertOk()->assertSee('abi@example.test');
        $this->get('/karyawan/tambah')->assertOk();
    }

    public function test_nonaktifkan_karyawan(): void
    {
        $this->actingAs($this->user('hr', $this->a));
        $this->post('/karyawan', $this->form(['email' => 'abi@example.test', 'password' => 'rahasia123']));
        $e = Employee::sole();
        $token = app(QrCardService::class)->forEmployee($this->a->id, $e->id)->token;
        $this->post("/karyawan/$e->id/status")->assertRedirect();
        $this->assertFalse($e->fresh()->is_active);
        $this->assertFalse($e->user->fresh()->is_active);
        $this->assertNull(app(QrCardService::class)->resolve($token, $this->a->id));
        $this->get('/karyawan')->assertSee('dinonaktifkan');
        $this->get('/karyawan')->assertDontSee('Abi');
        $this->get('/karyawan?status=nonaktif')->assertSee('Abi');

        // Membuka halaman cetak tidak boleh membuat QR baru untuk karyawan nonaktif.
        $design = \App\Modules\NameCard\Models\CardDesign::create(['company_id' => $this->a->id, 'name' => 'x', 'design' => \App\Modules\NameCard\Support\BlankDesign::make(false)]);
        $this->get("/name-card/designs/$design->id/print")->assertOk()->assertDontSee('Abi');
        $this->assertSame(0, \App\Modules\NameCard\Models\EmployeeCard::where('active', 1)->count());
    }

    public function test_data_perusahaan_lain_tidak_bisa_dibuka(): void
    {
        $e = $this->employee($this->b, 'Orang Beta');
        $s = $this->b->shifts()->first();
        [$d] = app(DeviceService::class)->register($this->b, 'Alat Beta');
        $this->actingAs($this->user('hr', $this->a))->withSession(['namecard.company_id' => $this->b->id]);

        $this->get("/karyawan/$e->id")->assertNotFound();
        $this->put("/karyawan/$e->id", $this->form())->assertNotFound();
        $this->post("/karyawan/$e->id/status")->assertNotFound();
        $this->get("/shift/$s->id")->assertNotFound();
        $this->delete("/shift/$s->id")->assertNotFound();
        $this->put("/alat/$d->id", ['name' => 'x'])->assertNotFound();
        $this->post("/alat/$d->id/token")->assertNotFound();
        $this->get("/absensi?karyawan=$e->id")->assertSessionHasErrors('karyawan');
        foreach (['/', '/karyawan', '/shift', '/alat', '/absensi', '/riwayat-scan', '/profil-perusahaan'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Beta');
        }
        foreach (['/perusahaan', '/perusahaan/tambah', "/perusahaan/{$this->b->id}", '/akun-hr', '/akun-hr/tambah'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post("/perusahaan/{$this->b->id}/pilih")->assertForbidden();
        $this->put('/profil-perusahaan', ['name' => 'PT Alfa 2', 'timezone' => 'Asia/Makassar', 'package' => 'full'])->assertRedirect();
        $this->assertSame('free', app(TemplateAccess::class)->packageOf($this->a->id));
        $this->assertSame('PT Alfa 2', $this->a->fresh()->name);
    }

    public function test_karyawan_tidak_bisa_masuk_web(): void
    {
        $this->actingAs($this->user('karyawan', $this->a));
        foreach (['/karyawan', '/absensi', '/alat', '/name-card', '/perusahaan'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_shift(): void
    {
        $this->actingAs($this->user('hr', $this->a));
        $data = ['name' => 'Malam', 'start_time' => '22:00', 'end_time' => '06:00', 'late_tolerance_minutes' => 5, 'work_days' => ['5', '1']];
        $this->post('/shift', $data)->assertRedirect('/shift');
        $s = $this->a->shifts()->latest('id')->first();
        $this->assertSame([1, 5], $s->work_days);
        $this->get('/shift')->assertSee('Malam')->assertSee('selesai besoknya');
        $this->get("/shift/$s->id")->assertOk()->assertSee('22:00');
        $this->put("/shift/$s->id", ['name' => 'Malam B'] + $data)->assertRedirect();
        $this->post('/shift', ['work_days' => []] + $data)->assertSessionHasErrors('work_days');
        $this->post('/shift', ['end_time' => '22:00'] + $data)->assertSessionHasErrors('end_time');
        $e = $this->employee($this->a);
        $e->update(['shift_id' => $s->id]);
        $this->delete("/shift/$s->id")->assertSessionHasErrors('shift');
        $e->update(['shift_id' => null]);
        $this->delete("/shift/$s->id")->assertSessionHasNoErrors();
        $this->assertModelMissing($s);
    }

    public function test_alat_dan_token(): void
    {
        $this->actingAs($this->user('hr', $this->a));
        $service = app(DeviceService::class);
        $token = $this->post('/alat', ['name' => 'Pintu'])->assertRedirect('/alat')->getSession()->get('token')['value'];
        $d = $this->a->devices()->sole();
        $this->assertSame($d->id, $service->authenticate($token)->id);
        $this->get('/alat')->assertSee($token);
        $this->get('/alat')->assertDontSee($token)->assertSee('Belum pernah terhubung');

        $new = $this->post("/alat/$d->id/token")->getSession()->get('token')['value'];
        $this->assertNull($service->authenticate($token));
        $this->assertNotNull($service->authenticate($new));
        $this->post("/alat/$d->id/status");
        $this->assertNull($service->authenticate($new));
        $this->put("/alat/$d->id", ['name' => 'Baru', 'location' => 'Lobi'])->assertRedirect();
        $this->assertSame('Lobi', $d->fresh()->location);
    }

    public function test_laporan_rekap_unduhan_dan_riwayat(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-14 06:00', 'Asia/Jakarta')); // Senin
        $e = $this->employee($this->a, '=HYPERLINK("x")');
        $this->employee($this->b, 'Orang Beta');
        [$d] = app(DeviceService::class)->register($this->a, 'Pintu');
        $qr = app(QrCardService::class)->forEmployee($this->a->id, $e->id)->token;
        foreach (['14 07:55', '14 17:00', '16 08:30', '17 08:00'] as $i => $t) { // Selasa bolos
            $this->travelTo(CarbonImmutable::parse("2026-12-$t", 'Asia/Jakarta'));
            app(ScanService::class)->handle($d, $qr, "s$i");
        }
        app(ScanService::class)->handle($d, 'SALAH', 'salah');
        $this->travelTo(CarbonImmutable::parse('2026-12-17 09:00', 'Asia/Jakarta'));

        $this->actingAs($this->user('hr', $this->a));
        $res = $this->get('/absensi?dari=2026-12-01&sampai=2026-12-31')->assertOk()->assertSee('Telat 30 menit');
        $r = $res->viewData('recap')->sole();
        $this->assertSame([3, 1, 30, 1], [$r->present, $r->late, $r->late_minutes, $r->absent]);
        $this->assertSame(1, $this->get('/absensi?dari=2026-12-01&sampai=2026-12-31&status=late')->viewData('rows')->total());

        $csv = $this->get('/absensi/unduh?dari=2026-12-14&sampai=2026-12-17')->assertOk()->streamedContent();
        $lines = explode("\n", trim($csv));
        $this->assertCount(4, $lines);
        $this->assertStringContainsString("'=HYPERLINK", $lines[1]);
        $this->assertStringContainsString('2026-12-14 07:55', $csv);
        $this->assertStringNotContainsString('Beta', $csv);

        $this->assertSame(5, $this->get('/riwayat-scan')->assertOk()->viewData('logs')->total());
        $this->get('/riwayat-scan?hasil=unknown_card')->assertOk()->assertSee('Tidak dikenal');
        $this->get('/riwayat-scan?hasil=ngawur')->assertSessionHasErrors('hasil');
        $this->get('/absensi?dari=2025-01-01&sampai=2026-12-31')->assertSessionHasErrors('dari');
        $this->get('/absensi?dari=2026-12-31&sampai=2026-12-01')->assertSessionHasErrors('sampai');

        $today = $this->get('/')->assertOk()->viewData('today');
        $this->assertSame([1, 0, 0], [$today['present'], $today['late'], $today['waiting']]);
        $this->assertSame(3, Attendance::count());
        $this->assertSame(5, ScanLog::count());
    }

    public function test_superadmin(): void
    {
        $super = $this->user('superadmin', null, 'super@example.test');
        $this->actingAs($super);
        $this->get('/')->assertOk()->assertSee('Pilih perusahaan');
        $this->get('/karyawan')->assertRedirect('/perusahaan');
        $this->post("/perusahaan/{$this->b->id}/pilih")->assertRedirect('/karyawan');
        $this->get('/karyawan')->assertOk()->assertSee('PT Beta');

        $data = ['name' => 'PT Baru', 'timezone' => 'Asia/Jayapura', 'package' => 'premium'];
        $this->post('/perusahaan', $data + ['logo' => UploadedFile::fake()->image('l.png')])->assertRedirect('/perusahaan');
        $c = Company::latest('id')->first();
        Storage::disk('public')->assertExists($c->logo);
        $access = app(TemplateAccess::class);
        $this->assertSame('premium', $access->packageOf($c->id));

        // Menyimpan tanpa mengubah paket tidak menghapus nomor pembayaran.
        $access->setPackage($c->id, 'premium', now()->addYear(), 'PAY-9');
        $this->put("/perusahaan/$c->id", $data)->assertRedirect();
        $this->assertDatabaseHas('card_packages', ['company_id' => $c->id, 'reference' => 'PAY-9']);
        $this->put("/perusahaan/$c->id", ['package' => 'free'] + $data);
        $this->assertSame('free', $access->packageOf($c->id));

        $this->post('/akun-hr', ['name' => 'Rina', 'email' => 'rina@example.test', 'company_id' => $c->id, 'password' => 'rahasia123'])->assertRedirect('/akun-hr');
        $hr = User::where('email', 'rina@example.test')->first();
        $this->assertSame(['hr', $c->id], [$hr->role, $hr->company_id]);
        $this->put("/akun-hr/$hr->id", ['name' => 'Rina B', 'email' => 'rina@example.test', 'company_id' => $c->id])->assertRedirect();
        $this->assertTrue(password_verify('rahasia123', $hr->fresh()->password));
        $this->post("/akun-hr/$super->id/status")->assertNotFound();
        foreach (['/perusahaan', '/perusahaan/tambah', "/perusahaan/$c->id", '/akun-hr', '/akun-hr/tambah', "/akun-hr/$hr->id", '/admin/name-card-templates', '/name-card/company', '/name-card'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->post("/perusahaan/$c->id/status");
        $this->post('/logout');
        $this->post('/login', ['email' => 'rina@example.test', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
    }

    public function test_ganti_password_dan_halaman_paket(): void
    {
        $u = $this->user('hr', $this->a);
        $this->actingAs($u);
        $this->get('/akun')->assertOk();
        $this->put('/akun', ['current_password' => 'salah', 'password' => 'barubaru1', 'password_confirmation' => 'barubaru1'])->assertSessionHasErrors('current_password');
        $this->put('/akun', ['current_password' => 'rahasia123', 'password' => 'barubaru1', 'password_confirmation' => 'barubaru1'])->assertSessionHasNoErrors();
        $this->assertTrue(password_verify('barubaru1', $u->fresh()->password));
        $this->get('/paket/premium/beli')->assertOk();
        $this->get('/paket/ngawur/beli')->assertNotFound();
    }
}
