<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['tenant_id', 'name', 'slug', 'description', 'sort_order', 'is_active'])]
class Specialty extends Model
{
    use Auditable, BelongsToTenant, HasFactory, SoftDeletes;

    /** Valores por defecto en memoria (iguales a los de la migración). */
    protected $attributes = [
        'is_active' => true,
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function lawyers(): BelongsToMany
    {
        return $this->belongsToMany(Lawyer::class);
    }

    public function menu(): HasOne
    {
        return $this->hasOne(BotMenu::class);
    }

    public function legalRequests(): HasMany
    {
        return $this->hasMany(LegalRequest::class);
    }
}
