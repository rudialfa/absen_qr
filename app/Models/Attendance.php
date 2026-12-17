<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'shift_id', 'work_date', 'check_in_at', 'check_out_at', 'status', 'late_minutes'];

    protected $casts = [
        'work_date' => 'date:Y-m-d',
        'check_in_at' => 'immutable_datetime',
        'check_out_at' => 'immutable_datetime',
        'late_minutes' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
