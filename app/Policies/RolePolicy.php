<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use App\Tenancy\TenantContext;

class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.view');
    }

    public function view(User $actor, Role $role): bool
    {
        return $actor->can('users.view') && $this->sameTenant($role);
    }

    public function create(User $actor): bool
    {
        return $actor->can('users.create');
    }

    public function update(User $actor, Role $role): bool
    {
        return $actor->can('users.update') && $this->sameTenant($role);
    }

    /** Los roles del sistema no se eliminan; los personalizados, solo si no tienen usuarios. */
    public function delete(User $actor, Role $role): bool
    {
        return $actor->can('users.delete')
            && $this->sameTenant($role)
            && ! $role->isSystemRole()
            && ! $role->users()->exists();
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    private function sameTenant(Role $role): bool
    {
        return (int) $role->tenant_id === app(TenantContext::class)->id();
    }
}
