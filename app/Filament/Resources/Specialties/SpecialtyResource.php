<?php

namespace App\Filament\Resources\Specialties;

use App\Filament\Resources\Specialties\Pages\ManageSpecialties;
use App\Models\Specialty;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

class SpecialtyResource extends Resource
{
    protected static ?string $model = Specialty::class;

    protected static ?string $slug = 'especialidades';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Estudio';

    protected static ?int $navigationSort = 51;

    protected static ?string $modelLabel = 'especialidad';

    protected static ?string $pluralModelLabel = 'especialidades';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nombre')
                ->required()
                ->maxLength(24)
                ->helperText('Máximo 24 caracteres: es el texto que verá el cliente en el menú de WhatsApp.')
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
            TextInput::make('slug')
                ->label('Identificador')
                ->required()
                ->alphaDash()
                ->maxLength(50)
                ->scopedUnique(ignoreRecord: true)
                ->disabledOn('edit')
                ->dehydrated(fn (string $operation) => $operation === 'create'),
            Textarea::make('description')->label('Descripción interna')->rows(2)->maxLength(1000)->columnSpanFull(),
            Toggle::make('is_active')->label('Activa')->default(true)->helperText('Las especialidades inactivas no se ofrecen en el bot ni para asignar.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'lawyers' => fn (Builder $q) => $q->where('is_active', true),
                'legalRequests',
            ]))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->label('Especialidad')->searchable()->description(fn (Specialty $record) => $record->description ? Str::limit($record->description, 60) : null),
                TextColumn::make('lawyers_count')->label('Abogados activos')->badge()->color(fn (int $state) => $state === 0 ? 'danger' : 'primary'),
                TextColumn::make('legal_requests_count')->label('Solicitudes')->badge()->color('gray'),
                ToggleColumn::make('is_active')->label('Activa'),
            ])
            ->filters([
                TrashedFilter::make()->label('Eliminadas'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Se ocultará del bot y de los formularios. Las solicitudes existentes conservan su especialidad.'),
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
            'index' => ManageSpecialties::route('/'),
        ];
    }
}
