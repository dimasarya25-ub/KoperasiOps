<?php

namespace Tests\Feature\Sales;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleNumberSequence;
use App\Models\StockMutation;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SaleSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Branch $branch;
    protected WorkUnit $workUnit;
    protected Category $category;
    protected Unit $unit;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->branch = Branch::create([
            'name'      => 'KCU Tulungagung',
            'code'      => 'KCU-TA',
            'is_active' => true,
        ]);

        $this->workUnit = WorkUnit::create([
            'branch_id' => $this->branch->id,
            'name'      => 'Frontliner',
            'code'      => 'FL-01',
            'pic_name'  => 'Siti Aminah',
            'is_active' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Alat Tulis Kantor',
        ]);

        $this->unit = Unit::create([
            'name'   => 'Rim',
            'symbol' => 'rim',
        ]);

        $this->product = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'PRD-HVS-A4',
            'name'        => 'Kertas HVS A4 70gr',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);
    }

    /**
     * 1. Ketiga tabel berhasil dibuat.
     */
    public function test_all_three_sales_tables_exist(): void
    {
        $this->assertTrue(Schema::hasTable('sale_number_sequences'));
        $this->assertTrue(Schema::hasTable('sales'));
        $this->assertTrue(Schema::hasTable('sale_items'));
    }

    /**
     * 2. Seluruh kolom dan tipe data sesuai desain.
     */
    public function test_tables_have_all_required_columns(): void
    {
        // sale_number_sequences columns
        $seqColumns = ['id', 'transaction_type', 'period', 'current_sequence', 'created_at', 'updated_at'];
        foreach ($seqColumns as $col) {
            $this->assertTrue(
                Schema::hasColumn('sale_number_sequences', $col),
                "Column {$col} missing on sale_number_sequences."
            );
        }

        // sales columns
        $saleColumns = [
            'id', 'sale_number', 'physical_bon_number', 'transaction_type',
            'branch_id', 'work_unit_id', 'pic_name', 'customer_name',
            'transaction_date', 'transaction_at', 'status', 'billing_status',
            'total_selling_amount', 'total_cooperative_amount', 'total_fee_amount',
            'notes', 'created_by', 'posted_by', 'posted_at',
            'cancelled_by', 'cancelled_at', 'cancellation_reason',
            'created_at', 'updated_at',
        ];
        foreach ($saleColumns as $col) {
            $this->assertTrue(
                Schema::hasColumn('sales', $col),
                "Column {$col} missing on sales."
            );
        }

        // Pastikan tidak ada kolom batch_uuid pada tabel sales sesuai instruksi khusus
        $this->assertFalse(
            Schema::hasColumn('sales', 'batch_uuid'),
            'sales table must NOT have batch_uuid column per special implementation instruction.'
        );

        // sale_items columns
        $itemColumns = [
            'id', 'sale_id', 'product_id', 'unit_id', 'item_type',
            'item_name_snapshot', 'item_code_snapshot', 'unit_name_snapshot',
            'quantity', 'selling_price', 'cooperative_price', 'fee_amount',
            'subtotal_selling_price', 'subtotal_cooperative_price', 'subtotal_fee',
            'billing_status', 'stock_mutation_id', 'notes',
            'created_at', 'updated_at',
        ];
        foreach ($itemColumns as $col) {
            $this->assertTrue(
                Schema::hasColumn('sale_items', $col),
                "Column {$col} missing on sale_items."
            );
        }
    }

    /**
     * 3. Unique sale_number berfungsi.
     */
    public function test_sale_number_is_unique_when_not_null_and_allows_multiple_nulls(): void
    {
        Sale::create([
            'sale_number'      => 'BON-202611-0001',
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'posted',
            'created_by'       => $this->user->id,
        ]);

        // Duplicate sale_number harus melempar QueryException
        $this->expectException(QueryException::class);
        Sale::create([
            'sale_number'      => 'BON-202611-0001',
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'posted',
            'created_by'       => $this->user->id,
        ]);
    }

    /**
     * 3b. Nullable sale_number pada draft mengizinkan multi-draft.
     */
    public function test_multiple_drafts_with_null_sale_number_are_allowed(): void
    {
        $draft1 = Sale::create([
            'sale_number'      => null,
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'draft',
            'created_by'       => $this->user->id,
        ]);

        $draft2 = Sale::create([
            'sale_number'      => null,
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'draft',
            'created_by'       => $this->user->id,
        ]);

        $this->assertNotNull($draft1->id);
        $this->assertNotNull($draft2->id);
        $this->assertNull($draft1->sale_number);
        $this->assertNull($draft2->sale_number);
    }

    /**
     * 4. Unique sequence (transaction_type, period) berfungsi.
     */
    public function test_sale_number_sequence_unique_composite_key(): void
    {
        SaleNumberSequence::create([
            'transaction_type' => 'bon',
            'period'           => '202611',
            'current_sequence' => 1,
        ]);

        // Duplikat transaction_type + period wajib throw exception
        $this->expectException(QueryException::class);
        SaleNumberSequence::create([
            'transaction_type' => 'bon',
            'period'           => '202611',
            'current_sequence' => 2,
        ]);
    }

    /**
     * 5. Unique (sale_id, product_id) berfungsi.
     */
    public function test_sale_item_product_uniqueness_per_sale(): void
    {
        $sale = Sale::create([
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'draft',
            'created_by'       => $this->user->id,
        ]);

        SaleItem::create([
            'sale_id'                => $sale->id,
            'product_id'             => $this->product->id,
            'unit_id'                => $this->product->unit_id,
            'item_type'              => 'goods',
            'item_name_snapshot'     => $this->product->name,
            'unit_name_snapshot'     => $this->unit->name,
            'quantity'               => 2,
            'selling_price'          => '55000.00',
            'cooperative_price'      => '50000.00',
            'fee_amount'             => '5000.00',
            'subtotal_selling_price' => '110000.00',
            'subtotal_cooperative_price' => '100000.00',
            'subtotal_fee'           => '10000.00',
        ]);

        // Duplikasi produk yang sama pada sale yang sama harus melempar QueryException
        $this->expectException(QueryException::class);
        SaleItem::create([
            'sale_id'                => $sale->id,
            'product_id'             => $this->product->id,
            'unit_id'                => $this->product->unit_id,
            'item_type'              => 'goods',
            'item_name_snapshot'     => $this->product->name,
            'unit_name_snapshot'     => $this->unit->name,
            'quantity'               => 1,
            'selling_price'          => '55000.00',
            'subtotal_selling_price' => '55000.00',
        ]);
    }

    /**
     * 6. Unique stock_mutation_id berfungsi.
     */
    public function test_sale_item_stock_mutation_id_is_unique(): void
    {
        $mutation = StockMutation::create([
            'product_id'       => $this->product->id,
            'unit_id'          => $this->unit->id,
            'mutation_type'    => 'sale',
            'direction'        => 'out',
            'quantity'         => 1,
            'status'           => 'posted',
            'transaction_at'   => now(),
            'created_by'       => $this->user->id,
        ]);

        $sale1 = Sale::create([
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'posted',
            'created_by'       => $this->user->id,
        ]);

        $sale2 = Sale::create([
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'posted',
            'created_by'       => $this->user->id,
        ]);

        SaleItem::create([
            'sale_id'                => $sale1->id,
            'product_id'             => $this->product->id,
            'unit_id'                => $this->product->unit_id,
            'item_type'              => 'goods',
            'item_name_snapshot'     => $this->product->name,
            'unit_name_snapshot'     => $this->unit->name,
            'quantity'               => 1,
            'selling_price'          => '55000.00',
            'subtotal_selling_price' => '55000.00',
            'stock_mutation_id'      => $mutation->id,
        ]);

        // stock_mutation_id yang sama tidak boleh dipakai item lain
        $this->expectException(QueryException::class);
        SaleItem::create([
            'sale_id'                => $sale2->id,
            'product_id'             => $this->product->id,
            'unit_id'                => $this->product->unit_id,
            'item_type'              => 'goods',
            'item_name_snapshot'     => $this->product->name,
            'unit_name_snapshot'     => $this->unit->name,
            'quantity'               => 1,
            'selling_price'          => '55000.00',
            'subtotal_selling_price' => '55000.00',
            'stock_mutation_id'      => $mutation->id,
        ]);
    }

    /**
     * 7. Foreign keys dan restrictOnDelete bekerja.
     */
    public function test_foreign_keys_enforce_restrict_on_delete(): void
    {
        $sale = Sale::create([
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'draft',
            'created_by'       => $this->user->id,
        ]);

        // Branch tidak boleh dihapus bila ada relasi sale aktif
        $this->expectException(QueryException::class);
        $this->branch->forceDelete();
    }

    public function test_sale_cannot_be_deleted_if_it_has_items_due_to_fk_restrict(): void
    {
        $sale = Sale::create([
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'draft',
            'created_by'       => $this->user->id,
        ]);

        SaleItem::create([
            'sale_id'                => $sale->id,
            'product_id'             => $this->product->id,
            'unit_id'                => $this->product->unit_id,
            'item_type'              => 'goods',
            'item_name_snapshot'     => $this->product->name,
            'unit_name_snapshot'     => $this->unit->name,
            'quantity'               => 1,
            'selling_price'          => '55000.00',
            'subtotal_selling_price' => '55000.00',
        ]);

        // Menghapus sale secara langsung tanpa menghapus rincian itemnya wajib throw QueryException (FK restrict)
        // Bypass model event deleting untuk menguji database-level constraint
        $this->expectException(QueryException::class);
        \Illuminate\Support\Facades\DB::table('sales')->where('id', $sale->id)->delete();
    }

    /**
     * 8. Nullable draft fields bekerja.
     */
    public function test_nullable_draft_fields_save_successfully(): void
    {
        $draft = Sale::create([
            'sale_number'              => null,
            'physical_bon_number'      => null,
            'branch_id'                => null,
            'work_unit_id'             => null,
            'pic_name'                 => null,
            'customer_name'            => null,
            'transaction_at'           => null,
            'billing_status'           => null,
            'total_cooperative_amount' => null,
            'notes'                    => null,
            'posted_by'                => null,
            'posted_at'                => null,
            'cancelled_by'             => null,
            'cancelled_at'             => null,
            'cancellation_reason'      => null,
            'transaction_type'         => 'bon',
            'transaction_date'         => '2026-11-21',
            'status'                   => 'draft',
            'created_by'               => $this->user->id,
        ]);

        $this->assertNull($draft->sale_number);
        $this->assertNull($draft->branch_id);
        $this->assertNull($draft->work_unit_id);
        $this->assertNull($draft->pic_name);
        $this->assertNull($draft->transaction_at);
        $this->assertNull($draft->billing_status);
        $this->assertNull($draft->total_cooperative_amount);

        $item = SaleItem::create([
            'sale_id'                    => $draft->id,
            'product_id'                 => $this->product->id,
            'unit_id'                    => $this->product->unit_id,
            'item_type'                  => 'goods',
            'item_name_snapshot'         => $this->product->name,
            'unit_name_snapshot'         => $this->unit->name,
            'quantity'                   => 5,
            'selling_price'              => '10000.00',
            'cooperative_price'          => null, // Nullable saat draft
            'fee_amount'                 => '0.00',
            'subtotal_selling_price'     => '50000.00',
            'subtotal_cooperative_price' => null,
            'subtotal_fee'               => '0.00',
            'billing_status'             => null, // Nullable saat draft
            'stock_mutation_id'          => null, // Nullable saat draft
        ]);

        $this->assertNull($item->cooperative_price);
        $this->assertNull($item->subtotal_cooperative_price);
        $this->assertNull($item->billing_status);
        $this->assertNull($item->stock_mutation_id);
    }

    /**
     * 9. DECIMAL casts bekerja tanpa konversi float yang tidak aman.
     */
    public function test_decimal_casts_maintain_string_precision(): void
    {
        $sale = Sale::create([
            'transaction_type'         => 'bon',
            'transaction_date'         => '2026-11-21',
            'status'                   => 'draft',
            'total_selling_amount'     => '1250000.75',
            'total_cooperative_amount' => '1150000.50',
            'total_fee_amount'         => '100000.25',
            'created_by'               => $this->user->id,
        ]);

        $item = SaleItem::create([
            'sale_id'                    => $sale->id,
            'product_id'                 => $this->product->id,
            'unit_id'                    => $this->product->unit_id,
            'item_type'                  => 'goods',
            'item_name_snapshot'         => $this->product->name,
            'unit_name_snapshot'         => $this->unit->name,
            'quantity'                   => 25,
            'selling_price'              => '50000.03',
            'cooperative_price'          => '46000.02',
            'fee_amount'                 => '4000.01',
            'subtotal_selling_price'     => '1250000.75',
            'subtotal_cooperative_price' => '1150000.50',
            'subtotal_fee'               => '100000.25',
        ]);

        $freshSale = Sale::find($sale->id);
        $freshItem = SaleItem::find($item->id);

        // Memastikan cast desimal mengembalikan string dengan format 2 digit presisi
        $this->assertSame('1250000.75', (string)$freshSale->total_selling_amount);
        $this->assertSame('1150000.50', (string)$freshSale->total_cooperative_amount);
        $this->assertSame('100000.25', (string)$freshSale->total_fee_amount);

        $this->assertSame('50000.03', (string)$freshItem->selling_price);
        $this->assertSame('46000.02', (string)$freshItem->cooperative_price);
        $this->assertSame('4000.01', (string)$freshItem->fee_amount);
        $this->assertSame('1250000.75', (string)$freshItem->subtotal_selling_price);

        // Accessor alias bni_unit_price bekerja secara read-only
        $this->assertSame('50000.03', (string)$freshItem->bni_unit_price);
    }

    /**
     * 10. Model relationships berfungsi.
     */
    public function test_all_model_relationships_work_correctly(): void
    {
        $poster = User::factory()->create();
        $canceller = User::factory()->create();

        $sale = Sale::create([
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'draft',
            'created_by'       => $this->user->id,
            'posted_by'        => $poster->id,
            'cancelled_by'     => $canceller->id,
        ]);

        $item = SaleItem::create([
            'sale_id'                => $sale->id,
            'product_id'             => $this->product->id,
            'unit_id'                => $this->product->unit_id,
            'item_type'              => 'goods',
            'item_name_snapshot'     => $this->product->name,
            'unit_name_snapshot'     => $this->unit->name,
            'quantity'               => 1,
            'selling_price'          => '50000.00',
            'subtotal_selling_price' => '50000.00',
        ]);

        // Sale relationships
        $this->assertInstanceOf(Branch::class, $sale->branch);
        $this->assertSame($this->branch->id, $sale->branch->id);

        $this->assertInstanceOf(WorkUnit::class, $sale->workUnit);
        $this->assertSame($this->workUnit->id, $sale->workUnit->id);

        $this->assertInstanceOf(User::class, $sale->creator);
        $this->assertSame($this->user->id, $sale->creator->id);

        $this->assertInstanceOf(User::class, $sale->poster);
        $this->assertSame($poster->id, $sale->poster->id);

        $this->assertInstanceOf(User::class, $sale->canceller);
        $this->assertSame($canceller->id, $sale->canceller->id);

        $this->assertCount(1, $sale->items);
        $this->assertSame($item->id, $sale->items->first()->id);

        // SaleItem relationships
        $this->assertInstanceOf(Sale::class, $item->sale);
        $this->assertSame($sale->id, $item->sale->id);

        $this->assertInstanceOf(Product::class, $item->product);
        $this->assertSame($this->product->id, $item->product->id);

        $this->assertInstanceOf(Unit::class, $item->unit);
        $this->assertSame($this->unit->id, $item->unit->id);

        // Branch and WorkUnit reverse relationships
        $this->assertTrue($this->branch->sales->contains('id', $sale->id));
        $this->assertTrue($this->workUnit->sales->contains('id', $sale->id));
    }

    /**
     * 11. Total draft dapat diinisialisasi dengan nilai yang valid.
     */
    public function test_draft_totals_initialize_with_valid_default_values(): void
    {
        $sale = Sale::create([
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'draft',
            'created_by'       => $this->user->id,
        ]);

        $this->assertSame('0.00', (string)$sale->total_selling_amount);
        $this->assertSame('0.00', (string)$sale->total_fee_amount);
        $this->assertNull($sale->total_cooperative_amount);

        // Verifikasi setelah reload dari database
        $fresh = $sale->fresh();
        $this->assertSame('0.00', (string)$fresh->total_selling_amount);
        $this->assertSame('0.00', (string)$fresh->total_fee_amount);
        $this->assertNull($fresh->total_cooperative_amount);
    }

    /**
     * 12. Record draft dapat dihapus, sedangkan posted/cancelled dilindungi.
     */
    public function test_draft_can_be_deleted_while_posted_and_cancelled_are_protected(): void
    {
        // 12a. Draft tanpa item dapat dihapus
        $draft = Sale::create([
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'draft',
            'created_by'       => $this->user->id,
        ]);

        $draftId = $draft->id;
        $draft->delete();
        $this->assertNull(Sale::find($draftId));

        // 12b. Posted sale dilarang dihapus (DomainException)
        $posted = Sale::create([
            'sale_number'      => 'BON-202611-0010',
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'posted',
            'created_by'       => $this->user->id,
        ]);

        try {
            $posted->delete();
            $this->fail('Posted sale should not be deletable.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('tidak dapat dihapus', $e->getMessage());
        }

        // 12c. Cancelled sale dilarang dihapus (DomainException)
        $cancelled = Sale::create([
            'sale_number'      => 'BON-202611-0011',
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-21',
            'status'           => 'cancelled',
            'created_by'       => $this->user->id,
        ]);

        try {
            $cancelled->delete();
            $this->fail('Cancelled sale should not be deletable.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('tidak dapat dihapus', $e->getMessage());
        }
    }

    /**
     * 13. Scope Sale::unbilled() hanya mengembalikan transaksi posted + unbilled (M4.2.7 / M-01).
     */
    public function test_scope_unbilled_returns_only_posted_and_unbilled_sales(): void
    {
        $postedUnbilled = Sale::create([
            'sale_number'      => 'BON-202611-0101',
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-25',
            'status'           => 'posted',
            'billing_status'   => 'unbilled',
            'created_by'       => $this->user->id,
        ]);

        Sale::create([
            'sale_number'      => null,
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-25',
            'status'           => 'draft',
            'billing_status'   => null,
            'created_by'       => $this->user->id,
        ]);

        Sale::create([
            'sale_number'         => 'BON-202611-0102',
            'transaction_type'    => 'bon',
            'transaction_date'    => '2026-11-25',
            'status'              => 'cancelled',
            'billing_status'      => 'unbilled',
            'cancellation_reason' => 'Dibatalkan',
            'created_by'          => $this->user->id,
        ]);

        Sale::create([
            'sale_number'      => 'BON-202611-0103',
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-25',
            'status'           => 'posted',
            'billing_status'   => 'billed',
            'created_by'       => $this->user->id,
        ]);

        Sale::create([
            'sale_number'      => 'BON-202611-0104',
            'transaction_type' => 'bon',
            'transaction_date' => '2026-11-25',
            'status'           => 'posted',
            'billing_status'   => 'partially_billed',
            'created_by'       => $this->user->id,
        ]);

        $ids = Sale::unbilled()->pluck('id')->all();

        $this->assertSame([$postedUnbilled->id], $ids);
    }
}

