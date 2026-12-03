<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class PunchLocation extends Model
{
    use HasCompany;

    protected $fillable = ['company_id', 'name', 'lat', 'lng', 'radius_m', 'enabled', 'sort'];

    protected $casts = [
        'lat' => 'decimal:7',
        'lng' => 'decimal:7',
        'radius_m' => 'integer',
        'enabled' => 'boolean',
    ];

    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'employee_punch_location', 'punch_location_id', 'employee_id')
            ->withTimestamps();
    }
}
