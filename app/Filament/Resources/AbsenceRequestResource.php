<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AbsenceRequestResource\Pages;
use App\Filament\Resources\AbsenceRequestResource\RelationManagers;
use App\Models\AbsenceRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AbsenceRequestResource extends Resource
{
    protected static ?string $model = AbsenceRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Pengajuan Izin/Sakit';
    protected static ?string $modelLabel = 'Pengajuan';
    protected static ?string $navigationGroup = 'Laporan';
    protected static ?int $navigationSort = 0; // Paling atas

    // Badge untuk notifikasi pending requests
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'pending')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pengajuan')
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('student_id')
                                    ->relationship('student', 'name')
                                    ->required()
                                    ->label('Siswa')
                                    ->searchable()
                                    ->preload(),
                                Forms\Components\DatePicker::make('date')
                                    ->required()
                                    ->label('Tanggal')
                                    ->native(false),
                            ]),
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('type')
                                    ->options([
                                        'permission' => 'Izin',
                                        'sick' => 'Sakit',
                                    ])
                                    ->required()
                                    ->label('Jenis'),
                                Forms\Components\Select::make('status')
                                    ->options([
                                        'pending' => 'Pending',
                                        'approved' => 'Disetujui',
                                        'rejected' => 'Ditolak',
                                    ])
                                    ->required()
                                    ->label('Status')
                                    ->default('pending'),
                            ]),
                        Forms\Components\Textarea::make('reason')
                            ->required()
                            ->label('Alasan')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Lampiran')
                    ->schema([
                        Forms\Components\FileUpload::make('attachment')
                            ->image()
                            ->directory('absence_attachments')
                            ->label('Surat Keterangan')
                            ->disk('public')
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                null,
                                '16:9',
                                '4:3',
                                '1:1',
                            ])
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),

                Forms\Components\Section::make('Catatan Admin')
                    ->schema([
                        Forms\Components\Textarea::make('admin_note')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('date')
                    ->date()
                    ->label('Tanggal')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'permission' => 'info',
                        'sick' => 'danger',
                    })
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'permission' => 'Izin',
                        'sick' => 'Sakit',
                        default => $state,
                    })
                    ->label('Jenis'),
                Tables\Columns\TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(30),
                Tables\Columns\ImageColumn::make('attachment')
                    ->label('Lampiran')
                    ->disk('public'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                    })
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'pending' => 'Pending',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => $state,
                    })
                    ->label('Status'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->label('Diajukan')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ])
                    ->label('Status'),
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'permission' => 'Izin',
                        'sick' => 'Sakit',
                    ])
                    ->label('Jenis'),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn(AbsenceRequest $record) => $record->status === 'pending' && (auth()->user()->isAdmin() || auth()->user()->isTeacher()))
                    ->form([
                        Forms\Components\Textarea::make('admin_note')
                            ->label('Catatan (Opsional)')
                            ->rows(2),
                    ])
                    ->action(function (AbsenceRequest $record, array $data) {
                        $record->update([
                            'status' => 'approved',
                            'admin_note' => $data['admin_note'] ?? null,
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);

                        // Send notification to student
                        try {
                            $student = $record->student;
                            $type = $record->type === 'sick' ? 'Sakit' : 'Izin';
                            $fcm = new \App\Services\FcmService();
                            $fcm->sendToStudent(
                                $student,
                                '✅ Pengajuan Disetujui',
                                "Pengajuan {$type} tanggal {$record->date->format('d/m/Y')} telah disetujui.",
                                ['type' => 'absence_request', 'status' => 'approved', 'id' => (string) $record->id]
                            );
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::error('FCM send failed: ' . $e->getMessage());
                        }
                    }),
                Tables\Actions\Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn(AbsenceRequest $record) => $record->status === 'pending' && (auth()->user()->isAdmin() || auth()->user()->isTeacher()))
                    ->form([
                        Forms\Components\Textarea::make('admin_note')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (AbsenceRequest $record, array $data) {
                        $record->update([
                            'status' => 'rejected',
                            'admin_note' => $data['admin_note'],
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);

                        // Send notification to student
                        try {
                            $student = $record->student;
                            $type = $record->type === 'sick' ? 'Sakit' : 'Izin';
                            $note = $data['admin_note'] ? " Catatan: {$data['admin_note']}" : '';
                            $fcm = new \App\Services\FcmService();
                            $fcm->sendToStudent(
                                $student,
                                '❌ Pengajuan Ditolak',
                                "Pengajuan {$type} tanggal {$record->date->format('d/m/Y')} ditolak.{$note}",
                                ['type' => 'absence_request', 'status' => 'rejected', 'id' => (string) $record->id]
                            );
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::error('FCM send failed: ' . $e->getMessage());
                        }
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->visible(fn() => auth()->user()->isAdmin() || auth()->user()->isTeacher()),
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
            'index' => Pages\ListAbsenceRequests::route('/'),
            'edit' => Pages\EditAbsenceRequest::route('/{record}/edit'),
        ];
    }

    // Disable create button
    public static function canCreate(): bool
    {
        return false;
    }
}
