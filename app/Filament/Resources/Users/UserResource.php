<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use App\Tenancy\TenantContext;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    /** Un usuario pertenece a estudios mediante la relación muchos-a-muchos "tenants". */
    protected static ?string $tenantOwnershipRelationshipName = 'tenants';

    protected static ?string $tenantRelationshipName = 'users';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'usuarios';

    protected static ?string $modelLabel = 'usuario';

    protected static ?string $pluralModelLabel = 'usuarios';

    protected static ?string $navigationLabel = 'Usuarios';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * User no lleva tenant_id (puede estar en varios estudios), así que el filtro
     * por estudio se aplica aquí de forma explícita, sin depender solo de Filament.
     */
    public static function getEloquentQuery(): Builder
    {
        $tenantId = app(TenantContext::class)->id();

        return parent::getEloquentQuery()
            ->when($tenantId === null, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->whereHas('tenants', fn (Builder $query) => $query->whereKey($tenantId));
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
