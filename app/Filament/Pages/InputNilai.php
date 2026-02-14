<?php

namespace App\Filament\Pages;

use App\Models\Classroom;
use App\Models\Subject;
use App\Models\Student;
use App\Models\Grade;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Form;

class InputNilai extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';
    protected static ?string $navigationLabel = 'Input Nilai';
    protected static ?string $title = 'Input Nilai Siswa';
    protected static ?string $navigationGroup = 'Akademik';
    protected static ?int $navigationSort = 4;
    protected static string $view = 'filament.pages.input-nilai';

    public ?array $data = [];
    public $students = [];
    public $scores = [];

    public function mount(): void
    {
        $this->form->fill();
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
                        $this->data['subject_id'] = null;
                        $this->students = collect([]);
                        $this->scores = [];
                    }),

                Select::make('subject_id')
                    ->label('Mata Pelajaran')
                    ->options(function (callable $get) {
                        $user = Auth::user();
                        $classId = $get('classroom_id');

                        if ($user->isTeacher()) {
                            // 1. Pivot
                            $pivotIds = $user->subjects()->pluck('subjects.id')->toArray();
                            // 2. Schedule
                            $scheduleQuery = \App\Models\Schedule::where('teacher_id', $user->id);
                            if ($classId) {
                                $scheduleQuery->where('classroom_id', $classId);
                            }
                            $scheduleIds = $scheduleQuery->pluck('subject_id')->toArray();

                            $allIds = array_unique(array_merge($pivotIds, $scheduleIds));

                            return Subject::whereIn('id', $allIds)->pluck('name', 'id');
                        }
                        return Subject::pluck('name', 'id');
                    })
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn() => $this->loadStudents()),
            ])
            ->statePath('data')
            ->columns(2);
    }

    public function loadStudents()
    {
        $classId = $this->data['classroom_id'] ?? null;
        $subjectId = $this->data['subject_id'] ?? null;

        if (!$classId || !$subjectId) {
            return;
        }

        $this->students = Student::where('classroom_id', $classId)
            ->orderBy('name')
            ->get();

        // Load existing scores
        $this->scores = [];
        foreach ($this->students as $student) {
            $grades = Grade::where('student_id', $student->id)
                ->where('subject_id', $subjectId)
                ->get();

            // Map grades key by type
            foreach ($grades as $grade) {
                $this->scores[$student->id][$grade->type] = $grade->score;
            }
        }
    }

    public function save()
    {
        $subjectId = $this->data['subject_id'] ?? null;

        if (!$subjectId)
            return;

        $user = Auth::user();
        if ($user->isTeacher()) {
            // Validasi: Boleh input jika ada di Pivot ATAU ada di Jadwal
            $hasPivot = $user->subjects()->where('subjects.id', $subjectId)->exists();
            $hasSchedule = \App\Models\Schedule::where('teacher_id', $user->id)
                ->where('subject_id', $subjectId)
                ->exists();

            if (!$hasPivot && !$hasSchedule) {
                Notification::make()->title('Anda tidak mengampu mapel ini')->danger()->send();
                return;
            }
        }

        foreach ($this->scores as $studentId => $types) {
            foreach ($types as $type => $score) {
                if ($score !== null && $score !== '') {
                    Grade::updateOrCreate(
                        [
                            'student_id' => $studentId,
                            'subject_id' => $subjectId,
                            'type' => $type,
                        ],
                        [
                            'score' => (int) $score,
                            'teacher_id' => $user->id,
                            // note bisa ditambah nanti
                        ]
                    );
                }
                // Jika kosong, mungkin hapus? atau biarkan?
                // Sementara updateOrCreate hanya jika ada nilai.
            }
        }

        Notification::make()
            ->title('Nilai Berhasil Disimpan')
            ->success()
            ->send();
    }
}
