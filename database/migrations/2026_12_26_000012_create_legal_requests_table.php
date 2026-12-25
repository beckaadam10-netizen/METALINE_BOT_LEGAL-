<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 20);                 // SOL-000001 (correlativo por estudio)
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('specialty_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bot_option_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lawyer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->default('consultation'); // consultation | human_handoff | appointment
            $table->string('reason', 500)->nullable();        // motivo GENERAL, sin detalles sensibles
            $table->string('availability')->nullable();
            $table->string('status', 20)->default('new');     // new | pending | in_review | assigned | attended | closed
            $table->text('internal_notes')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('attended_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'reference']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'specialty_id']);
            $table->index(['tenant_id', 'lawyer_id']);
            $table->index(['tenant_id', 'requested_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_requests');
    }
};
