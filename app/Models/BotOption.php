<?php

namespace App\Models;

use App\Enums\BotOptionAction;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'bot_menu_id', 'number', 'label', 'description', 'action', 'target_menu_id', 'specialty_id', 'reply_text', 'payload', 'sort_order', 'is_active'])]
class BotOption extends Model
{
    use Auditable, BelongsToTenant;

    protected function casts(): array
    {
        return [
            'action' => BotOptionAction::class,
            'payload' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(BotMenu::class, 'bot_menu_id');
    }

    public function targetMenu(): BelongsTo
    {
        return $this->belongsTo(BotMenu::class, 'target_menu_id');
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }
}
