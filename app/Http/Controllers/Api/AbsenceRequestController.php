<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbsenceRequest;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class AbsenceRequestController extends Controller
{
    // Get daftar mata pelajaran berdasarkan jadwal hari ini untuk kelas siswa
    public function subjects(Request $request)
    {
        $user = $request->user();

        if (!$user->classroom_id) {
            return response()->json(['data' => []]);
        }

        $days = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu'
        ];
        $dayName = $days[Carbon::now()->format('l')];

        $schedules = Schedule::where('classroom_id', $user->classroom_id)
            ->where('day', $dayName)
            ->with('subject')
            ->orderBy('start_time')
            ->get();

        $subjects = $schedules->map(function ($schedule) {
            return [
                'id' => $schedule->subject->id,
                'name' => $schedule->subject->name,
                'schedule_id' => $schedule->id,
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
            ];
        })->unique('id')->values();

        return response()->json(['data' => $subjects]);
    }

    // Submit pengajuan izin/sakit dari mobile app
    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'type' => 'required|in:permission,sick',
            'reason' => 'required|string',
            'subject_id' => 'nullable|exists:subjects,id',
            'attachment' => 'nullable|image|max:2048', // Max 2MB
        ]);

        $user = $request->user();

        $data = [
            'student_id' => $user->id,
            'subject_id' => $request->subject_id,
            'date' => $request->date,
            'type' => $request->type,
            'reason' => $request->reason,
            'status' => 'pending',
        ];

        // Upload attachment jika ada
        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('absence_attachments', 'public');
            $data['attachment'] = $path;
        }

        $absenceRequest = AbsenceRequest::create($data);
        $absenceRequest->load('subject');

        return response()->json([
            'message' => 'Pengajuan berhasil dikirim',
            'data' => $absenceRequest,
        ], 201);
    }

    // Get history pengajuan siswa
    public function index(Request $request)
    {
        $user = $request->user();

        $requests = AbsenceRequest::where('student_id', $user->id)
            ->with('subject')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $requests]);
    }

    // Get detail pengajuan
    public function show($id)
    {
        $request = AbsenceRequest::with('subject')->findOrFail($id);
        return response()->json(['data' => $request]);
    }
}
