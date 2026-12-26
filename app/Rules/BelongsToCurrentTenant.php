<?php

namespace App\Rules;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Verifica que uno o varios IDs pertenezcan al estudio activo.
 * Úsala en todo selector que relacione registros (especialidades, clientes, abogados...).
 */
class BelongsToCurrentTenant implements ValidationRule
{
    /**
     * @param  class-string<Model>  $model
     */
    public function __construct(private readonly string $model) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $ids = array_values(array_filter((array) $value, fn ($id) => filled($id)));

        if ($ids === []) {
            return;
        }

        $tenantId = app(TenantContext::class)->id();

        $found = $this->model::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereKey($ids)
            ->count();

        if ($tenantId === null || $found !== count(array_unique($ids))) {
            $fail('La selección incluye registros que no pertenecen a este estudio.');
        }
    }
}
