<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SubjectAttendanceResource\Pages;
use App\Filament\Resources\SubjectAttendanceResource\RelationManagers;
use App\Models\SubjectAttendance;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SubjectAttendanceResource extends Resource
{
    protected static ?string $model = SubjectAttendance::class;

    protected static ?string $navigationIcon = 'heroicon-o-table-cells';
    protected static ?string $navigationLabel = 'Laporan Mapel';
    protected static ?string $modelLabel = 'Laporan Absensi Mapel';
    protected static ?string $navigationGroup = 'Laporan';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('student_id')
                    ->relationship('student', 'name')
                    ->required()
                    ->label('Siswa'),
                Forms\Components\Select::make('schedule_id')
                    ->relationship('schedule', 'id')
                    ->required()
                    ->label('Jadwal'),
                Forms\Components\DatePicker::make('date')
                    ->required()
                    ->label('Tanggal'),
                Forms\Components\TimePicker::make('time')
                    ->required()
                    ->label('Jam'),
                Forms\Components\Select::make('status')
                    ->options([
                        'present' => 'Hadir',
                        'permission' => 'Izin',
                        'sick' => 'Sakit',
                        'alpha' => 'Alpha',
                    ])
                    ->required()
                    ->label('Status'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Nama Siswa')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('schedule.subject.name')
                    ->label('Mapel')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('schedule.classroom.name')
                    ->label('Kelas')
                    ->sortable(),
                Tables\Columns\TextColumn::make('date')
                    ->date()
                    ->label('Tanggal')
                    ->sortable(),
                Tables\Columns\TextColumn::make('time')
                    ->time()
                    ->label('Jam')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'present' => 'success',
                        'permission' => 'warning',
                        'sick' => 'danger',
                        'alpha' => 'gray',
                    })
                    ->label('Status'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'present' => 'Hadir',
                        'permission' => 'Izin',
                        'sick' => 'Sakit',
                        'alpha' => 'Alpha',
                    ])
                    ->label('Status Kehadiran'),
            ])
            ->actions([
                Tables\Actions\Action::make('view')->url(fn($record) => '#')->label('Lihat')->icon('heroicon-o-eye')->disabled(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubjectAttendances::route('/'),
            'create' => Pages\CreateSubjectAttendance::route('/create'),
            'view' => Pages\ViewSubjectAttendance::route('/{record}'),
            'edit' => Pages\EditSubjectAttendance::route('/{record}/edit'),
        ];
    }
}
