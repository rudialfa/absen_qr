<?php

namespace App\Models;

use App\Enums\ScanResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScanLog extends Model
{
    protected $fillable = ['company_id', 'device_id', 'employee_id', 'attendance_id', 'scan_id', 'result', 'scanned_at', 'received_at'];

    protected $casts = ['result' => ScanResult::class, 'scanned_at' => 'immutable_datetime', 'received_at' => 'immutable_datetime'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }
}
