<?php

namespace App\Modules\NameCard\Models;

use Illuminate\Database\Eloquent\Model;

class CardDesign extends Model
{
    protected $fillable = ['company_id', 'card_template_id', 'name', 'design'];

    protected $casts = ['design' => 'array', 'company_id' => 'integer'];
}
