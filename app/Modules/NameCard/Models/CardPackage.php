<?php

namespace App\Modules\NameCard\Models;

use Illuminate\Database\Eloquent\Model;

class CardPackage extends Model
{
    protected $fillable = ['company_id', 'package', 'expires_at', 'reference'];

    protected $casts = ['expires_at' => 'datetime'];
}
