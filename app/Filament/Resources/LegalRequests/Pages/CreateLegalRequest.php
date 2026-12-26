<?php

namespace App\Filament\Resources\LegalRequests\Pages;

use App\Filament\Resources\LegalRequests\LegalRequestResource;
use App\Models\Lawyer;
use App\Services\LegalRequestService;
use Filament\Resources\Pages\CreateRecord;

class CreateLegalRequest extends CreateRecord
{
    protected static string $resource = LegalRequestResource::class;

    private ?int $lawyerId = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->lawyerId = isset($data['lawyer_id']) && auth()->user()->can('legal_requests.assign') ? (int) $data['lawyer_id'] : null;
        unset($data['lawyer_id']);
        $data['status'] = 'new';

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->lawyerId) {
            app(LegalRequestService::class)->assign($this->record, Lawyer::findOrFail($this->lawyerId));
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
