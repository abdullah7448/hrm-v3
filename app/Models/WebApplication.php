<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WebApplication extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'app_url',
        'webhook_url',
        'http_method',
        'api_key',
        'api_secret',
        'auth_type',
        'auth_header_name',
        'custom_headers',
        'timeout_seconds',
        'sync_on_create',
        'sync_on_update',
        'sync_on_delete',
        'is_active',
        'description',
        'last_synced_at',
        'last_sync_status',
        'last_sync_error',
    ];

    protected function casts(): array
    {
        return [
            'custom_headers' => 'array',
            'timeout_seconds' => 'integer',
            'sync_on_create' => 'boolean',
            'sync_on_update' => 'boolean',
            'sync_on_delete' => 'boolean',
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_web_application')
            ->withTimestamps();
    }

    public function syncLogs()
    {
        return $this->hasMany(WebApplicationSyncLog::class);
    }

    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'web-app';
        $slug = $base;
        $counter = 1;

        while (
            static::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }

    public static function generateApiKey(): string
    {
        return 'hrm_' . Str::random(40);
    }
}
