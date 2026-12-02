<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserDevice extends Model
{
    protected $fillable = ['user_id', 'fingerprint', 'device_type', 'first_seen_at', 'last_seen_at', 'trusted', 'hit_count'];

    protected $casts = ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'trusted' => 'boolean', 'hit_count' => 'integer'];
}
