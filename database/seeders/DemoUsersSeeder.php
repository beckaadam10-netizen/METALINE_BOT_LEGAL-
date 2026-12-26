<?php

namespace Database\Seeders;

use App\Authorization\PermissionRegistry;
use App\Models\Lawyer;
use App\Models\Specialty;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * Un usuario por rol en el estudio demo, para probar el panel con cada nivel de permisos.
 * Contraseña común: SEED_DEMO_PASSWORD (.env). Solo para desarrollo.
 */
class DemoUsersSeeder extends Seeder
{
    public const USERS = [
        ['email' => 'admin@estudio-demo.test', 'name' => 'Laura Méndez', 'role' => PermissionRegistry::ROLE_ADMIN],
        ['email' => 'abogado@estudio-demo.test', 'name' => 'Dr. Jorge Paredes', 'role' => PermissionRegistry::ROLE_LAWYER],
        ['email' => 'asistente@estudio-demo.test', 'name' => 'Sofía Quispe', 'role' => PermissionRegistry::ROLE_ASSISTANT],
    ];

    public function run(): void
    {
        $tenant = Tenant::where('slug', 'estudio-demo')->firstOrFail();
        $password = env('SEED_DEMO_PASSWORD') ?: Str::password(16);

        $registrar = app(PermissionRegistrar::class);
        $previousTeam = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($tenant->id);

        foreach (self::USERS as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'password' => $password, 'email_verified_at' => now()],
            );

            $user->tenants()->syncWithoutDetaching([$tenant->id]);
            $user->syncRoles([$data['role']]);
        }

        $registrar->setPermissionsTeamId($previousTeam);

        // El usuario abogado también figura como abogado del estudio (penal y civil).
        app(TenantContext::class)->run($tenant, function (): void {
            $user = User::where('email', 'abogado@estudio-demo.test')->first();

            $lawyer = Lawyer::firstOrCreate(
                ['user_id' => $user->id],
                ['full_name' => $user->name, 'email' => $user->email, 'phone' => '70000001', 'license_number' => 'MAT-0001'],
            );

            $lawyer->specialties()->syncWithoutDetaching(
                Specialty::whereIn('slug', ['penal', 'civil'])->pluck('id')->all(),
            );
        });

        if (! env('SEED_DEMO_PASSWORD')) {
            $this->command?->warn("Usuarios demo creados con contraseña {$password} (guárdala en SEED_DEMO_PASSWORD).");
        }

        $this->command?->info('Usuarios demo: '.implode(', ', array_column(self::USERS, 'email')));
    }
}
