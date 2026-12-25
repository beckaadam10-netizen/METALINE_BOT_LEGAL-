<?php

namespace App\Models;

use App\Enums\KeywordAction;
use App\Enums\KeywordMatchType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'keyword', 'match_type', 'action', 'target_menu_id', 'reply_text', 'priority', 'is_active'])]
class BotKeyword extends Model
{
    use Auditable, BelongsToTenant;

    protected function casts(): array
    {
        return [
            'match_type' => KeywordMatchType::class,
            'action' => KeywordAction::class,
            'is_active' => 'boolean',
        ];
    }

    public function targetMenu(): BelongsTo
    {
        return $this->belongsTo(BotMenu::class, 'target_menu_id');
    }
}
