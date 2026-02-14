<?php

namespace App\Console\Commands;

use App\Services\FcmService;
use Illuminate\Console\Command;

class SendAttendanceReminder extends Command
{
    protected $signature = 'attendance:remind {type : morning or afternoon}';
    protected $description = 'Send attendance reminder notification to all students';

    public function handle()
    {
        $type = $this->argument('type');

        try {
            $fcm = new FcmService();

            if ($type === 'morning') {
                $fcm->sendToTopic(
                    'announcements', // All students subscribe to this
                    'Pengingat Absensi Masuk',
                    'Selamat pagi! Jangan lupa absen masuk hari ini.',
                    ['type' => 'attendance_reminder', 'reminder_type' => 'morning']
                );
                $this->info('Morning attendance reminder sent!');
            } elseif ($type === 'afternoon') {
                $fcm->sendToTopic(
                    'announcements',
                    'Pengingat Absensi Pulang',
                    'Waktunya absen pulang. Jangan lupa ya!',
                    ['type' => 'attendance_reminder', 'reminder_type' => 'afternoon']
                );
                $this->info('Afternoon attendance reminder sent!');
            } else {
                $this->error('Invalid type. Use "morning" or "afternoon".');
                return 1;
            }

            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to send reminder: ' . $e->getMessage());
            return 1;
        }
    }
}
