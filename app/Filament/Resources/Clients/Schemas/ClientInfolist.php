<?php

namespace App\Filament\Resources\Clients\Schemas;

use App\Models\Client;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cliente')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('full_name')->label('Nombre completo')->placeholder('Sin registrar'),
                    TextEntry::make('wa_id')
                        ->label('WhatsApp')
                        ->formatStateUsing(fn (string $state) => '+'.$state)
                        ->url(fn (Client $record) => 'https://wa.me/'.$record->wa_id, shouldOpenInNewTab: true)
                        ->copyable(),
                    TextEntry::make('whatsapp_name')->label('Nombre en WhatsApp')->placeholder('—'),
                    TextEntry::make('contact_phone')->label('Teléfono de contacto')->placeholder('—'),
                    TextEntry::make('email')->label('Correo')->placeholder('—'),
                    TextEntry::make('availability')->label('Disponibilidad')->placeholder('—'),
                    TextEntry::make('source')
                        ->label('Origen')
                        ->badge()
                        ->formatStateUsing(fn (string $state) => $state === 'whatsapp' ? 'WhatsApp (bot)' : 'Registro manual'),
                    TextEntry::make('last_interaction_at')->label('Última interacción')->since()->placeholder('—'),
                    TextEntry::make('created_at')->label('Registrado')->dateTime('d/m/Y H:i'),
                    TextEntry::make('internal_notes')->label('Notas internas')->placeholder('—')->columnSpanFull(),
                ]),
        ]);
    }
}
