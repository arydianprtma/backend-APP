<?php

namespace App\Filament\Resources\AnnouncementResource\Pages;

use App\Filament\Resources\AnnouncementResource;
use App\Services\FcmService;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateAnnouncement extends CreateRecord
{
    protected static string $resource = AnnouncementResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        return $data;
    }

    protected function afterCreate(): void
    {
        $announcement = $this->record;

        // Only send notification if published
        if ($announcement->is_published) {

            // 1. Send to Database (History)
            $students = collect();

            if ($announcement->target === 'all') {
                $students = \App\Models\Student::all();
            } else {
                $students = \App\Models\Student::where('classroom_id', $announcement->classroom_id)->get();
            }

            if ($students->isNotEmpty()) {
                \Illuminate\Support\Facades\Notification::send(
                    $students,
                    new \App\Notifications\AnnouncementNotification($announcement)
                );
            }

            // 2. Send Push Notification (FCM)
            try {
                $fcmService = new \App\Services\FcmService();

                $title = $announcement->title;
                $body = strip_tags(substr($announcement->content, 0, 100)) . '...';

                $data = [
                    'type' => 'announcement',
                    'announcement_id' => (string) $announcement->id,
                ];

                if ($announcement->target === 'all') {
                    $fcmService->sendToTopic('announcements', $title, $body, $data);
                } else {
                    $fcmService->sendToTopic(
                        'class_' . $announcement->classroom_id,
                        $title,
                        $body,
                        $data
                    );
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('FCM Announcement Error: ' . $e->getMessage());
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
