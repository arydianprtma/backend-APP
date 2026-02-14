<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceResource\Pages;
use App\Filament\Resources\AttendanceResource\RelationManagers;
use App\Models\Attendance;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AttendanceResource extends Resource
{
    protected static ?string $model = Attendance::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationLabel = 'Data Presensi';
    protected static ?string $modelLabel = 'Data Presensi';
    protected static ?string $navigationGroup = 'Laporan';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Absensi')
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->relationship('student', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->label('Siswa'),
                        Forms\Components\DatePicker::make('date')
                            ->required()
                            ->label('Tanggal'),
                        Forms\Components\TimePicker::make('time_in')
                            ->required()
                            ->label('Jam Masuk'),
                        Forms\Components\TimePicker::make('time_out')
                            ->label('Jam Pulang'),
                        Forms\Components\Select::make('status')
                            ->options([
                                'present' => 'Hadir',
                                'permission' => 'Izin',
                                'sick' => 'Sakit',
                                'alpha' => 'Alpha',
                            ])
                            ->required()
                            ->label('Status Kehadiran'),
                        Forms\Components\FileUpload::make('photo_path')
                            ->directory('attendance-photos')
                            ->label('Foto Bukti')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Lokasi (Opsional)')
                    ->schema([
                        Forms\Components\TextInput::make('lat')
                            ->numeric()
                            ->label('Latitude'),
                        Forms\Components\TextInput::make('long')
                            ->numeric()
                            ->label('Longitude'),
                    ])->columns(2)
                    ->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('photo_path')
                    ->circular()
                    ->label('Foto'),
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Siswa')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('date')
                    ->date()
                    ->label('Tanggal')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'present' => 'success',
                        'permission' => 'warning',
                        'sick' => 'danger',
                        'alpha' => 'gray',
                        default => 'secondary',
                    })
                    ->label('Status'),
                Tables\Columns\TextColumn::make('time_in')
                    ->time()
                    ->label('Masuk'),
                Tables\Columns\TextColumn::make('time_out')
                    ->time()
                    ->label('Pulang'),
                Tables\Columns\TextColumn::make('lat')
                    ->label('Latitude')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('long')
                    ->label('Longitude')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'present' => 'Hadir',
                        'permission' => 'Izin',
                        'sick' => 'Sakit',
                        'alpha' => 'Alpha',
                    ]),
                Tables\Filters\SelectFilter::make('student_id')
                    ->relationship('student', 'name')
                    ->label('Siswa')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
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
            'index' => Pages\ListAttendances::route('/'),
            'create' => Pages\CreateAttendance::route('/create'),
            'edit' => Pages\EditAttendance::route('/{record}/edit'),
        ];
    }
}
