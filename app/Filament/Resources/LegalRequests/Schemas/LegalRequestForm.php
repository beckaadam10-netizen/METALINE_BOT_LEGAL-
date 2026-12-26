<?php

namespace App\Filament\Resources\LegalRequests\Schemas;

use App\Enums\LegalRequestType;
use App\Models\Client;
use App\Models\Lawyer;
use App\Models\Specialty;
use App\Rules\BelongsToCurrentTenant;
use App\Services\LegalRequestService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class LegalRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Solicitud')
                ->description('Registra solo el motivo general. Los detalles del caso se tratan en la consulta.')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('client_id')
                        ->label('Cliente')
                        ->relationship('client', 'full_name', fn (Builder $query) => $query->orderBy('full_name'))
                        ->getOptionLabelFromRecordUsing(fn (Client $record) => $record->displayName().' · +'.$record->wa_id)
                        ->searchable(['full_name', 'whatsapp_name', 'wa_id'])
                        ->preload()
                        ->required()
                        ->rule(new BelongsToCurrentTenant(Client::class))
                        ->disabledOn('edit'),
                    Select::make('specialty_id')
                        ->label('Especialidad')
                        ->relationship('specialty', 'name', fn (Builder $query) => $query->where('is_active', true)->orderBy('sort_order'))
                        ->preload()
                        ->live()
                        ->rule(new BelongsToCurrentTenant(Specialty::class)),
                    Select::make('type')
                        ->label('Tipo')
                        ->options(LegalRequestType::class)
                        ->default(LegalRequestType::Consultation)
                        ->required(),
                    TextInput::make('availability')
                        ->label('Disponibilidad del cliente')
                        ->maxLength(255),
                    Textarea::make('reason')
                        ->label('Motivo general de la consulta')
                        ->rows(3)
                        ->maxLength(500)
                        ->columnSpanFull(),
                ]),
            Section::make('Asignación')
                ->columnSpanFull()
                ->visibleOn('create')
                ->schema([
                    Select::make('lawyer_id')
                        ->label('Abogado (opcional)')
                        ->helperText('★ = atiende la especialidad elegida. Si eliges uno, la solicitud queda «Asignada».')
                        ->options(fn (Get $get) => app(LegalRequestService::class)->lawyerOptions($get('specialty_id') ? (int) $get('specialty_id') : null))
                        ->searchable()
                        ->rule(new BelongsToCurrentTenant(Lawyer::class))
                        ->visible(fn () => auth()->user()->can('legal_requests.assign')),
                ]),
            Section::make('Observaciones internas')
                ->columnSpanFull()
                ->collapsible()
                ->schema([
                    Textarea::make('internal_notes')->hiddenLabel()->rows(4)->maxLength(5000),
                ]),
        ]);
    }
}
