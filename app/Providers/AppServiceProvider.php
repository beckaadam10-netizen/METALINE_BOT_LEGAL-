<?php

namespace App\Providers;

use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Un contexto de tenant por petición / job (se reinicia entre jobs de la cola).
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        // En desarrollo: error ante relaciones cargadas sin eager loading y atributos inexistentes.
        Model::shouldBeStrict(! $this->app->isProduction());

        // El super administrador de Metaline tiene todos los permisos.
        Gate::before(fn (User $user) => $user->is_super_admin ? true : null);
    }
}
