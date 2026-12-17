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

    /** Terhubung dalam 5 menit terakhir. */
    public function isOnline(): bool
    {
        return $this->is_active && $this->last_seen_at?->gt(now()->subMinutes(5));
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
