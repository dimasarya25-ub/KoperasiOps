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
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();

            // Relasi ke Induk Transaksi
            $table->foreignId('sale_id')
                ->constrained('sales')
                ->restrictOnDelete();

            // Relasi Katalog Produk & Satuan Dasar
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            // Snapshot Klasifikasi Produk saat Transaksi
            $table->enum('item_type', ['goods', 'service'])->default('goods');

            // Pembekuan Snapshot Identitas Produk & Satuan
            $table->string('item_name_snapshot', 255);
            $table->string('item_code_snapshot', 50)->nullable();
            $table->string('unit_name_snapshot', 50);

            // Kuantitas Transaksi (Integer Positif >= 1)
            $table->unsignedInteger('quantity');

            // Snapshot Harga Satuan Desimal Aman
            $table->decimal('selling_price', 15, 2);
            $table->decimal('cooperative_price', 15, 2)->nullable();
            $table->decimal('fee_amount', 15, 2)->default(0.00);

            // Snapshot Nilai Subtotal Desimal Aman
            $table->decimal('subtotal_selling_price', 15, 2);
            $table->decimal('subtotal_cooperative_price', 15, 2)->nullable();
            $table->decimal('subtotal_fee', 15, 2)->default(0.00);

            // Single Source of Truth Status Penagihan (Phase 5 Billing)
            // Bernilai NULL saat draft, 'unbilled' saat posted
            $table->enum('billing_status', [
                'unbilled',
                'billed',
                'non_billable',
            ])->nullable()->index();

            // Relasi Mutasi Stok Fisik (Hanya untuk tipe 'goods' saat posted)
            $table->foreignId('stock_mutation_id')
                ->nullable()
                ->unique()
                ->constrained('stock_mutations')
                ->restrictOnDelete();

            $table->text('notes')->nullable();
            $table->timestamps();

            // Constraints & Indexes
            // Anti-duplikasi produk per lembar bon transaksi di tingkat database
            $table->unique(['sale_id', 'product_id'], 'uq_sale_items_sale_product');
            $table->index('product_id', 'idx_sale_items_product');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};

