<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bloqueios da agenda:
        // - num dia (date) inteiro ou num período (start_time/end_time);
        // - fixo (recurring) em dias da semana, ex.: almoço das 12h às 13h;
        // - kind "open" libera um feriado nacional para trabalhar.
        Schema::create('schedule_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10)->default('block');
            $table->boolean('recurring')->default(false);
            $table->date('date')->nullable()->index();
            $table->json('weekdays')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('reason', 120)->nullable();
            $table->timestamps();
        });

        Schema::table('appointments', function (Blueprint $table) {
            // Quem criou: "site" (cliente) ou "admin" (pelo painel).
            $table->string('source', 10)->default('site')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn('source'));
        Schema::dropIfExists('schedule_blocks');
    }
};
