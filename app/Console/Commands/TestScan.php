<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\Employee;
use App\Modules\NameCard\Services\QrCardService;
use App\Services\ScanService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Mencoba absen tanpa ESP32. Hasilnya tercatat sebagai absen sungguhan. */
class TestScan extends Command
{
    protected $signature = 'scan:tes {kode : ID karyawan, misalnya EMP001} {--perusahaan=1 : ID perusahaan}';

    protected $description = 'Mencoba scan QR karyawan tanpa alat';

    public function handle(QrCardService $cards, ScanService $scans): int
    {
        $company = (int) $this->option('perusahaan');
        $employee = Employee::where('company_id', $company)->where('employee_code', $this->argument('kode'))->first();
        $device = Device::with('company')->where('company_id', $company)->where('is_active', true)->first();

        if (! $employee || ! $device) {
            $this->error($employee ? 'Perusahaan ini belum punya alat aktif.' : 'Karyawan tidak ditemukan.');

            return self::FAILURE;
        }
        // Karyawan nonaktif tidak boleh mendapat QR baru hanya karena dites.
        $qr = $employee->is_active ? $cards->forEmployee($company, $employee->id)->token : 'nonaktif';
        $log = $scans->handle($device, $qr, 'tes-'.Str::uuid());
        $text = "{$employee->name}: {$log->result->message()}";
        $log->result->accepted() ? $this->info($text.' (LED hijau)') : $this->warn($text.' (LED merah)');

        return self::SUCCESS;
    }
}
