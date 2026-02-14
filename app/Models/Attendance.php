<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = [
        'student_id',
        'date',
        'time_in',
        'time_out',
        'status',
        'lat',
        'long',
        'photo_path',
        'note',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
