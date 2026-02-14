<?php

namespace App\Filament\Widgets;

use App\Models\Student;
use App\Models\Attendance;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class StudentsNotCheckedInToday extends BaseWidget
{
    protected static ?int $sort = 1;
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $today = now()->toDateString();

        return $table
            ->heading('Siswa Belum Absen Hari Ini')
            ->query(
                Student::query()
                    ->whereDoesntHave('attendances', function (Builder $query) use ($today) {
                        $query->whereDate('date', $today);
                    })
                    ->orderBy('name')
            )
            ->columns([
                Tables\Columns\TextColumn::make('nis')
                    ->label('NIS')
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable(),
                Tables\Columns\TextColumn::make('classroom.name')
                    ->label('Kelas'),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email'),
            ])
            ->actions([
                Tables\Actions\Action::make('mark_permission')
                    ->label('Izin')
                    ->icon('heroicon-o-hand-raised')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->form([
                        \Filament\Forms\Components\Textarea::make('note')
                            ->label('Keterangan')
                            ->rows(2),
                    ])
                    ->action(function (Student $record, array $data) use ($today) {
                        Attendance::create([
                            'student_id' => $record->id,
                            'date' => $today,
                            'status' => 'permission',
                            'note' => $data['note'] ?? null,
                        ]);
                    }),
                Tables\Actions\Action::make('mark_sick')
                    ->label('Sakit')
                    ->icon('heroicon-o-heart')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->form([
                        \Filament\Forms\Components\Textarea::make('note')
                            ->label('Keterangan')
                            ->rows(2),
                    ])
                    ->action(function (Student $record, array $data) use ($today) {
                        Attendance::create([
                            'student_id' => $record->id,
                            'date' => $today,
                            'status' => 'sick',
                            'note' => $data['note'] ?? null,
                        ]);
                    }),
                Tables\Actions\Action::make('mark_alpha')
                    ->label('Alpha')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->action(function (Student $record) use ($today) {
                        Attendance::create([
                            'student_id' => $record->id,
                            'date' => $today,
                            'status' => 'alpha',
                        ]);
                    }),
            ]);
    }
}
