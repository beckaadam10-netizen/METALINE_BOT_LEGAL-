<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Role;
use App\Tenancy\TenantContext;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del usuario')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre completo')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label('Correo electrónico')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->validationMessages(['unique' => 'Ese correo ya está registrado en Metaline.']),
                    TextInput::make('password')
                        ->label('Contraseña')
                        ->password()
                        ->revealable()
                        ->rule('min:10')
                        ->required(fn (string $operation) => $operation === 'create')
                        ->dehydrated(fn (?string $state) => filled($state))
                        ->dehydrateStateUsing(fn (string $state) => Hash::make($state))
                        ->helperText(fn (string $operation) => $operation === 'edit' ? 'Déjala vacía para no cambiarla.' : 'Mínimo 10 caracteres.'),
                    Toggle::make('is_active')
                        ->label('Usuario activo')
                        ->default(true)
                        ->helperText('Un usuario inactivo no puede iniciar sesión.'),
                ]),
            Section::make('Rol en el estudio')
                ->columnSpanFull()
                ->schema([
                    Select::make('role')
                        ->label('Rol')
                        ->required()
                        ->native(false)
                        ->options(fn () => Role::query()
                            ->where('tenant_id', app(TenantContext::class)->id())
                            ->orderBy('id')
                            ->get()
                            ->mapWithKeys(fn (Role $role) => [$role->name => $role->displayName()]))
                        ->helperText('Los permisos de cada rol se ajustan en «Roles y permisos».'),
                ]),
        ]);
    }
}
