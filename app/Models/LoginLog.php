<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginLog extends Model
{
    protected $fillable = [
        'company_id', 'user_id', 'identifier', 'success', 'fail_reason',
        'ip', 'country', 'region', 'user_agent', 'device_type', 'browser', 'os',
        'is_anomalous', 'anomaly_reason',
    ];

    protected $casts = ['success' => 'boolean', 'is_anomalous' => 'boolean'];
}
