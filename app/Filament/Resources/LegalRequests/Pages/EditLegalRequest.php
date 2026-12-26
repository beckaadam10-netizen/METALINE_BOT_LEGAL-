<?php

namespace App\Filament\Resources\LegalRequests\Pages;

use App\Filament\Resources\LegalRequests\LegalRequestResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditLegalRequest extends EditRecord
{
    protected static string $resource = LegalRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
