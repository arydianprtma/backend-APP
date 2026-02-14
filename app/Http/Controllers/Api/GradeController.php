<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Grade;
use Illuminate\Support\Facades\Auth;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $studentId = $request->user()->id;

        // Ambil semua nilai siswa ini, beserta relasi Subject dan Teacher
        $grades = Grade::with(['subject', 'teacher'])
            ->where('student_id', $studentId)
            ->orderBy('created_at', 'desc')
            ->get();

        // Grouping berdasarkan Mata Pelajaran
        $grouped = $grades->groupBy(function ($item) {
            return $item->subject->name ?? 'Lainnya';
        });

        $result = [];

        foreach ($grouped as $subjectName => $items) {
            $scores = $items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'type' => $item->type, // UH, UTS, UAS, dll
                    'score' => $item->score,
                    'teacher' => $item->teacher->name ?? '-',
                    'date' => $item->created_at->format('d/m/Y'),
                ];
            })->values();

            $result[] = [
                'subject_name' => $subjectName,
                'grades' => $scores
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => $result
        ]);
    }
}
