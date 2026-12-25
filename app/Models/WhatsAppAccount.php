<?php

namespace App\Models;

use App\Enums\WhatsAppAccountStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('whatsapp_accounts')]
#[Fillable(['tenant_id', 'name', 'phone_number_id', 'waba_id', 'display_phone_number', 'access_token', 'app_secret', 'status', 'is_default', 'last_webhook_at', 'last_error'])]
#[Hidden(['access_token', 'app_secret'])]
class WhatsAppAccount extends Model
{
    use Auditable, BelongsToTenant, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'app_secret' => 'encrypted',
            'status' => WhatsAppAccountStatus::class,
            'is_default' => 'boolean',
            'last_webhook_at' => 'datetime',
        ];
    }

    public function templates(): HasMany
    {
        return $this->hasMany(WhatsAppTemplate::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }
}
