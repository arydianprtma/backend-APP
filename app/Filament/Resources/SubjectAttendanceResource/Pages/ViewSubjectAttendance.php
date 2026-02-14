<?php

namespace App\Filament\Resources\SubjectAttendanceResource\Pages;

use App\Filament\Resources\SubjectAttendanceResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSubjectAttendance extends ViewRecord
{
    protected static string $resource = SubjectAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
