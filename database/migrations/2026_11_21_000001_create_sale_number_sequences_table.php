<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sale_number_sequences', function (Blueprint $table) {
            $table->id();
            $table->enum('transaction_type', ['bon', 'direct']);
            $table->string('period', 6); // Format: YYYYMM (e.g. '202611')
            $table->unsignedInteger('current_sequence')->default(0);
            $table->timestamps();

            // Collision-safe unique composite key per tipe transaksi & periode
            $table->unique(['transaction_type', 'period'], 'uq_sale_sequences_type_period');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_number_sequences');
    }
};

