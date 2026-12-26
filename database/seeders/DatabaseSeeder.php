<?php

namespace Database\Seeders;

use App\Enums\TenantStatus;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(TenantProvisioner $provisioner): void
    {
        // Super administrador de Metaline (credenciales en .env: SEED_SUPERADMIN_*).
        $password = env('SEED_SUPERADMIN_PASSWORD') ?: Str::password(16);

        $admin = User::firstOrCreate(
            ['email' => env('SEED_SUPERADMIN_EMAIL', 'admin@metaline.dev')],
            ['name' => 'Administrador Metaline', 'password' => $password, 'email_verified_at' => now()],
        );
        $admin->forceFill(['is_super_admin' => true])->save();

        if ($admin->wasRecentlyCreated && ! env('SEED_SUPERADMIN_PASSWORD')) {
            $this->command?->warn("Super admin creado: {$admin->email} / {$password} (guárdala en SEED_SUPERADMIN_PASSWORD).");
        }

        // Estudio de demostración con menús y respuestas por defecto.
        $demo = Tenant::firstOrCreate(
            ['slug' => 'estudio-demo'],
            ['name' => 'Estudio Jurídico Demo', 'status' => TenantStatus::Trial, 'timezone' => 'America/La_Paz', 'contact_email' => 'contacto@estudio-demo.test'],
        );

        $demo->users()->syncWithoutDetaching([$admin->id]);
        $provisioner->provision($demo);

        $this->command?->info('Estudio demo listo: '.$demo->name);

        // Usuarios de prueba por rol (solo fuera de producción).
        if (! app()->isProduction()) {
            $this->call([DemoUsersSeeder::class, DemoDataSeeder::class]);
        }
    }
}
