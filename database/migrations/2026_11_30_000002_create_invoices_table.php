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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();

            // Nomor resmi tagihan (NULL saat draft, unik setelah diterbitkan)
            $table->string('invoice_number', 50)->nullable()->unique();

            // Cabang penerima tagihan (1 Invoice = 1 Cabang; beberapa invoice per cabang/periode diizinkan)
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete();

            // Snapshot identitas cabang saat transaksi penagihan
            $table->string('branch_name_snapshot', 150);
            $table->string('branch_code_snapshot', 30)->nullable();

            // Tanggal dokumen & rentang periode Bon yang dicakup
            $table->date('invoice_date');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('subject', 200)->nullable();

            // Siklus hidup invoice & status pembayaran (disiapkan untuk fase berikutnya)
            $table->enum('status', ['draft', 'issued', 'cancelled'])->default('draft');
            $table->enum('payment_status', ['unpaid', 'partially_paid', 'paid'])->nullable();

            // Total finansial desimal aman (DECIMAL 15,2; nilai nullable tetap nullable)
            $table->decimal('total_selling_amount', 15, 2)->default(0.00);
            $table->decimal('total_cooperative_amount', 15, 2)->nullable();
            $table->decimal('total_fee_amount', 15, 2)->default(0.00);

            $table->text('notes')->nullable();

            // Audit trail pembuat, penerbit, dan pembatal
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('issued_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('issued_at')->nullable();

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            // Indexes untuk filter cabang, periode, status, dan readiness pembayaran
            // Catatan: Tidak ada unique constraint (branch_id, period) agar multi-invoice per cabang/periode tetap dimungkinkan
            $table->index('branch_id', 'idx_invoices_branch');
            $table->index('invoice_date', 'idx_invoices_date');
            $table->index(['period_start', 'period_end'], 'idx_invoices_period');
            $table->index('status', 'idx_invoices_status');
            $table->index('payment_status', 'idx_invoices_payment_status');
            $table->index(['branch_id', 'status', 'invoice_date'], 'idx_invoices_branch_status_date');
            $table->index(['status', 'payment_status'], 'idx_invoices_status_payment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};

