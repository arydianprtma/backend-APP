<?php

namespace App\Notifications;

use App\Models\AbsenceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AbsenceStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $absenceRequest;
    public $status; // 'approved' or 'rejected'
    public $note;

    public function __construct(AbsenceRequest $absenceRequest, string $status, ?string $note = null)
    {
        $this->absenceRequest = $absenceRequest;
        $this->status = $status;
        $this->note = $note;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $typeLabel = $this->absenceRequest->type === 'sick' ? 'Sakit' : 'Izin';
        $date = $this->absenceRequest->date->format('d/m/Y');

        $title = $this->status === 'approved'
            ? 'Pengajuan Disetujui'
            : 'Pengajuan Ditolak';

        $body = $this->status === 'approved'
            ? "Pengajuan {$typeLabel} tanggal {$date} telah disetujui."
            : "Pengajuan {$typeLabel} tanggal {$date} ditolak." . ($this->note ? " Catatan: {$this->note}" : "");

        return [
            'type' => 'absence_status',
            'id' => $this->absenceRequest->id,
            'title' => $title,
            'body' => $body,
            'data' => [
                'status' => $this->status,
                'request_id' => $this->absenceRequest->id,
                'note' => $this->note,
            ],
            'created_at' => now(),
        ];
    }
}
