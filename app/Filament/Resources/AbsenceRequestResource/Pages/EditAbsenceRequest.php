<?php

namespace App\Filament\Resources\AbsenceRequestResource\Pages;

use App\Filament\Resources\AbsenceRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAbsenceRequest extends EditRecord
{
    protected static string $resource = AbsenceRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $request = $this->record;

        // Only send notification if status is approved or rejected
        if (in_array($request->status, ['approved', 'rejected'])) {
            try {
                $student = $request->student;

                if ($student && $student->fcm_token) {
                    $fcmService = new \App\Services\FcmService();

                    $title = $request->status === 'approved'
                        ? 'Izin Disetujui'
                        : 'Izin Ditolak';

                    $body = $request->status === 'approved'
                        ? "Pengajuan izin Anda untuk tanggal {$request->date} telah disetujui."
                        : "Pengajuan izin Anda untuk tanggal {$request->date} ditolak. Alasan: " . ($request->admin_note ?? 'Tidak ada alasan');

                    $data = [
                        'type' => 'absence_request',
                        'request_id' => (string) $request->id,
                        'status' => $request->status,
                    ];

                    $fcmService->sendToStudent($student, $title, $body, $data);
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('FCM Absence Request Error: ' . $e->getMessage());
            }
        }
    }
}
