<?php

namespace App\Filament\Resources\LegalRequests;

use App\Enums\LegalRequestStatus;
use App\Filament\Resources\LegalRequests\Pages\CreateLegalRequest;
use App\Filament\Resources\LegalRequests\Pages\EditLegalRequest;
use App\Filament\Resources\LegalRequests\Pages\ListLegalRequests;
use App\Filament\Resources\LegalRequests\Pages\ViewLegalRequest;
use App\Filament\Resources\LegalRequests\Schemas\LegalRequestForm;
use App\Filament\Resources\LegalRequests\Schemas\LegalRequestInfolist;
use App\Filament\Resources\LegalRequests\Tables\LegalRequestsTable;
use App\Models\LegalRequest;
use App\Policies\LegalRequestPolicy;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LegalRequestResource extends Resource
{
    protected static ?string $model = LegalRequest::class;

    protected static ?string $slug = 'solicitudes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static string|UnitEnum|null $navigationGroup = 'Atención';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'solicitud';

    protected static ?string $pluralModelLabel = 'solicitudes';

    protected static ?string $recordTitleAttribute = 'reference';

    /**
     * Abogados sin permiso de asignar solo ven sus solicitudes asignadas.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && LegalRequestPolicy::restrictedToOwn($user)) {
            $query->where('lawyer_id', $user->lawyerProfile()->value('id'));
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status', LegalRequestStatus::New->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Solicitudes nuevas';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['reference', 'client.full_name', 'client.wa_id'];
    }

    public static function form(Schema $schema): Schema
    {
        return LegalRequestForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return LegalRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LegalRequestsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLegalRequests::route('/'),
            'create' => CreateLegalRequest::route('/create'),
            'view' => ViewLegalRequest::route('/{record}'),
            'edit' => EditLegalRequest::route('/{record}/edit'),
        ];
    }
}
