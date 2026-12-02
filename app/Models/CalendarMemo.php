<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarMemo extends Model
{
    protected $fillable = ['company_id', 'user_id', 'memo_date', 'title', 'content', 'color'];

    protected $casts = ['memo_date' => 'date'];
}
