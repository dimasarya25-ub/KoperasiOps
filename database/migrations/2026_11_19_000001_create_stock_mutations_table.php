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
        Schema::create('stock_mutations', function (Blueprint $table) {
            $table->id();

            // Relasi Produk & Satuan Dasar
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            // Satuan mutasi wajib identik dengan satuan dasar produk saat transaksi
            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            // Relasi Supplier (hanya untuk pembelian/purchase)
            $table->foreignId('supplier_id')
                ->nullable()
                ->constrained('suppliers')
                ->restrictOnDelete();

            // Klasifikasi Mutasi & Arah Arus Stok
            $table->enum('mutation_type', [
                'purchase',
                'sale',          // Dicadangkan untuk Phase 4
                'adjustment',
                'internal_use',
                'donation',
                'initial_stock',
                'reversal',
            ]);

            $table->enum('direction', ['in', 'out']);

            // Kuantitas selalu integer positif
            $table->unsignedInteger('quantity');

            // Status Siklus Hidup Transaksi
            $table->enum('status', ['draft', 'posted', 'reversed'])->default('draft');

            // Referensi Dokumen & Batching
            $table->string('reference_number')->nullable();
            $table->uuid('batch_uuid')->nullable();

            // Uraian operasional & Catatan Tambahan
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();

            // Waktu Kejadian Transaksi (Kronologis)
            $table->dateTime('transaction_at');

            // Audit Trail Posting
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Reversal Link (Contra-entry pair)
            $table->foreignId('reversal_of_id')
                ->nullable()
                ->unique()
                ->constrained('stock_mutations')
                ->restrictOnDelete();

            // Audit Trail Pembuat Transaksi
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            // -------------------------------------------------------------
            // INDEX STRATEGY
            // -------------------------------------------------------------
            $table->index(
                ['product_id', 'status', 'transaction_at', 'id'],
                'idx_mutations_product_timeline'
            );

            $table->index('batch_uuid', 'idx_mutations_batch_uuid');

            $table->index(['mutation_type', 'transaction_at'], 'idx_mutations_type_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_mutations');
    }
};

