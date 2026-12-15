<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Orçamentos feitos no painel para mandar ao cliente em PDF.
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name', 120);
            $table->string('phone', 20)->nullable();
            $table->string('vehicle_model', 80)->nullable();
            $table->string('vehicle_size', 20)->nullable();
            $table->json('items');
            $table->unsignedInteger('discount_cents')->default(0);
            $table->unsignedInteger('total_cents');
            $table->text('notes')->nullable();
            $table->date('valid_until');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
    }
};
