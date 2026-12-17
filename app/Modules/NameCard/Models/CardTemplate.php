<?php

namespace App\Modules\NameCard\Models;

use Illuminate\Database\Eloquent\Model;

class CardTemplate extends Model
{
    /** Urutan dari paket terendah ke tertinggi. */
    public const TIERS = ['free', 'premium', 'full'];

    protected $fillable = ['slug', 'name', 'design', 'tier', 'is_active', 'sort'];

    protected $casts = ['design' => 'array', 'is_active' => 'boolean', 'sort' => 'integer'];
}
