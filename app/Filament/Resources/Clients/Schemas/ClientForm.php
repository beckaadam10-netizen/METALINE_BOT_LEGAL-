<?php

namespace App\Filament\Resources\Clients\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos de contacto')
                ->description('Solo datos de contacto. No registres aquí información jurídica sensible.')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('full_name')
                        ->label('Nombre completo')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('wa_id')
                        ->label('Número de WhatsApp')
                        ->helperText('Formato internacional, solo dígitos. Ejemplo: 59171234567')
                        ->required()
                        ->regex('/^\d{8,15}$/')
                        ->validationMessages(['regex' => 'Usa solo dígitos con código de país (8 a 15 cifras).'])
                        ->prefix('+')
                        ->scopedUnique(ignoreRecord: true)
                        ->disabledOn('edit')
                        ->dehydrated(fn (string $operation) => $operation === 'create'),
                    TextInput::make('contact_phone')
                        ->label('Teléfono de contacto')
                        ->tel()
                        ->maxLength(30),
                    TextInput::make('email')
                        ->label('Correo electrónico')
                        ->email()
                        ->maxLength(255),
                    TextInput::make('availability')
                        ->label('Disponibilidad para ser atendido')
                        ->placeholder('Ej.: lunes a viernes por la tarde')
                        ->maxLength(255)
                        ->columnSpanFull(),
                ]),
            Section::make('Notas internas')
                ->description('Visibles solo para el personal del estudio.')
                ->columnSpanFull()
                ->collapsible()
                ->schema([
                    Textarea::make('internal_notes')
                        ->hiddenLabel()
                        ->rows(3)
                        ->maxLength(2000),
                ]),
        ]);
    }
}
