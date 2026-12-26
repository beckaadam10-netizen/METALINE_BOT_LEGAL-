<?php

namespace App\Filament\Resources\Users\Tables;

use App\Authorization\PermissionRegistry;
use App\Models\User;
use App\Tenancy\TenantContext;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('roles'))
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('email')->label('Correo')->searchable()->copyable(),
                TextColumn::make('roles.name')
                    ->label('Rol')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => PermissionRegistry::ROLE_LABELS[$state] ?? $state),
                IconColumn::make('is_active')->label('Activo')->boolean(),
                TextColumn::make('last_login_at')->label('Último acceso')->since()->sortable()->placeholder('Nunca'),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('is_active')->label('Activo'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('removeFromTenant')
                    ->label('Quitar del estudio')
                    ->icon(Heroicon::OutlinedUserMinus)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('El usuario perderá el acceso a este estudio. Si no pertenece a otro, quedará desactivado.')
                    ->authorize(fn (User $record) => auth()->user()->can('delete', $record))
                    ->action(function (User $record): void {
                        $tenantId = app(TenantContext::class)->id();

                        $record->syncRoles([]);
                        $record->tenants()->detach($tenantId);

                        if (! $record->tenants()->exists()) {
                            $record->update(['is_active' => false]);
                        }

                        Notification::make()->title('Usuario quitado del estudio')->success()->send();
                    }),
            ]);
    }
}
