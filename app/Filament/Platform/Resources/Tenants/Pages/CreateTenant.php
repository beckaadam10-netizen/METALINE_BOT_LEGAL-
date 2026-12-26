<?php

namespace App\Filament\Platform\Resources\Tenants\Pages;

use App\Authorization\PermissionRegistry;
use App\Filament\Platform\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $admin = array_intersect_key($data, array_flip(['admin_name', 'admin_email', 'admin_password']));
        $data = array_diff_key($data, $admin);

        return DB::transaction(function () use ($data, $admin): Tenant {
            $tenant = Tenant::create($data);
            app(TenantProvisioner::class)->provision($tenant);

            if (filled($admin['admin_email'] ?? null)) {
                $user = User::create([
                    'name' => $admin['admin_name'],
                    'email' => $admin['admin_email'],
                    'password' => $admin['admin_password'],
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
                $tenant->users()->attach($user);

                $registrar = app(PermissionRegistrar::class);
                $previousTeam = $registrar->getPermissionsTeamId();
                $registrar->setPermissionsTeamId($tenant->id);
                $user->assignRole(PermissionRegistry::ROLE_ADMIN);
                $registrar->setPermissionsTeamId($previousTeam);
            }

            return $tenant;
        });
    }
}
