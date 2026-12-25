<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Closure;

/**
 * Estudio jurídico "actual" de la petición, del job o del comando.
 *
 * Lo fija quien conoce el tenant: el panel (Filament, en la Fase 3),
 * el webhook de WhatsApp (por phone_number_id) o la API interna de n8n.
 */
class TenantContext
{
    private ?int $tenantId = null;

    public function set(Tenant|int|null $tenant): void
    {
        $this->tenantId = $tenant instanceof Tenant ? $tenant->getKey() : $tenant;
    }

    public function id(): ?int
    {
        return $this->tenantId;
    }

    public function has(): bool
    {
        return $this->tenantId !== null;
    }

    public function clear(): void
    {
        $this->tenantId = null;
    }

    /**
     * Ejecuta un bloque dentro de un tenant y restaura el anterior al terminar.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(Tenant|int $tenant, Closure $callback): mixed
    {
        $previous = $this->tenantId;
        $this->set($tenant);

        try {
            return $callback();
        } finally {
            $this->tenantId = $previous;
        }
    }
}
