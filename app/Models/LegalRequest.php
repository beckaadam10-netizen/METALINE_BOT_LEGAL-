<?php

namespace App\Models;

use App\Enums\LegalRequestStatus;
use App\Enums\LegalRequestType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'tenant_id', 'reference', 'client_id', 'conversation_id', 'specialty_id', 'bot_option_id', 'lawyer_id', 'type',
    'reason', 'availability', 'status', 'internal_notes', 'requested_at', 'assigned_at', 'attended_at', 'closed_at',
])]
class LegalRequest extends Model
{
    use Auditable, BelongsToTenant, HasFactory, SoftDeletes;

    /** Valores por defecto en memoria (iguales a los de la migración). */
    protected $attributes = [
        'status' => 'new',
        'type' => 'consultation',
    ];

    protected static function booted(): void
    {
        // Correlativo por estudio: SOL-000001, SOL-000002...
        static::creating(function (LegalRequest $request): void {
            $request->requested_at ??= now();

            if (empty($request->reference)) {
                $request->reference = static::nextReference((int) $request->tenant_id);
            }
        });
    }

    public static function nextReference(int $tenantId): string
    {
        // Incluye registros eliminados (soft delete) para no reutilizar números.
        // El índice único (tenant_id, reference) impide duplicados ante concurrencia.
        $last = (int) DB::table('legal_requests')
            ->where('tenant_id', $tenantId)
            ->max(DB::raw('CAST(SUBSTRING(reference, 5) AS UNSIGNED)'));

        return sprintf('SOL-%06d', $last + 1);
    }

    protected function casts(): array
    {
        return [
            'status' => LegalRequestStatus::class,
            'type' => LegalRequestType::class,
            'requested_at' => 'datetime',
            'assigned_at' => 'datetime',
            'attended_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }

    public function botOption(): BelongsTo
    {
        return $this->belongsTo(BotOption::class);
    }

    public function lawyer(): BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
