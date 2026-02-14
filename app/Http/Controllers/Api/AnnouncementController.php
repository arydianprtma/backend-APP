<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnnouncementController extends Controller
{
    // Get all announcements for logged-in student
    public function index(Request $request)
    {
        $user = $request->user();

        $announcements = Announcement::where('is_published', true)
            ->where(function ($query) use ($user) {
                $query->where('target', 'all')
                    ->orWhere(function ($q) use ($user) {
                        $q->where('target', 'specific_class')
                            ->where('classroom_id', $user->classroom_id);
                    });
            })
            ->orderBy('priority', 'desc')
            ->orderBy('published_at', 'desc')
            ->get();

        $data = $announcements->map(function ($announcement) use ($user) {
            return [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'content' => $announcement->content,
                'priority' => $announcement->priority,
                'published_at' => $announcement->published_at?->format('Y-m-d H:i:s'),
                'is_read' => $announcement->isReadBy($user->id),
            ];
        });

        $unread_count = $data->where('is_read', false)->count();

        return response()->json([
            'data' => $data,
            'unread_count' => $unread_count,
        ]);
    }

    // Mark announcement as read
    public function markAsRead(Request $request, $id)
    {
        $user = $request->user();
        $announcement = Announcement::findOrFail($id);

        // Add to readers if not already read
        if (!$announcement->isReadBy($user->id)) {
            DB::table('announcement_reads')->insert([
                'announcement_id' => $announcement->id,
                'student_id' => $user->id,
                'read_at' => now(),
            ]);
        }

        return response()->json(['message' => 'Marked as read']);
    }

    // Get unread count
    public function unreadCount(Request $request)
    {
        $user = $request->user();

        $totalAnnouncements = Announcement::where('is_published', true)
            ->where(function ($query) use ($user) {
                $query->where('target', 'all')
                    ->orWhere(function ($q) use ($user) {
                        $q->where('target', 'specific_class')
                            ->where('classroom_id', $user->classroom_id);
                    });
            })
            ->count();

        $readCount = DB::table('announcement_reads')
            ->where('student_id', $user->id)
            ->whereIn('announcement_id', function ($query) use ($user) {
                $query->select('id')
                    ->from('announcements')
                    ->where('is_published', true)
                    ->where(function ($q) use ($user) {
                        $q->where('target', 'all')
                            ->orWhere(function ($subQ) use ($user) {
                                $subQ->where('target', 'specific_class')
                                    ->where('classroom_id', $user->classroom_id);
                            });
                    });
            })
            ->count();

        $unreadCount = $totalAnnouncements - $readCount;

        return response()->json(['unread_count' => $unreadCount]);
    }
}
