<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\AbsenceRequestController;
use App\Http\Controllers\Api\AnnouncementController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/schedules/today', [ScheduleController::class, 'today']);
    Route::post('/schedules/{id}/attend', [ScheduleController::class, 'attend']);
    Route::get('/subject-attendance/summary', [ScheduleController::class, 'subjectSummary']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/profile', [ProfileController::class, 'update']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Grades (Nilai)
    Route::get('/grades', [GradeController::class, 'index']);

    // Attendance (Absensi)
    Route::get('/attendance/status', [AttendanceController::class, 'status']);
    Route::get('/attendances/history', [AttendanceController::class, 'history']);
    Route::post('/attendance/checkin', [AttendanceController::class, 'checkIn']);
    Route::post('/attendance/checkout', [AttendanceController::class, 'checkOut']);
    Route::get('/attendance/history', [AttendanceController::class, 'history']);
    Route::get('/attendance/summary', [AttendanceController::class, 'summary']);

    // Absence Request Routes (Pengajuan Izin/Sakit)
    Route::get('/absence-request/subjects', [AbsenceRequestController::class, 'subjects']);
    Route::post('/absence-request', [AbsenceRequestController::class, 'store']);
    Route::get('/absence-request', [AbsenceRequestController::class, 'index']);
    Route::get('/absence-request/{id}', [AbsenceRequestController::class, 'show']);

    // Announcement Routes (Pengumuman)
    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::post('/announcements/{id}/read', [AnnouncementController::class, 'markAsRead']);
    Route::get('/announcements/unread/count', [AnnouncementController::class, 'unreadCount']);

    // FCM Token
    Route::post('/fcm-token', function (Request $request) {
        $request->user()->update(['fcm_token' => $request->fcm_token]);
        return response()->json(['message' => 'FCM token updated']);
    });
    // Notifications API
    Route::get('/notifications', [\App\Http\Controllers\Api\NotificationController::class, 'index']);
    Route::get('/notifications/unread', [\App\Http\Controllers\Api\NotificationController::class, 'unread']);
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\Api\NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [\App\Http\Controllers\Api\NotificationController::class, 'markAllAsRead']);
});

Route::get('/', function () {
    return response()->json(['status' => 'API Ready', 'message' => 'Silakan gunakan endpoint /login']);
});

Route::get('/test', function () {
    return response()->json([
        'message' => 'API Absensi wokeh!',
        'time' => now()->toDateTimeString()
    ]);
});

Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
