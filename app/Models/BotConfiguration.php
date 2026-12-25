<?php

namespace App\Models;

use App\Enums\ProcessingMode;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'tenant_id', 'is_enabled', 'processing_mode', 'welcome_message', 'fallback_message', 'privacy_notice',
    'handoff_message', 'handoff_return_message', 'out_of_hours_enabled', 'out_of_hours_message',
    'business_hours', 'holidays', 'data_collection_prompts', 'max_invalid_attempts',
    'session_timeout_minutes', 'handoff_notify_channels', 'handoff_notify_emails',
])]
class BotConfiguration extends Model
{
    use Auditable, BelongsToTenant;

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'processing_mode' => ProcessingMode::class,
            'out_of_hours_enabled' => 'boolean',
            'business_hours' => 'array',
            'holidays' => 'array',
            'data_collection_prompts' => 'array',
            'handoff_notify_channels' => 'array',
            'handoff_notify_emails' => 'array',
        ];
    }
}
