<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AppointmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'appointments';

    protected static ?string $title = 'Citas';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('lawyer'))
            ->columns([
                TextColumn::make('scheduled_at')->label('Fecha y hora')->dateTime('d/m/Y H:i')->placeholder('Por definir')->sortable(),
                TextColumn::make('client_preference')->label('Preferencia del cliente')->limit(30)->placeholder('—'),
                TextColumn::make('modality')->label('Modalidad')->badge()->placeholder('—'),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('lawyer.full_name')->label('Abogado')->placeholder('Sin asignar'),
            ])
            ->defaultSort('scheduled_at', 'desc')
            ->emptyStateHeading('Sin citas');
    }
}
