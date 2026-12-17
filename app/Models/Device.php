<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Device extends Model
{
    protected $fillable = ['company_id', 'name', 'location', 'is_active'];

    protected $hidden = ['token_hash'];

    protected $attributes = ['is_active' => true];

    protected $casts = ['is_active' => 'boolean', 'last_seen_at' => 'datetime'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
