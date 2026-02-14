<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule untuk auto mark alpha setiap hari jam 23:59
Schedule::command('attendance:mark-alpha')
    ->dailyAt('23:59')
    ->timezone('Asia/Jakarta')
    ->onSuccess(function () {
        \Illuminate\Support\Facades\Log::info('✅ Auto mark alpha berhasil dijalankan');
    })
    ->onFailure(function () {
        \Illuminate\Support\Facades\Log::error('❌ Auto mark alpha gagal dijalankan');
    });

// Pengingat absensi masuk (Senin-Jumat jam 06:45)
Schedule::command('attendance:remind morning')
    ->weekdays()
    ->dailyAt('06:45')
    ->timezone('Asia/Jakarta');

// Pengingat absensi pulang (Senin-Jumat jam 15:30)
Schedule::command('attendance:remind afternoon')
    ->weekdays()
    ->dailyAt('15:30')
    ->timezone('Asia/Jakarta');
