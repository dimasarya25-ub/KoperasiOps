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
        Schema::create('document_number_registries', function (Blueprint $table) {
            $table->id();

            // Tahun kalender penomoran dokumen (Januari-Desember)
            $table->unsignedSmallInteger('document_year');

            // Nomor urut numerik (1..999 untuk operasional manual, mendukung referensi historis 3+ digit)
            $table->unsignedSmallInteger('sequence_number');

            // Format lengkap dokumen (contoh: TLA/KSC/001 atau format historis eksisting)
            $table->string('formatted_number', 50);

            // Jenis dokumen dalam kelompok penomoran bersama (Nota Tagihan & Surat Pengantar)
            $table->enum('document_type', ['invoice', 'cover_letter']);

            // Relasi opsional ke tabel invoices (NULL untuk arsip referensi eksternal atau dokumen historis non-record)
            $table->foreignId('invoice_id')
                ->nullable()
                ->constrained('invoices')
                ->restrictOnDelete();

            // Label referensi dan asal entri untuk keterlacakan histori maupun arsip non-aplikasi
            $table->string('reference_label', 200)->nullable();
            $table->string('source_type', 50)->default('application_invoice');

            // Audit penerbitan (nullable untuk referensi arsip historis)
            $table->foreignId('issued_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('issued_at')->nullable();
            $table->timestamps();

            // Benteng keunikan tingkat database: 1 nomor hanya boleh terbit 1 kali per tahun lintas Nota & Surat
            $table->unique(['document_year', 'sequence_number'], 'uq_doc_reg_year_seq');
            $table->unique(['document_year', 'formatted_number'], 'uq_doc_reg_year_formatted');
            $table->unique(['document_type', 'invoice_id'], 'uq_doc_reg_type_invoice');

            $table->index(['document_year', 'document_type'], 'idx_doc_reg_year_type');
            $table->index('invoice_id', 'idx_doc_reg_invoice');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_number_registries');
    }
};

