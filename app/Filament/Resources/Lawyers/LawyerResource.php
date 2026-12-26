<?php

namespace App\Filament\Resources\Lawyers;

use App\Enums\LegalRequestStatus;
use App\Filament\Resources\Lawyers\Pages\CreateLawyer;
use App\Filament\Resources\Lawyers\Pages\EditLawyer;
use App\Filament\Resources\Lawyers\Pages\ListLawyers;
use App\Models\Lawyer;
use App\Models\Specialty;
use App\Models\User;
use App\Rules\BelongsToCurrentTenant;
use App\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class LawyerResource extends Resource
{
    protected static ?string $model = Lawyer::class;

    protected static ?string $slug = 'abogados';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Estudio';

    protected static ?int $navigationSort = 50;

    protected static ?string $modelLabel = 'abogado';

    protected static ?string $pluralModelLabel = 'abogados';

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del abogado')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('full_name')->label('Nombre completo')->required()->maxLength(255),
                    TextInput::make('license_number')->label('Matrícula profesional')->maxLength(50),
                    TextInput::make('email')->label('Correo electrónico')->email()->maxLength(255),
                    TextInput::make('phone')
                        ->label('WhatsApp / teléfono')
                        ->tel()
                        ->maxLength(30)
                        ->helperText('Se usará para avisarle de solicitudes y derivaciones.'),
                    Select::make('specialties')
                        ->label('Especialidades')
                        ->relationship('specialties', 'name', fn (Builder $query) => $query->where('is_active', true)->orderBy('sort_order'))
                        ->multiple()
                        ->preload()
                        ->rule(new BelongsToCurrentTenant(Specialty::class))
                        ->columnSpanFull(),
                ]),
            Section::make('Acceso al panel y avisos')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('user_id')
                        ->label('Usuario del panel')
                        ->helperText('Vincúlalo si el abogado entra al panel (usuarios del estudio sin perfil de abogado).')
                        ->options(fn (?Lawyer $record) => User::query()
                            ->whereHas('tenants', fn (Builder $q) => $q->whereKey(app(TenantContext::class)->id()))
                            ->where(fn (Builder $q) => $q
                                ->whereDoesntHave('lawyerProfile')
                                ->when($record?->user_id, fn (Builder $q) => $q->orWhere('users.id', $record->user_id)))
                            ->orderBy('name')
                            ->pluck('name', 'id'))
                        ->searchable()
                        ->nullable()
                        ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                            $belongs = User::whereKey($value)
                                ->whereHas('tenants', fn (Builder $q) => $q->whereKey(app(TenantContext::class)->id()))
                                ->exists();

                            if (! $belongs) {
                                $fail('El usuario elegido no pertenece a este estudio.');
                            }
                        }),
                    Toggle::make('receives_notifications')->label('Recibe avisos de nuevas solicitudes')->default(true),
                    Toggle::make('is_active')->label('Activo')->default(true)->helperText('Un abogado inactivo no recibe asignaciones.'),
                    Textarea::make('notes')->label('Notas internas')->rows(2)->maxLength(2000)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['specialties', 'user'])->withCount([
                'legalRequests as open_requests_count' => fn (Builder $q) => $q->whereNotIn('status', [
                    LegalRequestStatus::Attended->value,
                    LegalRequestStatus::Closed->value,
                ]),
            ]))
            ->columns([
                TextColumn::make('full_name')
                    ->label('Abogado')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Lawyer $record) => $record->license_number ? 'Mat. '.$record->license_number : null),
                TextColumn::make('specialties.name')->label('Especialidades')->badge()->color('primary'),
                TextColumn::make('phone')->label('Teléfono')->placeholder('—'),
                TextColumn::make('email')->label('Correo')->placeholder('—')->toggleable(),
                TextColumn::make('open_requests_count')
                    ->label('Solicitudes abiertas')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'warning' : 'gray')
                    ->sortable(),
                IconColumn::make('user_id')->label('Usa el panel')->boolean()->getStateUsing(fn (Lawyer $record) => $record->user_id !== null),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->defaultSort('full_name')
            ->filters([
                SelectFilter::make('specialties')->label('Especialidad')->relationship('specialties', 'name')->preload(),
                TernaryFilter::make('is_active')->label('Activo'),
                TrashedFilter::make()->label('Eliminados'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('El abogado dejará de aparecer para asignaciones. Su historial se conserva.'),
                RestoreAction::make(),
            ]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLawyers::route('/'),
            'create' => CreateLawyer::route('/create'),
            'edit' => EditLawyer::route('/{record}/edit'),
        ];
    }
}
