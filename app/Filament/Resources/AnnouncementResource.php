<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AnnouncementResource\Pages;
use App\Models\Announcement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationLabel = 'Pengumuman';
    protected static ?string $modelLabel = 'Pengumuman';
    protected static ?string $navigationGroup = 'Komunikasi';
    protected static ?int $navigationSort = 0;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pengumuman')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Judul')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\RichEditor::make('content')
                            ->label('Isi Pengumuman')
                            ->required()
                            ->columnSpanFull(),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('priority')
                                    ->label('Prioritas')
                                    ->options([
                                        'low' => '🔵 Rendah',
                                        'normal' => '⚪ Normal',
                                        'high' => '🟡 Tinggi',
                                        'urgent' => '🔴 Mendesak',
                                    ])
                                    ->default('normal')
                                    ->required(),

                                Forms\Components\Select::make('target')
                                    ->label('Target')
                                    ->options([
                                        'all' => 'Semua Siswa',
                                        'specific_class' => 'Kelas Tertentu',
                                    ])
                                    ->default('all')
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(
                                        fn($state, Forms\Set $set) =>
                                        $state === 'all' ? $set('classroom_id', null) : null
                                    ),
                            ]),

                        Forms\Components\Select::make('classroom_id')
                            ->label('Kelas')
                            ->relationship('classroom', 'name')
                            ->searchable()
                            ->preload()
                            ->visible(fn(Forms\Get $get) => $get('target') === 'specific_class')
                            ->required(fn(Forms\Get $get) => $get('target') === 'specific_class'),
                    ]),

                Forms\Components\Section::make('Pengaturan Publikasi')
                    ->schema([
                        Forms\Components\Toggle::make('is_published')
                            ->label('Publikasikan Sekarang')
                            ->default(true)
                            ->inline(false),

                        Forms\Components\DateTimePicker::make('published_at')
                            ->label('Waktu Publikasi')
                            ->default(now())
                            ->required()
                            ->native(false),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('priority')
                    ->label('Prioritas')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'low' => 'info',
                        'normal' => 'gray',
                        'high' => 'warning',
                        'urgent' => 'danger',
                    })
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'low' => '🔵 Rendah',
                        'normal' => '⚪ Normal',
                        'high' => '🟡 Tinggi',
                        'urgent' => '🔴 Mendesak',
                    }),

                Tables\Columns\TextColumn::make('target')
                    ->label('Target')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'all' => 'Semua Siswa',
                        'specific_class' => 'Kelas Tertentu',
                    }),

                Tables\Columns\TextColumn::make('classroom.name')
                    ->label('Kelas')
                    ->default('-')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_published')
                    ->label('Publikasi')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('published_at')
                    ->label('Waktu Publikasi')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Dibuat Oleh')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('priority')
                    ->label('Prioritas')
                    ->options([
                        'low' => 'Rendah',
                        'normal' => 'Normal',
                        'high' => 'Tinggi',
                        'urgent' => 'Mendesak',
                    ]),

                Tables\Filters\SelectFilter::make('target')
                    ->label('Target')
                    ->options([
                        'all' => 'Semua Siswa',
                        'specific_class' => 'Kelas Tertentu',
                    ]),

                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('Status Publikasi')
                    ->placeholder('Semua')
                    ->trueLabel('Dipublikasikan')
                    ->falseLabel('Draft'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->visible(fn() => auth()->user()->isAdmin()),
                Tables\Actions\DeleteAction::make()->visible(fn() => auth()->user()->isAdmin()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->visible(fn() => auth()->user()->isAdmin()),
                ])->visible(fn() => auth()->user()->isAdmin()),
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
            'index' => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'view' => Pages\ViewAnnouncement::route('/{record}'),
            'edit' => Pages\EditAnnouncement::route('/{record}/edit'),
        ];
    }
}
