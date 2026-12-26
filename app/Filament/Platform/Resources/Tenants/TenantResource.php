<?php

namespace App\Filament\Platform\Resources\Tenants;

use App\Enums\TenantStatus;
use App\Filament\Platform\Resources\Tenants\Pages\CreateTenant;
use App\Filament\Platform\Resources\Tenants\Pages\EditTenant;
use App\Filament\Platform\Resources\Tenants\Pages\ListTenants;
use App\Models\Tenant;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $slug = 'estudios';

    protected static ?string $modelLabel = 'estudio';

    protected static ?string $pluralModelLabel = 'estudios jurídicos';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Estudio jurídico')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre comercial')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                    TextInput::make('slug')
                        ->label('Identificador en la URL')
                        ->required()
                        ->alphaDash()
                        ->maxLength(60)
                        ->unique(ignoreRecord: true)
                        ->prefix('/admin/'),
                    TextInput::make('legal_name')->label('Razón social')->maxLength(255),
                    TextInput::make('contact_email')->label('Correo de contacto')->email()->maxLength(255),
                    TextInput::make('contact_phone')->label('Teléfono de contacto')->tel()->maxLength(30),
                    Select::make('timezone')
                        ->label('Zona horaria')
                        ->options(fn () => collect(timezone_identifiers_list())->mapWithKeys(fn ($tz) => [$tz => $tz]))
                        ->searchable()
                        ->default('America/La_Paz')
                        ->required(),
                ]),
            Section::make('Suscripción')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    Select::make('status')->label('Estado')->options(TenantStatus::class)->default(TenantStatus::Trial)->required(),
                    TextInput::make('plan')->label('Plan')->maxLength(50),
                    DateTimePicker::make('trial_ends_at')->label('Fin de la prueba'),
                ]),
            Section::make('Primer administrador del estudio')
                ->columnSpanFull()
                ->description('Se crea un usuario con el rol «Administrador del estudio». Opcional: puedes añadirlo después.')
                ->visibleOn('create')
                ->columns(3)
                ->schema([
                    TextInput::make('admin_name')->label('Nombre')->requiredWith('admin_email'),
                    TextInput::make('admin_email')->label('Correo')->email()->unique('users', 'email'),
                    TextInput::make('admin_password')->label('Contraseña')->password()->revealable()->rule('min:10')->requiredWith('admin_email'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Estudio')->searchable()->sortable()->description(fn (Tenant $record) => '/admin/'.$record->slug),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('plan')->label('Plan')->placeholder('—'),
                TextColumn::make('users_count')->label('Usuarios')->counts('users')->badge()->color('gray'),
                TextColumn::make('created_at')->label('Alta')->date('d/m/Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(TenantStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTenants::route('/'),
            'create' => CreateTenant::route('/create'),
            'edit' => EditTenant::route('/{record}/edit'),
        ];
    }
}
