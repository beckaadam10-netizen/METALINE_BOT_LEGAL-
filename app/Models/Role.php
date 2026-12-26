<?php

namespace App\Models;

use App\Authorization\PermissionRegistry;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Rol de un estudio. Los roles del sistema (admin_estudio, abogado, asistente)
 * no se pueden renombrar ni eliminar, pero sus permisos sí se pueden ajustar.
 */
class Role extends SpatieRole
{
    use Auditable;

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isSystemRole(): bool
    {
        return array_key_exists($this->name, PermissionRegistry::ROLE_LABELS);
    }

    public function displayName(): string
    {
        return PermissionRegistry::ROLE_LABELS[$this->name] ?? $this->name;
    }
}
