<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Attendance;
use App\Models\SchoolSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class AttendanceController extends Controller
{
    // Cek Status Absensi Hari Ini
    public function status(Request $request)
    {
        $today = Carbon::today()->toDateString();
        $attendance = Attendance::where('student_id', $request->user()->id)
            ->where('date', $today)
            ->first();

        $setting = SchoolSetting::first();

        return response()->json([
            'status' => $attendance ? ($attendance->time_out ? 'checked_out' : 'checked_in') : 'not_checked_in',
            'data' => $attendance,
            'setting' => $setting
        ]);
    }

    // Absen Masuk
    public function checkIn(Request $request)
    {
        $setting = SchoolSetting::first();
        if (!$setting) {
            return response()->json(['message' => 'Pengaturan jam belum diisi admin'], 400);
        }

        $now = Carbon::now();
        $startTime = Carbon::createFromTimeString($setting->start_time);
        $endTime = Carbon::createFromTimeString($setting->end_time);

        // Jika jam sekarang < jam masuk (misal datang kepagian) -> Boleh saja (biasanya)
        // Jika jam sekarang > jam pulang -> Tidak boleh absen masuk
        if ($now->greaterThan($endTime)) {
            return response()->json(['message' => 'Jam sekolah sudah selesai.'], 400);
        }

        // Cek Double
        $existing = Attendance::where('student_id', $request->user()->id)
            ->where('date', Carbon::today()->toDateString())
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Anda sudah absen masuk hari ini.'], 400);
        }

        $path = null;
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('attendance-photos', 'public');
        }

        $attendance = Attendance::create([
            'student_id' => $request->user()->id,
            'date' => Carbon::today()->toDateString(),
            'time_in' => $now->toTimeString(),
            'status' => 'present',
            'lat' => $request->lat,
            'long' => $request->long,
            'photo_path' => $path,
        ]);

        return response()->json([
            'message' => 'Berhasil Absen Masuk',
            'data' => $attendance
        ]);
    }

    // Absen Pulang
    public function checkOut(Request $request)
    {
        $setting = SchoolSetting::first();
        if (!$setting) {
            return response()->json(['message' => 'Pengaturan jam belum diisi admin'], 400);
        }

        $now = Carbon::now();
        // Pakai tanggal hari ini untuk jam setting
        $endTime = Carbon::createFromTimeString($setting->end_time)->setDate($now->year, $now->month, $now->day);
        $maxTime = $endTime->copy()->addMinutes($setting->attendance_tolerance);

        // Validasi Waktu
        if ($now->lessThan($endTime)) {
            return response()->json(['message' => 'Belum waktunya pulang. Jam pulang: ' . $setting->end_time], 400);
        }

        if ($now->greaterThan($maxTime)) {
            return response()->json(['message' => 'Absen pulang ditutup. Batas toleransi: ' . $maxTime->toTimeString()], 400);
        }

        // Cari record hari ini
        $attendance = Attendance::where('student_id', $request->user()->id)
            ->where('date', Carbon::today()->toDateString())
            ->first();

        if (!$attendance) {
            return response()->json(['message' => 'Anda belum absen masuk hari ini.'], 400);
        }

        if ($attendance->time_out) {
            return response()->json(['message' => 'Anda sudah absen pulang.'], 400);
        }

        $attendance->update([
            'time_out' => $now->toTimeString(),
        ]);

        return response()->json([
            'message' => 'Berhasil Absen Pulang',
            'data' => $attendance
        ]);
    }

    // History Bulan Ini
    public function history(Request $request)
    {
        $month = $request->month ?? Carbon::now()->month;
        $attendances = Attendance::where('student_id', $request->user()->id)
            ->whereMonth('date', $month)
            ->orderBy('date', 'desc')
            ->get();

        return response()->json(['data' => $attendances]);
    }

    // Summary (Ringkasan) Statistik
    public function summary(Request $request)
    {
        $month = Carbon::now()->month;
        $userId = $request->user()->id;

        $hadir = Attendance::where('student_id', $userId)
            ->whereMonth('date', $month)
            ->where('status', 'present')
            ->count();

        $izin = \App\Models\AbsenceRequest::where('student_id', $userId)
            ->whereMonth('date', $month)
            ->where('status', 'approved')
            ->where('type', 'permission')
            ->count();

        $sakit = \App\Models\AbsenceRequest::where('student_id', $userId)
            ->whereMonth('date', $month)
            ->where('status', 'approved')
            ->where('type', 'sick')
            ->count();

        $alpha = Attendance::where('student_id', $userId)
            ->whereMonth('date', $month)
            ->where('status', 'alpha')
            ->count();

        $summary = [
            'hadir' => $hadir,
            'izin' => $izin,
            'sakit' => $sakit,
            'alpha' => $alpha,
        ];

        return response()->json(['data' => $summary]);
    }
}
