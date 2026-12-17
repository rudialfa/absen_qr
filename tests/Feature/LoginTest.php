<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CardTemplateSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CardTemplateSeeder::class, DemoSeeder::class]);
    }

    private function login(string $email, string $password = 'password')
    {
        return $this->post('/login', ['email' => $email, 'password' => $password]);
    }

    public function test_hr_dan_superadmin(): void
    {
        $this->get('/name-card')->assertRedirect('/login');
        $this->login('hr@example.test', 'salah')->assertSessionHasErrors('email');
        $this->login('hr@example.test')->assertRedirect('/name-card');
        $this->get('/')->assertOk()->assertSee('PT Contoh Sejahtera')->assertDontSee('Kelola template');
        $this->get('/name-card')->assertOk()->assertSee('Abi');
        $this->post('/logout')->assertRedirect('/login');

        $this->login('superadmin@example.test')->assertRedirect('/');
        $this->get('/')->assertSee('Kelola template');
        $this->get('/name-card/company')->assertOk()->assertSee('PT Contoh Sejahtera');
    }

    public function test_akun_dinonaktifkan_saat_masih_login(): void
    {
        $this->login('hr@example.test');
        $this->get('/name-card')->assertOk();
        User::where('email', 'hr@example.test')->first()->forceFill(['is_active' => false])->save();
        $this->app['auth']->forgetGuards();
        $this->get('/name-card')->assertForbidden();
    }

    public function test_akun_tanpa_akses_ditolak(): void
    {
        $hr = User::where('email', 'hr@example.test')->first();
        $hr->forceFill(['role' => 'karyawan'])->save();
        $this->login('hr@example.test')->assertSessionHasErrors('email');
        $hr->forceFill(['role' => 'hr', 'is_active' => false])->save();
        $this->login('hr@example.test')->assertSessionHasErrors('email');
        $hr->forceFill(['is_active' => true])->save();
        $hr->company->update(['is_active' => false]);
        $this->login('hr@example.test')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_tidak_bisa_diisi_lewat_form_dan_paket_manual(): void
    {
        $u = new User(['name' => 'x', 'role' => 'superadmin', 'company_id' => 1]);
        $this->assertNull($u->role);
        $this->assertNull($u->company_id);

        $id = User::where('email', 'hr@example.test')->value('company_id');
        $this->artisan('package:set', ['company' => $id, 'package' => 'full'])->assertSuccessful();
        $this->login('hr@example.test');
        $this->get('/name-card')->assertDontSee('Terkunci');
        $this->artisan('package:set', ['company' => 999, 'package' => 'full'])->assertFailed();
    }
}
