<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Tenancy\MissingTenantException;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aísla el modelo por estudio jurídico:
 *  - consulta siempre filtrada por el tenant activo;
 *  - completa tenant_id al crear;
 *  - nunca guarda un registro sin tenant ni permite moverlo a otro tenant.
 *
 * @mixin Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            $context = app(TenantContext::class);

            if (empty($model->tenant_id) && $context->has()) {
                $model->tenant_id = $context->id();
            }

            if (empty($model->tenant_id)) {
                throw MissingTenantException::forModel($model::class);
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('tenant_id') && $model->getOriginal('tenant_id') !== null) {
                throw new \LogicException('No se puede cambiar el estudio (tenant_id) de un registro existente.');
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Consulta sin filtro de tenant (solo para procesos de plataforma: super admin, webhooks).
     */
    public static function withoutTenancy(): Builder
    {
        return static::withoutGlobalScope(TenantScope::class);
    }
}
