<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ConversationsRelationManager extends RelationManager
{
    protected static string $relationship = 'conversations';

    protected static ?string $title = 'Conversaciones';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('messages'))
            ->columns([
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('mode')->label('Atiende')->badge(),
                TextColumn::make('messages_count')->label('Mensajes'),
                TextColumn::make('last_inbound_at')->label('Último mensaje del cliente')->since()->placeholder('—'),
                TextColumn::make('created_at')->label('Inicio')->dateTime('d/m/Y H:i'),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Sin conversaciones');
    }
}
