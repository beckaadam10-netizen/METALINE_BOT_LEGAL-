<?php

namespace App\Models;

use App\Enums\ConversationMode;
use App\Enums\ConversationStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tenant_id', 'client_id', 'whatsapp_account_id', 'status', 'mode', 'state', 'current_menu_id', 'context',
    'assigned_user_id', 'handoff_requested_at', 'last_inbound_at', 'last_outbound_at', 'window_expires_at', 'closed_at',
])]
class Conversation extends Model
{
    use BelongsToTenant, HasFactory;

    protected function casts(): array
    {
        return [
            'status' => ConversationStatus::class,
            'mode' => ConversationMode::class,
            'context' => 'array',
            'handoff_requested_at' => 'datetime',
            'last_inbound_at' => 'datetime',
            'last_outbound_at' => 'datetime',
            'window_expires_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function whatsappAccount(): BelongsTo
    {
        return $this->belongsTo(WhatsAppAccount::class);
    }

    public function currentMenu(): BelongsTo
    {
        return $this->belongsTo(BotMenu::class, 'current_menu_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function legalRequests(): HasMany
    {
        return $this->hasMany(LegalRequest::class);
    }

    public function isHandledByHuman(): bool
    {
        return $this->mode === ConversationMode::Human;
    }

    /** ¿Sigue abierta la ventana de 24 h para enviar texto libre? */
    public function isWithinServiceWindow(): bool
    {
        return $this->window_expires_at !== null && $this->window_expires_at->isFuture();
    }
}
