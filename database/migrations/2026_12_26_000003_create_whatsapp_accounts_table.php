<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            // phone_number_id identifica al estudio en el webhook único de Meta.
            $table->string('phone_number_id', 64)->unique();
            $table->string('waba_id', 64)->nullable();
            $table->string('display_phone_number', 30)->nullable();
            $table->text('access_token')->nullable();      // cifrado (cast encrypted)
            $table->text('app_secret')->nullable();        // opcional, cifrado; si es null se usa el global
            $table->string('status', 20)->default('pending');
            $table->boolean('is_default')->default(true);
            $table->timestamp('last_webhook_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_accounts');
    }
};
