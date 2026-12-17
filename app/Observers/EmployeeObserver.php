<?php

namespace App\Observers;

use App\Models\Employee;
use App\Modules\NameCard\Services\QrCardService;

/** Karyawan keluar atau dihapus: QR langsung tidak berlaku. Aktif lagi = QR baru saat kartu dicetak. */
class EmployeeObserver
{
    public function __construct(private QrCardService $cards) {}

    public function updated(Employee $employee): void
    {
        if ($employee->wasChanged('is_active') && ! $employee->is_active) {
            $this->cards->revoke($employee->company_id, $employee->id);
        }
    }

    public function deleted(Employee $employee): void
    {
        $this->cards->revoke($employee->company_id, $employee->id);
    }
}
