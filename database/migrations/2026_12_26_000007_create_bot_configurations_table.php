<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(true);
            $table->string('processing_mode', 10)->default('n8n');   // n8n | direct
            $table->text('welcome_message');
            $table->text('fallback_message');
            $table->text('privacy_notice')->nullable();
            $table->text('handoff_message');
            $table->text('handoff_return_message');
            $table->boolean('out_of_hours_enabled')->default(true);
            $table->text('out_of_hours_message');
            $table->json('business_hours')->nullable();              // {"mon":[["08:30","12:30"],["14:30","18:30"]],...}
            $table->json('holidays')->nullable();                    // ["2027-01-01", ...]
            $table->json('data_collection_prompts')->nullable();     // textos para pedir nombre, motivo, teléfono, disponibilidad
            $table->unsignedTinyInteger('max_invalid_attempts')->default(3);
            $table->unsignedSmallInteger('session_timeout_minutes')->default(720);
            $table->json('handoff_notify_channels')->nullable();     // ["email","whatsapp"]
            $table->json('handoff_notify_emails')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_configurations');
    }
};
