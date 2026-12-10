<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkUpdate extends Model
{
    protected $fillable = ['company_id', 'user_id', 'task_id', 'date', 'content', 'progress'];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'progress' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
