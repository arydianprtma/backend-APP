<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Schedule;
use App\Models\SubjectAttendance;
use Carbon\Carbon;

class ScheduleController extends Controller
{
    public function today(Request $request)
    {
        $user = $request->user();

        // Cek Siswa punya kelas atau tidak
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

        $data = $schedules->map(function ($schedule) use ($user) {
            $isAttended = SubjectAttendance::where('student_id', $user->id)
                ->where('schedule_id', $schedule->id)
                ->where('date', Carbon::today()->toDateString())
                ->exists();

            // Check if current time is within schedule range
            $now = Carbon::now();
            // Create Carbon instance for today with schedule time
            $start = Carbon::createFromTimeString($schedule->start_time);
            $end = Carbon::createFromTimeString($schedule->end_time);

            // Handle cross-midnight if needed, but assuming school hours are within same day
            $canAttend = $now->between($start, $end);

            return [
                'id' => $schedule->id,
                'subject' => $schedule->subject->name,
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
                'is_attended' => $isAttended,
                'can_attend' => $canAttend,
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function attend(Request $request, $scheduleId)
    {
        $user = $request->user();
        $schedule = Schedule::findOrFail($scheduleId);

        // Validasi Kelas
        if ($schedule->classroom_id != $user->classroom_id) {
            return response()->json(['message' => 'Jadwal tidak sesuai kelas Anda'], 403);
        }

        // Cek Sudah Absen
        $existing = SubjectAttendance::where('student_id', $user->id)
            ->where('schedule_id', $scheduleId)
            ->where('date', Carbon::today()->toDateString())
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Anda sudah absen mata pelajaran ini'], 400);
        }

        // Cek Waktu
        $now = Carbon::now();
        $start = Carbon::createFromTimeString($schedule->start_time);
        $end = Carbon::createFromTimeString($schedule->end_time);

        if (!$now->between($start, $end)) {
            return response()->json(['message' => 'Sekarang bukan waktunya absen untuk mapel ini'], 400);
        }

        SubjectAttendance::create([
            'student_id' => $user->id,
            'schedule_id' => $schedule->id,
            'date' => Carbon::today()->toDateString(),
            'time' => $now->toTimeString(),
            'status' => 'present',
        ]);

        return response()->json(['message' => 'Berhasil absen mata pelajaran']);
    }

    public function subjectSummary(Request $request)
    {
        $user = $request->user();

        // Ambil semua jadwal mapel yang ada untuk kelas user
        if (!$user->classroom_id) {
            return response()->json(['data' => []]);
        }

        $schedules = Schedule::where('classroom_id', $user->classroom_id)
            ->with('subject')
            ->get();

        // Group by subject
        $subjectStats = [];
        foreach ($schedules as $schedule) {
            $subjectId = $schedule->subject_id;
            $subjectName = $schedule->subject->name;

            if (!isset($subjectStats[$subjectId])) {
                $subjectStats[$subjectId] = [
                    'subject_id' => $subjectId,
                    'subject_name' => $subjectName,
                    'present' => 0,
                    'permission' => 0,
                    'sick' => 0,
                    'alpha' => 0,
                    'total' => 0,
                ];
            }

            // Count attendance for this schedule
            $attendances = SubjectAttendance::where('student_id', $user->id)
                ->where('schedule_id', $schedule->id)
                ->get();

            foreach ($attendances as $attendance) {
                $subjectStats[$subjectId][$attendance->status]++;
                $subjectStats[$subjectId]['total']++;
            }
        }

        return response()->json(['data' => array_values($subjectStats)]);
    }
}
