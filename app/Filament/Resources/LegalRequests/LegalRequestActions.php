<?php

namespace App\Filament\Resources\LegalRequests;

use App\Enums\LegalRequestStatus;
use App\Models\Lawyer;
use App\Models\LegalRequest;
use App\Rules\BelongsToCurrentTenant;
use App\Services\LegalRequestService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;

/**
 * Acciones de negocio sobre una solicitud (tabla y ficha).
 */
final class LegalRequestActions
{
    public static function assign(): Action
    {
        return Action::make('assign')
            ->label(fn (LegalRequest $record) => $record->lawyer_id ? 'Reasignar' : 'Asignar abogado')
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('primary')
            ->authorize(fn (LegalRequest $record) => auth()->user()->can('assign', $record))
            ->visible(fn (LegalRequest $record) => $record->status !== LegalRequestStatus::Closed)
            ->modalHeading(fn (LegalRequest $record) => "Asignar abogado · {$record->reference}")
            ->fillForm(fn (LegalRequest $record) => ['lawyer_id' => $record->lawyer_id])
            ->schema([
                Select::make('lawyer_id')
                    ->label('Abogado')
                    ->helperText('★ = atiende la especialidad de la solicitud. Solo abogados activos.')
                    ->options(fn (LegalRequest $record) => app(LegalRequestService::class)->lawyerOptions($record))
                    ->searchable()
                    ->required()
                    ->rule(new BelongsToCurrentTenant(Lawyer::class)),
                Textarea::make('note')->label('Nota interna (opcional)')->rows(2)->maxLength(500),
            ])
            ->action(function (LegalRequest $record, array $data, Action $action): void {
                try {
                    app(LegalRequestService::class)->assign($record, Lawyer::findOrFail($data['lawyer_id']), $data['note'] ?? null);
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                    $action->halt();
                }

                Notification::make()->title('Solicitud asignada')->success()->send();
            });
    }

    public static function changeStatus(): Action
    {
        return Action::make('changeStatus')
            ->label('Cambiar estado')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->authorize(fn (LegalRequest $record) => auth()->user()->can('update', $record))
            ->modalHeading(fn (LegalRequest $record) => "Cambiar estado · {$record->reference}")
            ->schema([
                Select::make('status')
                    ->label('Nuevo estado')
                    ->options(fn (LegalRequest $record) => collect($record->status->allowedTransitions())
                        ->reject(fn (LegalRequestStatus $s) => $s === LegalRequestStatus::Assigned && ! $record->lawyer_id)
                        ->mapWithKeys(fn (LegalRequestStatus $s) => [$s->value => $s->getLabel()]))
                    ->required(),
                Textarea::make('note')->label('Nota interna (opcional)')->rows(2)->maxLength(500),
            ])
            ->action(function (LegalRequest $record, array $data, Action $action): void {
                try {
                    app(LegalRequestService::class)->changeStatus($record, LegalRequestStatus::from($data['status']), $data['note'] ?? null);
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                    $action->halt();
                }

                Notification::make()->title('Estado actualizado')->success()->send();
            });
    }
}
