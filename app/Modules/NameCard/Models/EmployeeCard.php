<?php

namespace App\Modules\NameCard\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeCard extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'token', 'active', 'revoked_at'];

    protected $casts = [
        'company_id' => 'integer',
        'employee_id' => 'integer',
        'revoked_at' => 'datetime',
    ];
}
