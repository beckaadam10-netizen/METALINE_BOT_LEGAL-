<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bot_menu_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');         // número que puede escribir el cliente (1..10)
            $table->string('label', 24);                   // título de fila de lista (máx. 24)
            $table->string('description', 72)->nullable(); // descripción de fila (máx. 72)
            $table->string('action', 20);                  // submenu | collect_data | appointment | handoff | reply | main_menu
            $table->foreignId('target_menu_id')->nullable()->constrained('bot_menus')->nullOnDelete();
            $table->foreignId('specialty_id')->nullable()->constrained()->nullOnDelete();
            $table->text('reply_text')->nullable();
            $table->json('payload')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['bot_menu_id', 'number']);
            $table->index(['tenant_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_options');
    }
};
