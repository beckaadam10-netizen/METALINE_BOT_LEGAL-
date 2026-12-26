<?php

namespace App\Filament\Resources\Roles;

use App\Authorization\PermissionRegistry;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Models\Role;
use App\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use Spatie\Permission\Models\Permission;
use UnitEnum;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 11;

    protected static ?string $modelLabel = 'rol';

    protected static ?string $pluralModelLabel = 'roles';

    protected static ?string $navigationLabel = 'Roles y permisos';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Rol')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre interno')
                        ->required()
                        ->maxLength(50)
                        ->alphaDash()
                        ->disabled(fn (?Role $record) => $record?->isSystemRole())
                        ->helperText(fn (?Role $record) => $record?->isSystemRole()
                            ? 'Rol del sistema: '.$record->displayName().'. Su nombre no se puede cambiar.'
                            : 'Ejemplo: recepcion, practicante.')
                        ->unique(
                            ignoreRecord: true,
                            modifyRuleUsing: fn (Unique $rule) => $rule->where('tenant_id', app(TenantContext::class)->id()),
                        ),
                ]),
            Section::make('Permisos')
                ->columnSpanFull()
                ->schema([
                    CheckboxList::make('permissions')
                        ->hiddenLabel()
                        ->relationship('permissions', 'name', fn ($query) => $query->orderBy('id'))
                        ->getOptionLabelFromRecordUsing(fn (Permission $record) => PermissionRegistry::label($record->name))
                        ->columns(3)
                        ->bulkToggleable()
                        ->searchable(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Rol')
                    ->formatStateUsing(fn (Role $record) => $record->displayName())
                    ->description(fn (Role $record) => $record->isSystemRole() ? 'Rol del sistema' : 'Personalizado'),
                TextColumn::make('permissions_count')->label('Permisos')->counts('permissions')->badge(),
                TextColumn::make('users_count')->label('Usuarios')->counts('users')->badge()->color('gray'),
            ])
            ->defaultSort('id')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->hidden(fn (Role $record) => $record->isSystemRole()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
