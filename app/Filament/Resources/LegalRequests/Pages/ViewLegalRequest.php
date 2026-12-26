<?php

namespace App\Filament\Resources\LegalRequests\Pages;

use App\Filament\Resources\LegalRequests\LegalRequestActions;
use App\Filament\Resources\LegalRequests\LegalRequestResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewLegalRequest extends ViewRecord
{
    protected static string $resource = LegalRequestResource::class;

    public function getTitle(): string
    {
        return 'Solicitud '.$this->record->reference;
    }

    protected function getHeaderActions(): array
    {
        return [
            LegalRequestActions::assign(),
            LegalRequestActions::changeStatus(),
            EditAction::make(),
        ];
    }
}
