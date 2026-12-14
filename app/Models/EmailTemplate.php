<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    public const DEFAULT_SUBJECT = 'Important Notice';

    public const DEFAULT_BODY = "Hello {name},\n\nThis is a notification from the HR team.\n\nBest regards.";

    protected $fillable = [
        'company_id',
        'key',
        'subject',
        'body',
    ];

    /** The company's own template, falling back to the platform default (company_id = NULL). */
    public static function forCompany(?int $companyId, string $key = 'employee_mail'): ?self
    {
        return ($companyId ? static::where('company_id', $companyId)->where('key', $key)->first() : null)
            ?? static::whereNull('company_id')->where('key', $key)->first();
    }
}
