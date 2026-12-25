<?php

namespace App\Models;

use App\Enums\BotMenuType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['tenant_id', 'parent_id', 'specialty_id', 'key', 'title', 'body', 'footer', 'button_label', 'type', 'is_root', 'is_active', 'sort_order'])]
class BotMenu extends Model
{
    use Auditable, BelongsToTenant, SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => BotMenuType::class,
            'is_root' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(BotOption::class)->orderBy('sort_order')->orderBy('number');
    }
}
