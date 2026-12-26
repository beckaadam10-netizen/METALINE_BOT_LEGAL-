<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Closure;
use Filament\Facades\Filament;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lleva el estudio elegido en el panel al resto de la aplicación:
 * scope de modelos (TenantContext) y roles de Spatie (equipo = estudio).
 */
class ApplyTenantContext
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();

        if ($tenant instanceof Tenant) {
            $user = $request->user();

            abort_if(! $tenant->isActive() && ! $user?->is_super_admin, 403, 'Este estudio está suspendido. Contacta a Metaline.');

            $this->context->set($tenant);
            FilamentTimezone::set($tenant->timezone);
            app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

            // Los roles pudieron cargarse antes de fijar el equipo.
            $user?->unsetRelation('roles')->unsetRelation('permissions');
        }

        return $next($request);
    }
}
