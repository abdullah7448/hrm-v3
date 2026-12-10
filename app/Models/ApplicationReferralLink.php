<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApplicationReferralLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'user_id',
        'person_name',
        'role_label',
        'slug',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function candidates()
    {
        return $this->hasMany(Candidate::class, 'referral_link_id');
    }

    public static function generateUniqueSlug(int $companyId, string $personName): string
    {
        $base = Str::slug($personName) ?: 'ref';
        $base = Str::limit($base, 100, '');
        $slug = $base;
        $counter = 2;

        while (static::where('company_id', $companyId)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
