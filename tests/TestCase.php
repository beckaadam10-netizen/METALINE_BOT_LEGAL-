<?php

namespace Tests;

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsTenant(Tenant $tenant): void
    {
        app(TenantContext::class)->set($tenant);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
    }

    protected function withoutTenant(): void
    {
        app(TenantContext::class)->clear();
    }

    protected function provisionedTenant(array $attributes = []): Tenant
    {
        $tenant = Tenant::factory()->create($attributes);
        app(TenantProvisioner::class)->provision($tenant);

        return $tenant;
    }

    /** Crea un usuario del estudio con el rol indicado. */
    protected function studioUser(Tenant $tenant, string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->tenants()->attach($tenant);

        $registrar = app(PermissionRegistrar::class);
        $previous = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($tenant->id);
        $user->assignRole($role);
        $registrar->setPermissionsTeamId($previous);

        return $user;
    }

    /** Simula estar dentro del panel del estudio (para pruebas Livewire). */
    protected function enterStudioPanel(User $user, Tenant $tenant): void
    {
        $this->actingAs($user);
        Filament::setCurrentPanel('admin');
        Filament::setTenant($tenant);
        $this->actingAsTenant($tenant);
        $user->unsetRelation('roles')->unsetRelation('permissions');
    }
}
