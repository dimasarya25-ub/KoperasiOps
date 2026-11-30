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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();

            // Identitas nomor transaksi
            // sale_number: Diterbitkan saat posting, bernilai NULL saat draft
            $table->string('sale_number', 50)->nullable()->unique();
            $table->string('physical_bon_number', 100)->nullable()->index();

            // Klasifikasi transaksi (Default: 'bon')
            $table->enum('transaction_type', ['bon', 'direct'])->default('bon')->index();

            // Pihak pemohon BNI (Nullable saat draft, divalidasi aktif saat posting)
            $table->foreignId('branch_id')
                ->nullable()
                ->constrained('branches')
                ->restrictOnDelete();

            $table->foreignId('work_unit_id')
                ->nullable()
                ->constrained('work_units')
                ->restrictOnDelete();

            $table->string('pic_name', 100)->nullable();
            $table->string('customer_name', 100)->nullable();

            // Tiga timestamp kebijakan waktu
            $table->date('transaction_date')->index();
            $table->dateTime('transaction_at')->nullable()->index();

            // Status siklus hidup transaksi
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft')->index();

            // Status penagihan (Nullable saat draft, 'unbilled' saat posting)
            $table->enum('billing_status', [
                'unbilled',
                'partially_billed',
                'billed',
                'non_billable',
            ])->nullable()->index();

            // Nilai nominal desimal aman (DECIMAL 15,2)
            $table->decimal('total_selling_amount', 15, 2)->default(0.00);
            $table->decimal('total_cooperative_amount', 15, 2)->nullable();
            $table->decimal('total_fee_amount', 15, 2)->default(0.00);

            $table->text('notes')->nullable();

            // Audit Trail Pembuat & Posting
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('posted_at')->nullable();

            // Audit Trail Pembatalan
            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            // Composite Indexes untuk performa filter & laporan
            $table->index(['branch_id', 'work_unit_id'], 'idx_sales_branch_work_unit');
            $table->index(['transaction_date', 'status'], 'idx_sales_date_status');
            $table->index(['transaction_type', 'billing_status'], 'idx_sales_billing');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};

