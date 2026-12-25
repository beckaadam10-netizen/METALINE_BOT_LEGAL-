<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('bot_menus')->nullOnDelete();
            $table->foreignId('specialty_id')->nullable()->constrained()->nullOnDelete();
            $table->string('key', 50);                     // identificador estable: main, penal, civil...
            $table->string('title', 60);                   // encabezado (máx. 60 en WhatsApp)
            $table->text('body');                          // cuerpo (máx. 1024 en WhatsApp)
            $table->string('footer', 60)->nullable();
            $table->string('button_label', 20)->nullable(); // botón de la lista (máx. 20)
            $table->string('type', 10)->default('list');   // list | buttons | text
            $table->boolean('is_root')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'key']);
            $table->index(['tenant_id', 'is_root']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_menus');
    }
};
