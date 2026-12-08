<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = ['name', 'parent_id', 'company_id'];

    // Sub-departments ber korar jonno relation
    public function subDepartments()
    {
        return $this->hasMany(Department::class, 'parent_id');
    }
    
    // Parent department ber korar jonno relation
    public function parent()
    {
        return $this->belongsTo(Department::class, 'parent_id');
    }
}