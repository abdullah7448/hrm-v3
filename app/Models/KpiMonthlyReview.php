<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiMonthlyReview extends Model
{
    protected $fillable = ['company_id', 'user_id', 'month', 'ratings', 'note', 'on_leave', 'reviewed_by'];

    protected $casts = [
        'ratings' => 'array',
        'on_leave' => 'boolean',
    ];
}
