<?php

namespace App\Notifications;

use App\Filament\Resources\LegalRequests\LegalRequestResource;
use App\Models\LegalRequest;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

/**
 * Aviso en el panel (campana) al abogado cuando se le asigna una solicitud.
 * El aviso por WhatsApp/correo se agrega con n8n en la Fase 7.
 */
class LegalRequestAssigned extends Notification
{
    public function __construct(public readonly LegalRequest $request) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $request = $this->request->loadMissing(['client', 'specialty', 'tenant']);

        return FilamentNotification::make()
            ->title("Nueva solicitud asignada: {$request->reference}")
            ->body(trim(($request->specialty?->name ? $request->specialty->name.' · ' : '').$request->client->displayName()))
            ->icon('heroicon-o-briefcase')
            ->actions([
                Action::make('open')
                    ->label('Ver solicitud')
                    ->url(LegalRequestResource::getUrl('view', ['record' => $request, 'tenant' => $request->tenant])),
            ])
            ->getDatabaseMessage();
    }
}
