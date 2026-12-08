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
        Schema::create('document_number_sequences', function (Blueprint $table) {
            $table->id();

            // Satu sequence bersama untuk dokumen penagihan (nota tagihan & surat pengantar)
            $table->string('sequence_key', 50);
            $table->string('period', 10);
            $table->unsignedInteger('current_sequence')->default(0);
            $table->timestamps();

            // Collision-safe unique composite key per sequence stream & periode
            $table->unique(['sequence_key', 'period'], 'uq_document_sequences_key_period');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_number_sequences');
    }
};

