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
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();

            // Relasi ke header invoice dan sumber Bon utuh (sales + sale_items)
            $table->foreignId('invoice_id')
                ->constrained('invoices')
                ->restrictOnDelete();

            $table->foreignId('sale_id')
                ->constrained('sales')
                ->restrictOnDelete();

            $table->foreignId('sale_item_id')
                ->constrained('sale_items')
                ->restrictOnDelete();

            // Klaim DB-level saat invoice diterbitkan (NULL pada draft & cancelled; = sale_item_id saat issued)
            $table->unsignedBigInteger('active_sale_item_id')
                ->nullable()
                ->unique('uq_invoice_items_active_sale_item');

            // Relasi unit kerja sumber dari sales.work_unit_id
            $table->foreignId('work_unit_id')
                ->nullable()
                ->constrained('work_units')
                ->restrictOnDelete();

            // Snapshot header Bon & unit kerja
            $table->string('sale_number_snapshot', 50);
            $table->date('transaction_date_snapshot');
            $table->string('work_unit_name_snapshot', 100)->nullable();

            // Snapshot item & kuantitas identik dengan sale_items
            $table->enum('item_type', ['goods', 'service'])->default('goods');
            $table->string('item_name_snapshot', 255);
            $table->string('item_code_snapshot', 50)->nullable();
            $table->string('unit_name_snapshot', 50);
            $table->unsignedInteger('quantity');

            // Snapshot nilai finansial desimal aman (DECIMAL 15,2; nilai nullable tetap nullable)
            $table->decimal('selling_price', 15, 2);
            $table->decimal('cooperative_price', 15, 2)->nullable();
            $table->decimal('fee_amount', 15, 2)->default(0.00);
            $table->decimal('subtotal_selling_price', 15, 2);
            $table->decimal('subtotal_cooperative_price', 15, 2)->nullable();
            $table->decimal('subtotal_fee', 15, 2)->default(0.00);

            $table->text('notes')->nullable();
            $table->timestamps();

            // Constraints & Indexes
            $table->unique(['invoice_id', 'sale_item_id'], 'uq_invoice_items_invoice_sale_item');
            $table->index(['invoice_id', 'sale_id'], 'idx_invoice_items_invoice_sale');
            $table->index('sale_id', 'idx_invoice_items_sale');
            $table->index('sale_item_id', 'idx_invoice_items_sale_item');
            $table->index('work_unit_id', 'idx_invoice_items_work_unit');
            $table->index(['invoice_id', 'work_unit_id', 'id'], 'idx_invoice_items_invoice_work_unit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
