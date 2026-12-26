<?php

namespace App\Policies;

use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;

/**
 * Política base para los módulos del estudio: exige el permiso "{módulo}.{acción}"
 * y que el registro pertenezca al estudio activo.
 */
abstract class TenantModulePolicy
{
    /** Prefijo del permiso, por ejemplo "clients". */
    abstract protected function module(): string;

    public function viewAny(User $user): bool
    {
        return $user->can($this->module().'.view');
    }

    public function view(User $user, Model $record): bool
    {
        return $user->can($this->module().'.view') && $this->owns($record);
    }

    public function create(User $user): bool
    {
        return $user->can($this->module().'.create');
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can($this->module().'.update') && $this->owns($record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can($this->module().'.delete') && $this->owns($record);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can($this->module().'.delete');
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->delete($user, $record);
    }

    public function restoreAny(User $user): bool
    {
        return $this->deleteAny($user);
    }

    /** El borrado definitivo no se ofrece en el panel (se conserva el historial). */
    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    protected function owns(Model $record): bool
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null && (int) $record->getAttribute('tenant_id') === $tenantId;
    }
}
