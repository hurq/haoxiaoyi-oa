<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $fillable = ['name', 'code', 'contact_phone', 'address', 'plan', 'status', 'trial_ends_at', 'activated_at'];

    protected $casts = [
        'trial_ends_at' => 'date',
        'activated_at' => 'datetime',
    ];

    public function setting()
    {
        return $this->hasOne(CompanySetting::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    public function roles()
    {
        return $this->hasMany(Role::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
