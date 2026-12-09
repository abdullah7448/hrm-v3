<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiometricLog extends Model
{
    protected $fillable = [
        'company_id',
        'biometric_device_id',
        'user_id',
        'cloud_id',
        'enroll_id',
        'punch_time',
        'verify_mode',
        'in_out_mode',
        'status',
        'message',
        'raw_payload',
    ];

    protected function casts(): array
    {
        return [
            'punch_time' => 'datetime',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function device()
    {
        return $this->belongsTo(BiometricDevice::class, 'biometric_device_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
