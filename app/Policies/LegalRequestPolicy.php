<?php

namespace App\Policies;

use App\Models\LegalRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Solicitudes. Quien NO tiene el permiso de asignar y es abogado del estudio
 * solo accede a las solicitudes que tiene asignadas.
 */
class LegalRequestPolicy extends TenantModulePolicy
{
    protected function module(): string
    {
        return 'legal_requests';
    }

    public function view(User $user, Model $record): bool
    {
        return parent::view($user, $record) && $this->canSeeRecord($user, $record);
    }

    public function update(User $user, Model $record): bool
    {
        return parent::update($user, $record) && $this->canSeeRecord($user, $record);
    }

    public function assign(User $user, LegalRequest $record): bool
    {
        return $user->can('legal_requests.assign') && $this->owns($record);
    }

    /** ¿El usuario solo debe ver sus propias solicitudes? */
    public static function restrictedToOwn(User $user): bool
    {
        return ! $user->is_super_admin
            && ! $user->can('legal_requests.assign')
            && $user->lawyerProfile()->exists();
    }

    private function canSeeRecord(User $user, Model $record): bool
    {
        if (! static::restrictedToOwn($user)) {
            return true;
        }

        return (int) $record->getAttribute('lawyer_id') === (int) $user->lawyerProfile()->value('id');
    }
}
