<?php

namespace App\Policies;

use App\Models\User;
use App\Tenancy\TenantContext;

/**
 * Gestión de usuarios dentro del estudio activo.
 * (El super administrador pasa por Gate::before.)
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.view');
    }

    public function view(User $actor, User $user): bool
    {
        return $actor->can('users.view') && $this->sameTenant($user);
    }

    public function create(User $actor): bool
    {
        return $actor->can('users.create');
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->can('users.update') && $this->sameTenant($user) && ! $user->is_super_admin;
    }

    /** "Eliminar" = quitar al usuario del estudio activo. */
    public function delete(User $actor, User $user): bool
    {
        return $actor->can('users.delete')
            && $this->sameTenant($user)
            && ! $user->is_super_admin
            && ! $actor->is($user);
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    private function sameTenant(User $user): bool
    {
        $tenantId = app(TenantContext::class)->id();

        return $tenantId !== null && $user->tenants()->whereKey($tenantId)->exists();
    }
}
