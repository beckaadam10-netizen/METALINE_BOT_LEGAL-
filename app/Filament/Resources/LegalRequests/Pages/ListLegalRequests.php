<?php

namespace App\Filament\Resources\LegalRequests\Pages;

use App\Enums\LegalRequestStatus;
use App\Filament\Resources\LegalRequests\LegalRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListLegalRequests extends ListRecords
{
    protected static string $resource = LegalRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nueva solicitud')];
    }

    public function getTabs(): array
    {
        $counts = LegalRequestResource::getEloquentQuery()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $tabs = [
            'open' => Tab::make('Abiertas')
                ->badge($counts->only(LegalRequestStatus::openValues())->sum() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', LegalRequestStatus::openValues())),
        ];

        foreach (LegalRequestStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->badge($counts[$status->value] ?? null)
                ->badgeColor($status->getColor())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status->value));
        }

        $tabs['all'] = Tab::make('Todas');

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'open';
    }
}
