<?php

namespace App\Modules\NameCard\Models;

use Illuminate\Database\Eloquent\Model;

class CardTemplateUnlock extends Model
{
    protected $fillable = ['company_id', 'card_template_id', 'reference'];
}
