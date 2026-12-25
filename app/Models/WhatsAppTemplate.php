<?php

namespace App\Models;

use App\Enums\WhatsAppTemplateCategory;
use App\Enums\WhatsAppTemplateStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('whatsapp_templates')]
#[Fillable(['tenant_id', 'whatsapp_account_id', 'meta_template_id', 'name', 'language', 'category', 'status', 'purpose', 'components', 'rejection_reason', 'last_synced_at'])]
class WhatsAppTemplate extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'category' => WhatsAppTemplateCategory::class,
            'status' => WhatsAppTemplateStatus::class,
            'components' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    public function whatsappAccount(): BelongsTo
    {
        return $this->belongsTo(WhatsAppAccount::class);
    }
}
