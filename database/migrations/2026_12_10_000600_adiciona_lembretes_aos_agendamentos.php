<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            // Lembrete do dia anterior (e-mail automático ou WhatsApp pelo painel).
            $table->timestamp('reminded_at')->nullable()->after('canceled_at');
            // O cliente confirmou presença pelo link do agendamento.
            $table->timestamp('customer_confirmed_at')->nullable()->after('reminded_at');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['reminded_at', 'customer_confirmed_at']);
        });
    }
};
