<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 10);                  // inbound | outbound
            $table->string('wamid', 191)->nullable()->unique(); // ID de Meta: evita procesar duplicados
            $table->string('type', 20)->default('text');      // text | interactive | button | template | image | document | ...
            $table->text('body')->nullable();
            $table->string('interactive_reply_id', 100)->nullable(); // id de botón/fila elegido
            $table->json('payload')->nullable();
            $table->string('status', 15)->default('received'); // received | queued | sent | delivered | read | failed
            $table->boolean('is_automated')->default(false);
            $table->foreignId('sent_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('error_code', 20)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'created_at']);
            $table->index(['tenant_id', 'created_at']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
