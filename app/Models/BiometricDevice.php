<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiometricDevice extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'cloud_id',
        'serial_number',
        'device_id_number',
        'model_name',
        'firmware_version',
        'mac_address',
        'ip_address',
        'location',
        'protocol',
        'is_active',
        'is_online',
        'last_seen_at',
        'last_punch_at',
        'total_users_on_device',
        'total_logs_on_device',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_online' => 'boolean',
            'last_seen_at' => 'datetime',
            'last_punch_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function logs()
    {
        return $this->hasMany(BiometricLog::class);
    }
}
