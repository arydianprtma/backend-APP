<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Student extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'nis',
        'password',
        'name',
        'email',
        'phone',
        'address',
        'photo',
        'classroom_id',
        'fcm_token',
    ];

    protected $hidden = [
        'password',
    ];

    public function classroom()
    {
        return $this->belongsTo(Classroom::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function absenceRequests()
    {
        return $this->hasMany(AbsenceRequest::class);
    }
}
