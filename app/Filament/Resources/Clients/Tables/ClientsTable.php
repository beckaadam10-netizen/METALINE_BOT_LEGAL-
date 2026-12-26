<?php

namespace App\Filament\Resources\Clients\Tables;

use App\Enums\LegalRequestStatus;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'legalRequests',
                'legalRequests as open_requests_count' => fn (Builder $q) => $q->whereNotIn('status', [
                    LegalRequestStatus::Attended->value,
                    LegalRequestStatus::Closed->value,
                ]),
            ]))
            ->columns([
                TextColumn::make('full_name')
                    ->label('Cliente')
                    ->searchable(['full_name', 'whatsapp_name'])
                    ->sortable()
                    ->placeholder('Sin nombre')
                    ->description(fn ($record) => $record->whatsapp_name && $record->whatsapp_name !== $record->full_name ? 'WhatsApp: '.$record->whatsapp_name : null),
                TextColumn::make('wa_id')
                    ->label('WhatsApp')
                    ->formatStateUsing(fn (string $state) => '+'.$state)
                    ->searchable()
                    ->copyable(),
                TextColumn::make('contact_phone')->label('Teléfono')->searchable()->toggleable()->placeholder('—'),
                TextColumn::make('availability')->label('Disponibilidad')->limit(30)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('open_requests_count')
                    ->label('Solicitudes abiertas')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'warning' : 'gray')
                    ->sortable(),
                TextColumn::make('legal_requests_count')->label('Total solicitudes')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_interaction_at')->label('Última interacción')->since()->sortable()->placeholder('—'),
                TextColumn::make('created_at')->label('Registrado')->date('d/m/Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('last_interaction_at', 'desc')
            ->filters([
                SelectFilter::make('source')
                    ->label('Origen')
                    ->options(['whatsapp' => 'WhatsApp (bot)', 'panel' => 'Registro manual']),
                Filter::make('with_open_requests')
                    ->label('Con solicitudes abiertas')
                    ->query(fn (Builder $query) => $query->whereHas('legalRequests', fn (Builder $q) => $q->whereNotIn('status', [
                        LegalRequestStatus::Attended->value,
                        LegalRequestStatus::Closed->value,
                    ]))),
                TrashedFilter::make()->label('Eliminados'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()->modalDescription('El cliente se ocultará del panel. Su historial de solicitudes se conserva.'),
                RestoreAction::make(),
            ]);
    }
}
