<?php

namespace App\Filament\Resources\LegalRequests\Tables;

use App\Enums\LegalRequestStatus;
use App\Enums\LegalRequestType;
use App\Filament\Resources\LegalRequests\LegalRequestActions;
use App\Models\LegalRequest;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LegalRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['client', 'specialty', 'lawyer']))
            ->columns([
                TextColumn::make('reference')->label('N.º')->searchable()->sortable()->weight('bold'),
                TextColumn::make('client.full_name')
                    ->label('Cliente')
                    ->state(fn (LegalRequest $record) => $record->client->displayName())
                    ->description(fn (LegalRequest $record) => '+'.$record->client->wa_id)
                    ->searchable(['full_name', 'whatsapp_name', 'wa_id']),
                TextColumn::make('specialty.name')->label('Especialidad')->placeholder('—')->sortable(),
                TextColumn::make('reason')->label('Motivo')->limit(40)->tooltip(fn (LegalRequest $record) => $record->reason)->placeholder('—'),
                TextColumn::make('status')->label('Estado')->badge()->sortable(),
                TextColumn::make('lawyer.full_name')->label('Abogado')->placeholder('Sin asignar')->sortable(),
                TextColumn::make('type')->label('Tipo')->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('requested_at')->label('Fecha')->dateTime('d/m/Y')->description(fn (LegalRequest $record) => $record->requested_at->timezone(FilamentTimezone::get())->format('H:i'))->sortable(),
            ])
            ->defaultSort('requested_at', 'desc')
            ->filters([
                SelectFilter::make('specialty_id')->label('Especialidad')->relationship('specialty', 'name')->preload(),
                SelectFilter::make('lawyer_id')->label('Abogado')->relationship('lawyer', 'full_name')->preload(),
                SelectFilter::make('type')->label('Tipo')->options(LegalRequestType::class),
                Filter::make('unassigned')->label('Sin asignar')->query(fn (Builder $query) => $query->whereNull('lawyer_id')->whereIn('status', LegalRequestStatus::openValues())),
                Filter::make('requested_at')
                    ->label('Fecha')
                    ->schema([
                        DatePicker::make('from')->label('Desde'),
                        DatePicker::make('until')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('requested_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('requested_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([
                    LegalRequestActions::assign(),
                    LegalRequestActions::changeStatus(),
                    EditAction::make(),
                ]),
            ])
            ->emptyStateHeading('No hay solicitudes')
            ->emptyStateDescription('Las solicitudes que registre el bot de WhatsApp aparecerán aquí.');
    }
}
