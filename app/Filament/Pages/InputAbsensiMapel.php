<?php

namespace App\Filament\Pages;

use App\Models\Classroom;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\SubjectAttendance;
use App\Models\SchoolSetting;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Form;
use Carbon\Carbon;

class InputAbsensiMapel extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-pencil-square';
    protected static ?string $navigationLabel = 'Input Absensi Mapel';
    protected static ?string $title = 'Input Absensi Mata Pelajaran';
    protected static ?string $navigationGroup = 'Akademik';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.input-absensi-mapel';

    public ?array $data = [];
    public $students = [];
    public $attendanceData = [];

    public function mount(): void
    {
        $this->form->fill([
            'date' => now()->format('Y-m-d'),
        ]);

        $this->students = collect([]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('classroom_id')
                    ->label('Kelas')
                    ->options(Classroom::all()->pluck('name', 'id'))
                    ->required()
                    ->live()
                    ->afterStateUpdated(function () {
                        $this->data['schedule_id'] = null;
                        $this->students = collect([]);
                        $this->attendanceData = [];
                    }),

                Select::make('schedule_id')
                    ->label('Mata Pelajaran')
                    ->options(function (callable $get) {
                        $classId = $get('classroom_id');
                        if (!$classId)
                            return [];

                        $query = Schedule::where('classroom_id', $classId)
                            ->with('subject');

                        $user = Auth::user();
                        if ($user->isTeacher()) {
                            $query->where('teacher_id', $user->id);
                        }

                        return $query->get()->mapWithKeys(function ($schedule) {
                            return [$schedule->id => $schedule->subject->name . ' (' . $schedule->day . ' ' . substr($schedule->start_time, 0, 5) . ')'];
                        });
                    })
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn() => $this->loadStudents()),

                DatePicker::make('date')
                    ->label('Tanggal')
                    ->required()
                    ->default(now())
                    ->maxDate(now())
                    ->live()
                    ->afterStateUpdated(fn() => $this->loadStudents()),
            ])
            ->statePath('data')
            ->columns(3);
    }

    public $disabledStudents = [];

    public function loadStudents()
    {
        $classId = $this->data['classroom_id'] ?? null;
        $scheduleId = $this->data['schedule_id'] ?? null;
        $date = $this->data['date'] ?? now();
        $dateCarbon = Carbon::parse($date)->format('Y-m-d');

        if (!$classId || !$scheduleId) {
            $this->students = collect([]);
            return;
        }

        // Ambil siswa beserta data absensi harian mereka pada tanggal tersebut
        $this->students = Student::where('classroom_id', $classId)
            ->with([
                'attendances' => function ($query) use ($dateCarbon) {
                    $query->whereDate('date', $dateCarbon);
                }
            ])
            ->orderBy('name')
            ->get();

        $this->attendanceData = [];
        $this->disabledStudents = [];

        foreach ($this->students as $student) {
            // 1. Cek User Input Sebelumnya (Existing Data Mapel)
            $existing = SubjectAttendance::where('student_id', $student->id)
                ->where('schedule_id', $scheduleId)
                ->whereDate('date', $dateCarbon)
                ->first();

            $daily = $student->attendances->first();

            // Tentukan apakah input harus dikunci (Disabled)
            // Jika siswa BELUM Check-In harian (null) atau statusnya Alpha, 
            // maka Guru TIDAK BISA mengabsen mereka (auto Alpha).
            // Kecuali jika Izin/Sakit (valid), status otomatis mengikuti.

            $isAbsentDaily = !$daily || $daily->status == 'alpha';

            if ($isAbsentDaily) {
                $this->disabledStudents[$student->id] = true;
                $defaultStatus = 'alpha';
            } elseif ($daily->status == 'permission') {
                $this->disabledStudents[$student->id] = true; // Terkunci di Izin
                $defaultStatus = 'permission';
            } elseif ($daily->status == 'sick') {
                $this->disabledStudents[$student->id] = true; // Terkunci di Sakit
                $defaultStatus = 'sick';
            } else {
                // Hadir / Late -> Guru bisa ubah (misal ternyata bolos mapel)
                $defaultStatus = 'present';
            }

            if ($existing) {
                // Gunakan data yang sudah tersimpan
                $this->attendanceData[$student->id] = $existing->status;
            } else {
                // Gunakan default logic
                $this->attendanceData[$student->id] = $defaultStatus;
            }
        }
    }

    public function save()
    {
        $scheduleId = $this->data['schedule_id'] ?? null;
        $date = $this->data['date'] ?? now(); // string or Carbon
        $dateObj = Carbon::parse($date);

        if (!$scheduleId) {
            Notification::make()->title('Pilih Jadwal Terlebih Dahulu')->danger()->send();
            return;
        }

        if ($this->students->isEmpty()) {
            Notification::make()->title('Tidak ada siswa di kelas ini')->warning()->send();
            return;
        }

        $user = Auth::user();
        $schedule = Schedule::find($scheduleId);

        // 1. Validasi Guru Pengampu
        if ($user->isTeacher() && $schedule->teacher_id != $user->id) {
            Notification::make()->title('Anda tidak mengampu jadwal ini')->danger()->send();
            return;
        }

        // 2. Validasi Waktu Toleransi (Hanya berlaku untuk input HARI INI)
        if ($dateObj->isToday()) {
            $setting = SchoolSetting::first();
            // Default 60 menit toleransi jika setting null
            $tolerance = $setting ? $setting->attendance_tolerance : 60;

            // Batas waktu = Jam Selesai + Toleransi
            $endTime = Carbon::createFromTimeString($schedule->end_time);
            $limitTime = $endTime->copy()->addMinutes($tolerance);

            // Cek jika sekarang sudah lewat batas waktu
            // Note: Kita gunakan waktu server
            if (now()->greaterThan($limitTime)) {
                // Opsional: Blokir total atau hanya warning?
                // User bilang "maka ada waktu toleransi", implying "setelah itu ditolak"
                Notification::make()
                    ->title('Waktu Input Absensi Sudah Lewat')
                    ->body("Batas waktu: " . $limitTime->format('H:i') . " (Selesai + $tolerance menit toleransi)")
                    ->danger()
                    ->persistent()
                    ->send();
                return;
            }
        } elseif ($dateObj->isFuture()) {
            Notification::make()->title('Tidak bisa mengisi absensi masa depan')->danger()->send();
            return;
        }

        // Simpan Absensi
        foreach ($this->attendanceData as $studentId => $status) {
            SubjectAttendance::updateOrCreate(
                [
                    'student_id' => $studentId,
                    'schedule_id' => $scheduleId,
                    'date' => $dateObj->format('Y-m-d'),
                ],
                [
                    'time' => now()->format('H:i:s'),
                    'status' => $status,
                    'teacher_id' => $user->id,
                ]
            );
        }

        Notification::make()
            ->title('Absensi Berhasil Disimpan')
            ->success()
            ->send();
    }
}
