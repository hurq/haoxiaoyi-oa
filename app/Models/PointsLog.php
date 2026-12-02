<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PointsLog extends Model
{
    protected $table = 'points_log';

    protected $fillable = ['company_id', 'employee_id', 'work_date', 'type', 'points', 'note'];

    protected $casts = ['work_date' => 'date'];
}
