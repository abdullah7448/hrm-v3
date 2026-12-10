<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiSetting extends Model
{
    protected $fillable = ['company_id', 'rules'];

    protected $casts = ['rules' => 'array'];
}
