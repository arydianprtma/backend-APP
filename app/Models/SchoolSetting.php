<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $fillable = [
        'start_time',
        'end_time',
        'attendance_tolerance',
    ];
}
