<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'upsale_logs'  => 'array',
        'fine_logs'    => 'array',
        'advance_logs' => 'array',
    ];
}