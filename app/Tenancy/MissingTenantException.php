<?php

namespace App\Tenancy;

use RuntimeException;

class MissingTenantException extends RuntimeException
{
    public static function forModel(string $model): self
    {
        return new self("No se puede guardar [{$model}] sin tenant_id: no hay estudio activo en el contexto.");
    }
}
