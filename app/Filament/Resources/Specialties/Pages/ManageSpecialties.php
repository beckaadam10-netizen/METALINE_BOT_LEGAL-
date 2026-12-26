<?php

namespace App\Filament\Resources\Specialties\Pages;

use App\Filament\Resources\Specialties\SpecialtyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSpecialties extends ManageRecords
{
    protected static string $resource = SpecialtyResource::class;

    protected ?string $subheading = 'Arrastra las filas para cambiar el orden en que aparecen en el bot.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nueva especialidad')];
    }
}
