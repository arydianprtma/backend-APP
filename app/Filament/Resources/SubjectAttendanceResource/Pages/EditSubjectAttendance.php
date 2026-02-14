<?php

namespace App\Filament\Resources\SubjectAttendanceResource\Pages;

use App\Filament\Resources\SubjectAttendanceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSubjectAttendance extends EditRecord
{
    protected static string $resource = SubjectAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
