<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GradeResource\Pages;
use App\Models\Grade;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class GradeResource extends Resource
{
    protected static ?string $model = Grade::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationLabel = 'Input Nilai';
    protected static ?string $modelLabel = 'Nilai';
    protected static ?string $navigationGroup = 'Akademik';
    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->relationship('student', 'name')
                            ->required()
                            ->label('Siswa')
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('subject_id')
                            ->label('Mata Pelajaran')
                            ->options(function () {
                                $user = Auth::user();
                                if ($user->isTeacher()) {
                                    return $user->subjects()->pluck('name', 'subjects.id');
                                }
                                return \App\Models\Subject::pluck('name', 'id');
                            })
                            ->required()
                            ->searchable(),
                    ]),
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->options([
                                'UH' => 'Ulangan Harian',
                                'UTS' => 'Ujian Tengah Semester',
                                'UAS' => 'Ujian Akhir Semester',
                                'Tugas' => 'Tugas',
                                'Keterampilan' => 'Keterampilan',
                            ])
                            ->required()
                            ->label('Jenis Penilaian'),
                        Forms\Components\TextInput::make('score')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->maxValue(100)
                            ->label('Nilai'),
                    ]),
                Forms\Components\Textarea::make('note')
                    ->label('Catatan (Opsional)')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Mapel')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'UH' => 'info',
                        'UTS' => 'warning',
                        'UAS' => 'danger',
                        'Tugas' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('score')
                    ->label('Nilai')
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('teacher.name')
                    ->label('Guru')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('subject_id')
                    ->label('Mapel')
                    ->relationship('subject', 'name'),
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'UH' => 'Ulangan harian',
                        'UTS' => 'UTS',
                        'UAS' => 'UAS',
                        'Tugas' => 'Tugas',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListGrades::route('/'),
            'create' => Pages\CreateGrade::route('/create'),
            'edit' => Pages\EditGrade::route('/{record}/edit'),
        ];
    }

    // Hanya tampilkan nilai yang diinput guru tersebut (kecuali admin)
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $user = Auth::user();
        if ($user->isTeacher()) {
            // Guru hanya melihat nilai yang dia input (teacher_id)
            $query->where('teacher_id', $user->id);
        }

        return $query;
    }
}
