<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class Notification extends Model
{
    use HasCompany;

    protected $fillable = ['company_id', 'user_id', 'type', 'title', 'body', 'link', 'audience_role', 'is_read'];

    protected $casts = ['is_read' => 'boolean'];

    public function scopeUnread($q)
    {
        return $q->where('is_read', false);
    }
}