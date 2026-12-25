<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('keyword', 100);
            $table->string('match_type', 15)->default('exact');   // exact | contains | starts_with
            $table->string('action', 20);                         // main_menu | handoff | reply | submenu | cancel | appointment
            $table->foreignId('target_menu_id')->nullable()->constrained('bot_menus')->nullOnDelete();
            $table->text('reply_text')->nullable();
            $table->smallInteger('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'keyword']);
            $table->index(['tenant_id', 'is_active', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_keywords');
    }
};
