<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Tenancy\TenantContext;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    private ?string $role = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->role = $data['role'] ?? null;
        unset($data['role']);
        $data['email_verified_at'] = now();

        return $data;
    }

    protected function afterCreate(): void
    {
        // Garantiza la pertenencia al estudio activo (además de la asociación de Filament).
        $this->record->tenants()->syncWithoutDetaching([app(TenantContext::class)->id()]);

        if ($this->role) {
            $this->record->syncRoles([$this->role]);
        }
    }
}
