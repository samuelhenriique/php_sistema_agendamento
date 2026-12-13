<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // owner = dono (vê tudo); staff = funcionário (agenda e clientes, sem números nem configurações).
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('owner')->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
