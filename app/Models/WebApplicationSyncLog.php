<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebApplicationSyncLog extends Model
{
    protected $fillable = [
        'web_application_id',
        'company_id',
        'user_id',
        'event',
        'endpoint_url',
        'http_method',
        'request_payload',
        'response_status',
        'response_body',
        'status',
        'error_message',
        'duration_ms',
    ];

    public function webApplication()
    {
        return $this->belongsTo(WebApplication::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
