<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = [
        'company_id', 'assigned_to', 'created_by', 'title', 'description',
        'priority', 'source', 'due_date', 'status', 'progress',
        'submitted_at', 'submission_note', 'submission_link',
        'rating', 'review_note', 'reviewed_at', 'reviewed_by',
    ];

    protected $casts = [
        'due_date' => 'date:Y-m-d',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'progress' => 'integer',
        'rating' => 'integer',
    ];

    protected $appends = ['is_overdue'];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(WorkUpdate::class)->latest();
    }

    public function isDone(): bool
    {
        return in_array($this->status, ['submitted', 'reviewed'], true);
    }

    public function getIsOverdueAttribute(): bool
    {
        return ! $this->isDone() && $this->due_date && $this->due_date->endOfDay()->isPast();
    }
}
