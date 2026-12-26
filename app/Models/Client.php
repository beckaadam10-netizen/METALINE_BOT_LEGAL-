<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Persona que escribe al WhatsApp del estudio. Solo datos de contacto.
 */
#[Fillable(['tenant_id', 'wa_id', 'whatsapp_name', 'full_name', 'contact_phone', 'email', 'availability', 'source', 'privacy_notice_accepted_at', 'last_interaction_at', 'internal_notes'])]
class Client extends Model
{
    use Auditable, BelongsToTenant, HasFactory, SoftDeletes;

    /** Valores por defecto en memoria (iguales a los de la migración). */
    protected $attributes = [
        'source' => 'whatsapp',
    ];

    protected function casts(): array
    {
        return [
            'privacy_notice_accepted_at' => 'datetime',
            'last_interaction_at' => 'datetime',
        ];
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function legalRequests(): HasMany
    {
        return $this->hasMany(LegalRequest::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function displayName(): string
    {
        return $this->full_name ?: ($this->whatsapp_name ?: '+'.$this->wa_id);
    }
}
