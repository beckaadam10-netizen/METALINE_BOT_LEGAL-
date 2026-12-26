<?php

namespace App\Filament\Resources\LegalRequests\Schemas;

use App\Enums\LegalRequestStatus;
use App\Enums\LegalRequestType;
use App\Filament\Resources\Clients\ClientResource;
use App\Models\Lawyer;
use App\Models\LegalRequest;
use App\Models\Specialty;
use App\Services\LegalRequestService;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class LegalRequestInfolist
{
    private const FIELD_LABELS = [
        'status' => 'Estado',
        'lawyer_id' => 'Abogado',
        'specialty_id' => 'Especialidad',
        'reason' => 'Motivo',
        'availability' => 'Disponibilidad',
        'internal_notes' => 'Observaciones',
        'type' => 'Tipo',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Solicitud')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('reference')->label('N.º')->weight('bold'),
                    TextEntry::make('status')->label('Estado')->badge(),
                    TextEntry::make('type')->label('Tipo')->badge(),
                    TextEntry::make('client.full_name')
                        ->label('Cliente')
                        ->state(fn (LegalRequest $record) => $record->client->displayName())
                        ->url(fn (LegalRequest $record) => ClientResource::getUrl('view', ['record' => $record->client_id])),
                    TextEntry::make('client.wa_id')->label('WhatsApp')->formatStateUsing(fn (string $state) => '+'.$state)->copyable(),
                    TextEntry::make('client.contact_phone')->label('Teléfono de contacto')->placeholder('—'),
                    TextEntry::make('specialty.name')->label('Especialidad')->placeholder('—'),
                    TextEntry::make('botOption.label')->label('Tema elegido en el bot')->placeholder('—'),
                    TextEntry::make('availability')->label('Disponibilidad')->placeholder('—'),
                    TextEntry::make('reason')->label('Motivo general')->placeholder('—')->columnSpanFull(),
                ]),
            Section::make('Seguimiento')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('lawyer.full_name')->label('Abogado asignado')->placeholder('Sin asignar'),
                    TextEntry::make('requested_at')->label('Recibida')->dateTime('d/m/Y H:i'),
                    TextEntry::make('assigned_at')->label('Asignada')->dateTime('d/m/Y H:i')->placeholder('—'),
                    TextEntry::make('closed_at')->label('Cerrada')->dateTime('d/m/Y H:i')->placeholder('—'),
                    TextEntry::make('internal_notes')->label('Observaciones internas')->placeholder('—')->columnSpanFull()->extraAttributes(['class' => 'whitespace-pre-line']),
                ]),
            Section::make('Historial')
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                ->schema([
                    TextEntry::make('history')
                        ->hiddenLabel()
                        ->state(fn (LegalRequest $record) => self::historyHtml($record)),
                ]),
        ]);
    }

    private static function historyHtml(LegalRequest $record): HtmlString
    {
        $rows = app(LegalRequestService::class)->history($record)->map(function ($log) {
            $who = e($log->user?->name ?? 'Sistema / bot');
            $when = $log->created_at->timezone(FilamentTimezone::get())->format('d/m/Y H:i');

            $changes = collect($log->new_values ?? [])
                ->only(array_keys(self::FIELD_LABELS))
                ->map(fn ($value, $field) => e(self::FIELD_LABELS[$field]).': '.e(self::displayValue($field, $value)))
                ->implode(' · ');

            $event = match ($log->event) {
                'created' => 'Creó la solicitud',
                'updated' => 'Actualizó',
                'deleted' => 'Eliminó',
                default => e($log->event),
            };

            return "<li class=\"py-1\"><span class=\"text-gray-500\">{$when}</span> · <strong>{$who}</strong> · {$event}".($changes ? " — {$changes}" : '').'</li>';
        });

        return new HtmlString($rows->isEmpty() ? '—' : '<ul class="text-sm">'.$rows->implode('').'</ul>');
    }

    private static function displayValue(string $field, mixed $value): string
    {
        return match ($field) {
            'status' => LegalRequestStatus::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            'type' => LegalRequestType::tryFrom((string) $value)?->getLabel() ?? (string) $value,
            'lawyer_id' => $value ? (Lawyer::withTrashed()->find($value)?->full_name ?? '#'.$value) : 'Sin asignar',
            'specialty_id' => $value ? (Specialty::withTrashed()->find($value)?->name ?? '#'.$value) : '—',
            'internal_notes', 'reason' => Str::limit((string) $value, 60),
            default => (string) $value,
        };
    }
}
