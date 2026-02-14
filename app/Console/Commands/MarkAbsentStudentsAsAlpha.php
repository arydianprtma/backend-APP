<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Student;
use App\Models\Attendance;
use Carbon\Carbon;

class MarkAbsentStudentsAsAlpha extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:mark-alpha {--date= : Tanggal untuk mark alpha (format: Y-m-d)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tandai siswa yang tidak absen sebagai Alpha';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::today();

        $this->info("Memproses absensi untuk tanggal: {$date->format('Y-m-d')}");

        // Ambil semua siswa
        $students = Student::all();
        $markedCount = 0;

        foreach ($students as $student) {
            // Cek apakah siswa sudah ada record attendance hari ini
            $hasAttendance = Attendance::where('student_id', $student->id)
                ->whereDate('date', $date)
                ->exists();

            // Jika belum ada, tandai sebagai alpha
            if (!$hasAttendance) {
                Attendance::create([
                    'student_id' => $student->id,
                    'date' => $date,
                    'status' => 'alpha',
                    'checkin_time' => null,
                    'checkout_time' => null,
                ]);

                $markedCount++;
                $this->line("✓ {$student->name} - ditandai ALPHA");
            }
        }

        $this->info("\n✅ Selesai! Total {$markedCount} siswa ditandai sebagai Alpha.");

        return Command::SUCCESS;
    }
}
