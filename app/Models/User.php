<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
 protected $fillable = [
        'name',
        'email',
        'password',
        'company_id',
        'phone',     
        'is_active',
        'employment_status',
        'resume_path',      // 🟢 যুক্ত করা হলো
        'nid_path',         // 🟢 যুক্ত করা হলো
        'certificate_path', 
        'basic_salary',
        'shift_type',
        'shift_id',
        'designation', 
        'department',
        'tipsoi_identifier',
        'rfid',
        'telegram_id',
        'emp_id',             // 🟢 Notun add korlam
        'photo',              // 🟢 Notun add korlam
        'iq_pdf_path',
        'joining_date',
        'deed_paper_path',
        'kpi_template_id',
    ];

    public function kpiTemplate()
    {
        return $this->belongsTo(KpiTemplate::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function resolveShiftSchedule(): array
    {
        return Shift::resolveScheduleForUser($this);
    }

    public function company() {
    return $this->belongsTo(Company::class);
    }

    public function candidateProfile() {
        return $this->hasOne(Candidate::class);
    }

    protected $appends = ['is_admin'];

    public function getIsAdminAttribute()
    {
        return $this->hasRole('Company Admin') || $this->hasRole('Admin');
    }

    public function isFrozen(): bool
    {
        return ! $this->is_active || in_array($this->employment_status, ['fired', 'resigned'], true);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
