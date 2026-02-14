<?php

namespace App\Filament\Resources\SubjectAttendanceResource\Pages;

use App\Filament\Resources\SubjectAttendanceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSubjectAttendances extends ListRecords
{
    protected static string $resource = SubjectAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
