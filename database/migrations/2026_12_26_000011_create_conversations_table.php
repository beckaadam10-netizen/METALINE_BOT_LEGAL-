<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 10)->default('open');   // open | closed
            $table->string('mode', 10)->default('bot');      // bot | human
            $table->string('state', 40)->default('idle');    // paso de la máquina de estados
            $table->foreignId('current_menu_id')->nullable()->constrained('bot_menus')->nullOnDelete();
            $table->json('context')->nullable();             // datos temporales del flujo
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handoff_requested_at')->nullable();
            $table->timestamp('last_inbound_at')->nullable();
            $table->timestamp('last_outbound_at')->nullable();
            $table->timestamp('window_expires_at')->nullable(); // ventana de atención de 24 h
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'client_id', 'status']);
            $table->index(['tenant_id', 'status', 'mode']);
            $table->index(['tenant_id', 'last_inbound_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
