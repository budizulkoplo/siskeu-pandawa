<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrisWorkDay extends Model
{
    protected $table = 'hris_work_days';

    protected $fillable = [
        'day_of_week',
        'day_name',
        'is_workday',
        'start_time',
        'end_time',
    ];

    protected $casts = [
        'is_workday' => 'boolean',
    ];
}
