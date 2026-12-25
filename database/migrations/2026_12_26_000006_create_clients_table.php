<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Solo datos de contacto: nada de información jurídica sensible.
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('wa_id', 32);                   // ID de WhatsApp (número en formato internacional)
            $table->string('whatsapp_name')->nullable();   // nombre de perfil de WhatsApp
            $table->string('full_name')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('availability')->nullable();
            $table->string('source', 20)->default('whatsapp');
            $table->timestamp('privacy_notice_accepted_at')->nullable();
            $table->timestamp('last_interaction_at')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'wa_id']);
            $table->index(['tenant_id', 'full_name']);
            $table->index(['tenant_id', 'last_interaction_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
