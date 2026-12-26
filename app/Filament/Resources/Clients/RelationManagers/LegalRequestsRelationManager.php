<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Historial de solicitudes del cliente (la gestión completa está en el módulo Solicitudes). */
class LegalRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'legalRequests';

    protected static ?string $title = 'Solicitudes';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['specialty', 'lawyer']))
            ->columns([
                TextColumn::make('reference')->label('N.º'),
                TextColumn::make('specialty.name')->label('Especialidad')->placeholder('—'),
                TextColumn::make('reason')->label('Motivo')->limit(40)->placeholder('—'),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('lawyer.full_name')->label('Abogado')->placeholder('Sin asignar'),
                TextColumn::make('requested_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->defaultSort('requested_at', 'desc')
            ->emptyStateHeading('Sin solicitudes');
    }
}
