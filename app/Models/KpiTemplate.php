<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiTemplate extends Model
{
    protected $fillable = ['company_id', 'key', 'name', 'input_mode', 'fields', 'metrics', 'sort'];

    protected $casts = [
        'fields' => 'array',
        'metrics' => 'array',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isManagerRated(): bool
    {
        return $this->input_mode === 'manager_rating';
    }
}
