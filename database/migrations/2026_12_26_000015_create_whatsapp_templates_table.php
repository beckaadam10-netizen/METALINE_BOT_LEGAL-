<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_account_id')->constrained()->cascadeOnDelete();
            $table->string('meta_template_id', 64)->nullable();
            $table->string('name', 512);
            $table->string('language', 10)->default('es');
            $table->string('category', 20)->default('utility'); // utility | marketing | authentication
            $table->string('status', 15)->default('pending');   // pending | approved | rejected | paused | disabled
            $table->string('purpose', 40)->nullable();          // uso interno: appointment_confirmation, appointment_reminder...
            $table->json('components')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['whatsapp_account_id', 'name', 'language'], 'wa_templates_account_name_lang_unique');
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_templates');
    }
};
