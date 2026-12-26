<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

/**
 * Solo el super administrador gestiona estudios (vía Gate::before); nadie más.
 */
class TenantPolicy
{
    public function viewAny(User $actor): bool
    {
        return false;
    }

    public function view(User $actor, Tenant $tenant): bool
    {
        return false;
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function update(User $actor, Tenant $tenant): bool
    {
        return false;
    }

    public function delete(User $actor, Tenant $tenant): bool
    {
        return false;
    }
}
