<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Services\DeviceService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(DeviceService $devices): void
    {
        if (User::where('email', 'hr@example.test')->exists()) {
            return;
        }

        $company = Company::create([
            'name' => 'PT Contoh Sejahtera', 'address' => 'Jl. Contoh No. 12, Kota Contoh',
            'phone' => '(000) 000-0000', 'website' => 'contoh.example',
        ]);
        $pagi = $company->shifts()->create(['name' => 'Pagi', 'start_time' => '08:00', 'end_time' => '17:00', 'late_tolerance_minutes' => 10, 'work_days' => [1, 2, 3, 4, 5]]);
        $malam = $company->shifts()->create(['name' => 'Malam', 'start_time' => '22:00', 'end_time' => '06:00', 'late_tolerance_minutes' => 10, 'work_days' => [1, 2, 3, 4, 5]]);

        foreach ([['EMP001', 'Abi', 'Staf IT', 'Teknologi', $pagi], ['EMP002', 'Budi', 'Operator', 'Produksi', $malam], ['EMP003', 'Sari', 'Kasir', 'Keuangan', $pagi]] as [$code, $name, $position, $department, $shift]) {
            Employee::create(['company_id' => $company->id, 'shift_id' => $shift->id, 'employee_code' => $code, 'name' => $name, 'position' => $position, 'department' => $department]);
        }

        $this->user('HR Contoh', 'hr@example.test', Role::HR, $company->id);
        $this->user('Superadmin', 'superadmin@example.test', Role::SUPERADMIN, null);
        [, $token] = $devices->register($company, 'Alat Pintu Depan', 'Lobi');

        $this->command?->info('Login contoh: hr@example.test dan superadmin@example.test, password: password');
        $this->command?->info("Token alat contoh (catat, hanya tampil sekali): {$token}");
    }

    private function user(string $name, string $email, string $role, ?int $companyId): void
    {
        (new User(['name' => $name, 'email' => $email, 'password' => 'password']))
            ->forceFill(['role' => $role, 'company_id' => $companyId])->save();
    }
}
