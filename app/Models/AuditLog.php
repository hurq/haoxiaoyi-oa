<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['company_id', 'user_id', 'action', 'subject_type', 'subject_id', 'ip', 'properties', 'created_at'];

    protected $casts = ['properties' => 'array', 'created_at' => 'datetime'];
}
