<?php

namespace Tests\Feature\Billing;

use App\Models\Branch;
use App\Models\Category;
use App\Models\DocumentNumberRegistry;
use App\Models\DocumentNumberSequence;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InvoiceSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Branch $branch;
    protected WorkUnit $workUnit;
    protected WorkUnit $secondWorkUnit;
    protected Category $category;
    protected Unit $unit;
    protected Product $goodsProduct;
    protected Product $serviceProduct;
    protected Sale $postedSale;
    protected SaleItem $goodsSaleItem;
    protected SaleItem $serviceSaleItem;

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

        $this->secondWorkUnit = WorkUnit::create([
            'branch_id' => $this->branch->id,
            'name'      => 'PMC 1',
            'code'      => 'PMC-01',
            'pic_name'  => 'Budi Santoso',
            'is_active' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Alat Tulis & Layanan',
        ]);

        $this->unit = Unit::create([
            'name'   => 'Rim',
            'symbol' => 'rim',
        ]);

        $this->goodsProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'PRD-HVS-A4',
            'name'        => 'Kertas HVS A4',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'SRV-FC',
            'name'        => 'Jasa Fotocopy',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);

        $this->postedSale = Sale::create([
            'sale_number'              => 'BON-202611-0001',
            'transaction_type'         => 'bon',
            'branch_id'                => $this->branch->id,
            'work_unit_id'             => $this->workUnit->id,
            'pic_name'                 => 'Siti Aminah',
            'transaction_date'         => '2026-11-21',
            'transaction_at'           => '2026-11-21 10:00:00',
            'status'                   => 'posted',
            'billing_status'           => 'unbilled',
            'total_selling_amount'     => '160000.00',
            'total_cooperative_amount' => '100000.00',
            'total_fee_amount'         => '10000.00',
            'created_by'               => $this->user->id,
            'posted_by'                => $this->user->id,
            'posted_at'                => now(),
        ]);

        $this->goodsSaleItem = SaleItem::create([
            'sale_id'                    => $this->postedSale->id,
            'product_id'                 => $this->goodsProduct->id,
            'unit_id'                    => $this->unit->id,
            'item_type'                  => 'goods',
            'item_name_snapshot'         => $this->goodsProduct->name,
            'item_code_snapshot'         => $this->goodsProduct->code,
            'unit_name_snapshot'         => $this->unit->name,
            'quantity'                   => 2,
            'selling_price'              => '55000.00',
            'cooperative_price'          => '50000.00',
            'fee_amount'                 => '5000.00',
            'subtotal_selling_price'     => '110000.00',
            'subtotal_cooperative_price' => '100000.00',
            'subtotal_fee'               => '10000.00',
            'billing_status'             => 'unbilled',
        ]);

        $this->serviceSaleItem = SaleItem::create([
            'sale_id'                    => $this->postedSale->id,
            'product_id'                 => $this->serviceProduct->id,
            'unit_id'                    => $this->unit->id,
            'item_type'                  => 'service',
            'item_name_snapshot'         => $this->serviceProduct->name,
            'item_code_snapshot'         => $this->serviceProduct->code,
            'unit_name_snapshot'         => $this->unit->name,
            'quantity'                   => 1,
            'selling_price'              => '50000.00',
            'cooperative_price'          => null,
            'fee_amount'                 => '0.00',
            'subtotal_selling_price'     => '50000.00',
            'subtotal_cooperative_price' => null,
            'subtotal_fee'               => '0.00',
            'billing_status'             => 'unbilled',
        ]);
    }

    public function test_all_three_phase5_tables_exist(): void
    {
        $this->assertTrue(Schema::hasTable('document_number_sequences'));
        $this->assertTrue(Schema::hasTable('document_number_registries'));
        $this->assertTrue(Schema::hasTable('invoices'));
        $this->assertTrue(Schema::hasTable('invoice_items'));
    }

    public function test_all_required_columns_exist_on_phase5_tables(): void
    {
        foreach (['id', 'sequence_key', 'period', 'current_sequence', 'created_at', 'updated_at'] as $col) {
            $this->assertTrue(
                Schema::hasColumn('document_number_sequences', $col),
                "Column {$col} missing on document_number_sequences."
            );
        }

        foreach ([
            'id', 'document_year', 'sequence_number', 'formatted_number', 'document_type',
            'invoice_id', 'reference_label', 'source_type', 'issued_by', 'issued_at',
            'created_at', 'updated_at',
        ] as $col) {
            $this->assertTrue(
                Schema::hasColumn('document_number_registries', $col),
                "Column {$col} missing on document_number_registries."
            );
        }

        $invoiceColumns = [
            'id', 'invoice_number', 'document_year', 'branch_id', 'branch_name_snapshot', 'branch_code_snapshot',
            'invoice_date', 'period_start', 'period_end', 'subject',
            'status', 'payment_status',
            'total_selling_amount', 'total_cooperative_amount', 'total_fee_amount',
            'notes', 'created_by', 'issued_by', 'issued_at',
            'cancelled_by', 'cancelled_at', 'cancellation_reason',
            'created_at', 'updated_at',
        ];
        foreach ($invoiceColumns as $col) {
            $this->assertTrue(
                Schema::hasColumn('invoices', $col),
                "Column {$col} missing on invoices."
            );
        }

        $itemColumns = [
            'id', 'invoice_id', 'sale_id', 'sale_item_id', 'active_sale_item_id', 'work_unit_id',
            'sale_number_snapshot', 'transaction_date_snapshot', 'work_unit_name_snapshot',
            'item_type', 'item_name_snapshot', 'item_code_snapshot', 'unit_name_snapshot',
            'quantity', 'selling_price', 'cooperative_price', 'fee_amount',
            'subtotal_selling_price', 'subtotal_cooperative_price', 'subtotal_fee',
            'notes', 'created_at', 'updated_at',
        ];
        foreach ($itemColumns as $col) {
            $this->assertTrue(
                Schema::hasColumn('invoice_items', $col),
                "Column {$col} missing on invoice_items."
            );
        }
    }

    public function test_document_number_sequence_is_shared_and_defaults_to_zero(): void
    {
        $seq = DocumentNumberSequence::create([
            'sequence_key' => 'ksc_billing',
            'period'       => 'GLOBAL',
        ]);

        $fresh = $seq->fresh();
        $this->assertSame('ksc_billing', $fresh->sequence_key);
        $this->assertSame('GLOBAL', $fresh->period);
        $this->assertSame(0, $fresh->current_sequence);

        $this->expectException(QueryException::class);
        DocumentNumberSequence::create([
            'sequence_key' => 'ksc_billing',
            'period'       => 'GLOBAL',
        ]);
    }

    public function test_invoice_number_is_unique_when_set_and_allows_multiple_null_drafts(): void
    {
        $draft1 = Invoice::create([
            'invoice_number'       => null,
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'branch_code_snapshot' => $this->branch->code,
            'invoice_date'         => '2026-11-30',
            'created_by'           => $this->user->id,
        ]);

        $draft2 = Invoice::create([
            'invoice_number'       => null,
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'branch_code_snapshot' => $this->branch->code,
            'invoice_date'         => '2026-11-30',
            'created_by'           => $this->user->id,
        ]);

        $this->assertNull($draft1->invoice_number);
        $this->assertNull($draft1->document_year);
        $this->assertNull($draft2->invoice_number);
        $this->assertNull($draft2->document_year);

        // Tahun 2026 & 2027 & 2028 boleh sama-sama menggunakan TLA/KSC/001
        $inv2026 = Invoice::create([
            'invoice_number'       => 'TLA/KSC/001',
            'document_year'        => 2026,
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2026-11-30',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
        ]);

        $inv2027 = Invoice::create([
            'invoice_number'       => 'TLA/KSC/001',
            'document_year'        => 2027,
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2027-01-10',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
        ]);

        $this->assertNotSame($inv2026->id, $inv2027->id);

        // Duplikasi pada tahun yang sama (2027) wajib ditolak database constraint uq_invoices_year_number
        $this->expectException(QueryException::class);
        Invoice::create([
            'invoice_number'       => 'TLA/KSC/001',
            'document_year'        => 2027,
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2027-02-15',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
        ]);
    }

    public function test_issued_invoice_number_and_document_year_are_immutable(): void
    {
        $issued = Invoice::create([
            'invoice_number'       => 'TLA/KSC/005',
            'document_year'        => 2027,
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2027-01-15',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
        ]);

        $this->expectException(DomainException::class);
        $issued->update(['invoice_number' => 'TLA/KSC/006']);
    }

    public function test_multiple_invoices_for_same_branch_and_period_are_allowed(): void
    {
        $inv1 = Invoice::create([
            'invoice_number'       => 'Tla./KSC/125',
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2026-10-31',
            'period_start'         => '2026-10-01',
            'period_end'           => '2026-10-31',
            'subject'              => 'Tagihan ATK Oktober 2026',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
        ]);

        $inv2 = Invoice::create([
            'invoice_number'       => 'Tla./KSC/129',
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2026-10-31',
            'period_start'         => '2026-10-01',
            'period_end'           => '2026-10-31',
            'subject'              => 'Tagihan Air Minum Oktober 2026',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
        ]);

        $this->assertNotSame($inv1->id, $inv2->id);
        $this->assertSame(2, $this->branch->invoices()->count());
    }

    public function test_invoice_items_prevent_duplicate_sale_item_within_same_invoice(): void
    {
        $invoice = Invoice::create([
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2026-11-30',
            'created_by'           => $this->user->id,
        ]);

        InvoiceItem::create([
            'invoice_id'                 => $invoice->id,
            'sale_id'                    => $this->postedSale->id,
            'sale_item_id'               => $this->goodsSaleItem->id,
            'active_sale_item_id'        => null,
            'work_unit_id'               => $this->workUnit->id,
            'sale_number_snapshot'       => $this->postedSale->sale_number,
            'transaction_date_snapshot'  => '2026-11-21',
            'work_unit_name_snapshot'    => $this->workUnit->name,
            'item_type'                  => 'goods',
            'item_name_snapshot'         => $this->goodsSaleItem->item_name_snapshot,
            'unit_name_snapshot'         => $this->goodsSaleItem->unit_name_snapshot,
            'quantity'                   => 2,
            'selling_price'              => '55000.00',
            'cooperative_price'          => '50000.00',
            'fee_amount'                 => '5000.00',
            'subtotal_selling_price'     => '110000.00',
            'subtotal_cooperative_price' => '100000.00',
            'subtotal_fee'               => '10000.00',
        ]);

        $this->expectException(QueryException::class);
        InvoiceItem::create([
            'invoice_id'                 => $invoice->id,
            'sale_id'                    => $this->postedSale->id,
            'sale_item_id'               => $this->goodsSaleItem->id,
            'active_sale_item_id'        => null,
            'work_unit_id'               => $this->workUnit->id,
            'sale_number_snapshot'       => $this->postedSale->sale_number,
            'transaction_date_snapshot'  => '2026-11-21',
            'work_unit_name_snapshot'    => $this->workUnit->name,
            'item_type'                  => 'goods',
            'item_name_snapshot'         => $this->goodsSaleItem->item_name_snapshot,
            'unit_name_snapshot'         => $this->goodsSaleItem->unit_name_snapshot,
            'quantity'                   => 2,
            'selling_price'              => '55000.00',
            'subtotal_selling_price'     => '110000.00',
        ]);
    }

    public function test_active_sale_item_id_allows_multiple_nulls_and_enforces_unique_active_claim(): void
    {
        $draftA = Invoice::create([
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2026-11-30',
            'created_by'           => $this->user->id,
        ]);

        $draftB = Invoice::create([
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2026-11-30',
            'created_by'           => $this->user->id,
        ]);

        $itemA = InvoiceItem::create([
            'invoice_id'                => $draftA->id,
            'sale_id'                   => $this->postedSale->id,
            'sale_item_id'              => $this->goodsSaleItem->id,
            'active_sale_item_id'       => null,
            'work_unit_id'              => $this->workUnit->id,
            'sale_number_snapshot'      => $this->postedSale->sale_number,
            'transaction_date_snapshot' => '2026-11-21',
            'work_unit_name_snapshot'   => $this->workUnit->name,
            'item_type'                 => 'goods',
            'item_name_snapshot'        => $this->goodsSaleItem->item_name_snapshot,
            'unit_name_snapshot'        => $this->goodsSaleItem->unit_name_snapshot,
            'quantity'                  => 2,
            'selling_price'             => '55000.00',
            'subtotal_selling_price'    => '110000.00',
        ]);

        $itemB = InvoiceItem::create([
            'invoice_id'                => $draftB->id,
            'sale_id'                   => $this->postedSale->id,
            'sale_item_id'              => $this->goodsSaleItem->id,
            'active_sale_item_id'       => null,
            'work_unit_id'              => $this->workUnit->id,
            'sale_number_snapshot'      => $this->postedSale->sale_number,
            'transaction_date_snapshot' => '2026-11-21',
            'work_unit_name_snapshot'   => $this->workUnit->name,
            'item_type'                 => 'goods',
            'item_name_snapshot'        => $this->goodsSaleItem->item_name_snapshot,
            'unit_name_snapshot'        => $this->goodsSaleItem->unit_name_snapshot,
            'quantity'                  => 2,
            'selling_price'             => '55000.00',
            'subtotal_selling_price'    => '110000.00',
        ]);

        $this->assertNull($itemA->active_sale_item_id);
        $this->assertNull($itemB->active_sale_item_id);

        // Claim di draftA berhasil
        $itemA->update(['active_sale_item_id' => $this->goodsSaleItem->id]);

        // Klaim ganda di draftB wajib ditolak database unique constraint
        $this->expectException(QueryException::class);
        $itemB->update(['active_sale_item_id' => $this->goodsSaleItem->id]);
    }

    public function test_nullable_cooperative_values_remain_null_and_decimals_preserve_precision(): void
    {
        $invoice = Invoice::create([
            'branch_id'                => $this->branch->id,
            'branch_name_snapshot'     => $this->branch->name,
            'invoice_date'             => '2026-11-30',
            'total_selling_amount'     => '1250000.75',
            'total_cooperative_amount' => null,
            'total_fee_amount'         => '0.00',
            'created_by'               => $this->user->id,
        ]);

        $item = InvoiceItem::create([
            'invoice_id'                 => $invoice->id,
            'sale_id'                    => $this->postedSale->id,
            'sale_item_id'               => $this->serviceSaleItem->id,
            'active_sale_item_id'        => null,
            'work_unit_id'               => $this->workUnit->id,
            'sale_number_snapshot'       => $this->postedSale->sale_number,
            'transaction_date_snapshot'  => '2026-11-21',
            'work_unit_name_snapshot'    => $this->workUnit->name,
            'item_type'                  => 'service',
            'item_name_snapshot'         => $this->serviceSaleItem->item_name_snapshot,
            'item_code_snapshot'         => null,
            'unit_name_snapshot'         => $this->serviceSaleItem->unit_name_snapshot,
            'quantity'                   => 1,
            'selling_price'              => '1250000.75',
            'cooperative_price'          => null,
            'fee_amount'                 => '0.00',
            'subtotal_selling_price'     => '1250000.75',
            'subtotal_cooperative_price' => null,
            'subtotal_fee'               => '0.00',
        ]);

        $freshInvoice = $invoice->fresh();
        $freshItem = $item->fresh();

        $this->assertNull($freshInvoice->total_cooperative_amount);
        $this->assertNull($freshInvoice->payment_status);
        $this->assertSame('1250000.75', (string) $freshInvoice->total_selling_amount);
        $this->assertSame('0.00', (string) $freshInvoice->total_fee_amount);

        $this->assertNull($freshItem->cooperative_price);
        $this->assertNull($freshItem->subtotal_cooperative_price);
        $this->assertNull($freshItem->item_code_snapshot);
        $this->assertSame('1250000.75', (string) $freshItem->selling_price);
        $this->assertSame('1250000.75', (string) $freshItem->subtotal_selling_price);
    }

    public function test_foreign_keys_enforce_restrict_on_delete(): void
    {
        $invoice = Invoice::create([
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2026-11-30',
            'created_by'           => $this->user->id,
        ]);

        InvoiceItem::create([
            'invoice_id'                => $invoice->id,
            'sale_id'                   => $this->postedSale->id,
            'sale_item_id'              => $this->goodsSaleItem->id,
            'work_unit_id'              => $this->workUnit->id,
            'sale_number_snapshot'      => $this->postedSale->sale_number,
            'transaction_date_snapshot' => '2026-11-21',
            'work_unit_name_snapshot'   => $this->workUnit->name,
            'item_type'                 => 'goods',
            'item_name_snapshot'        => $this->goodsSaleItem->item_name_snapshot,
            'unit_name_snapshot'        => $this->goodsSaleItem->unit_name_snapshot,
            'quantity'                  => 2,
            'selling_price'             => '55000.00',
            'subtotal_selling_price'    => '110000.00',
        ]);

        // Menghapus header invoice saat masih punya item wajib gagal (FK restrict)
        $this->expectException(QueryException::class);
        DB::table('invoices')->where('id', $invoice->id)->delete();
    }

    public function test_sale_item_cannot_be_deleted_when_referenced_by_invoice_item(): void
    {
        $invoice = Invoice::create([
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2026-11-30',
            'created_by'           => $this->user->id,
        ]);

        InvoiceItem::create([
            'invoice_id'                => $invoice->id,
            'sale_id'                   => $this->postedSale->id,
            'sale_item_id'              => $this->goodsSaleItem->id,
            'work_unit_id'              => $this->workUnit->id,
            'sale_number_snapshot'      => $this->postedSale->sale_number,
            'transaction_date_snapshot' => '2026-11-21',
            'work_unit_name_snapshot'   => $this->workUnit->name,
            'item_type'                 => 'goods',
            'item_name_snapshot'        => $this->goodsSaleItem->item_name_snapshot,
            'unit_name_snapshot'        => $this->goodsSaleItem->unit_name_snapshot,
            'quantity'                  => 2,
            'selling_price'             => '55000.00',
            'subtotal_selling_price'    => '110000.00',
        ]);

        $this->expectException(QueryException::class);
        DB::table('sale_items')->where('id', $this->goodsSaleItem->id)->delete();
    }

    public function test_all_eloquent_relationships_and_scopes_work_correctly(): void
    {
        $issuer = User::factory()->create();
        $canceller = User::factory()->create();

        $invoice = Invoice::create([
            'invoice_number'       => 'Tla./KSC/124',
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'branch_code_snapshot' => $this->branch->code,
            'invoice_date'         => '2026-11-30',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
            'issued_by'            => $issuer->id,
            'issued_at'            => now(),
            'cancelled_by'         => $canceller->id,
        ]);

        $invoiceItem = InvoiceItem::create([
            'invoice_id'                 => $invoice->id,
            'sale_id'                    => $this->postedSale->id,
            'sale_item_id'               => $this->goodsSaleItem->id,
            'active_sale_item_id'        => $this->goodsSaleItem->id,
            'work_unit_id'               => $this->workUnit->id,
            'sale_number_snapshot'       => $this->postedSale->sale_number,
            'transaction_date_snapshot'  => '2026-11-21',
            'work_unit_name_snapshot'    => $this->workUnit->name,
            'item_type'                  => 'goods',
            'item_name_snapshot'         => $this->goodsSaleItem->item_name_snapshot,
            'unit_name_snapshot'         => $this->goodsSaleItem->unit_name_snapshot,
            'quantity'                   => 2,
            'selling_price'              => '55000.00',
            'cooperative_price'          => '50000.00',
            'fee_amount'                 => '5000.00',
            'subtotal_selling_price'     => '110000.00',
            'subtotal_cooperative_price' => '100000.00',
            'subtotal_fee'               => '10000.00',
        ]);

        // Invoice relationships
        $this->assertInstanceOf(Branch::class, $invoice->branch);
        $this->assertSame($this->branch->id, $invoice->branch->id);
        $this->assertSame($this->user->id, $invoice->creator->id);
        $this->assertSame($issuer->id, $invoice->issuer->id);
        $this->assertSame($canceller->id, $invoice->canceller->id);
        $this->assertCount(1, $invoice->items);

        // InvoiceItem relationships
        $this->assertSame($invoice->id, $invoiceItem->invoice->id);
        $this->assertSame($this->postedSale->id, $invoiceItem->sale->id);
        $this->assertSame($this->goodsSaleItem->id, $invoiceItem->saleItem->id);
        $this->assertSame($this->workUnit->id, $invoiceItem->workUnit->id);

        // Inverse relationships
        $this->assertTrue($this->branch->invoices->contains('id', $invoice->id));
        $this->assertTrue($this->workUnit->invoiceItems->contains('id', $invoiceItem->id));
        $this->assertTrue($this->postedSale->invoiceItems->contains('id', $invoiceItem->id));
        $this->assertTrue($this->goodsSaleItem->invoiceItems->contains('id', $invoiceItem->id));
        $this->assertSame($invoiceItem->id, $this->goodsSaleItem->activeInvoiceItem->id);
        $this->assertTrue($this->user->createdInvoices->contains('id', $invoice->id));
        $this->assertTrue($issuer->issuedInvoices->contains('id', $invoice->id));
        $this->assertTrue($canceller->cancelledInvoices->contains('id', $invoice->id));

        // Scopes
        $this->assertSame([$invoice->id], Invoice::issued()->pluck('id')->all());
        $this->assertSame([], Invoice::draft()->pluck('id')->all());
        $this->assertSame([], Invoice::cancelled()->pluck('id')->all());
    }

    public function test_non_draft_invoices_are_protected_from_model_deletion(): void
    {
        $draft = Invoice::create([
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2026-11-30',
            'status'               => 'draft',
            'created_by'           => $this->user->id,
        ]);

        $draftId = $draft->id;
        $draft->delete();
        $this->assertNull(Invoice::find($draftId));

        $issued = Invoice::create([
            'invoice_number'       => 'Tla./KSC/123',
            'branch_id'            => $this->branch->id,
            'branch_name_snapshot' => $this->branch->name,
            'invoice_date'         => '2026-11-30',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
        ]);

        $this->expectException(DomainException::class);
        $issued->delete();
    }

    public function test_required_indexes_exist_on_phase5_tables(): void
    {
        $invoiceIndexes = collect(Schema::getIndexes('invoices'))->pluck('name')->all();
        $itemIndexes = collect(Schema::getIndexes('invoice_items'))->pluck('name')->all();
        $seqIndexes = collect(Schema::getIndexes('document_number_sequences'))->pluck('name')->all();
        $registryIndexes = collect(Schema::getIndexes('document_number_registries'))->pluck('name')->all();

        $this->assertContains('uq_document_sequences_key_period', $seqIndexes);
        $this->assertContains('uq_doc_reg_year_seq', $registryIndexes);
        $this->assertContains('uq_doc_reg_year_formatted', $registryIndexes);
        $this->assertContains('uq_doc_reg_type_invoice', $registryIndexes);
        $this->assertContains('idx_doc_reg_year_type', $registryIndexes);
        $this->assertContains('idx_doc_reg_invoice', $registryIndexes);

        $this->assertNotContains('invoices_invoice_number_unique', $invoiceIndexes);
        $this->assertContains('uq_invoices_year_number', $invoiceIndexes);
        $this->assertContains('idx_invoices_invoice_number', $invoiceIndexes);
        $this->assertContains('idx_invoices_document_year', $invoiceIndexes);
        $this->assertContains('idx_invoices_branch', $invoiceIndexes);
        $this->assertContains('idx_invoices_date', $invoiceIndexes);
        $this->assertContains('idx_invoices_period', $invoiceIndexes);
        $this->assertContains('idx_invoices_status', $invoiceIndexes);
        $this->assertContains('idx_invoices_branch_status_date', $invoiceIndexes);
        $this->assertContains('idx_invoices_status_payment', $invoiceIndexes);

        $this->assertContains('uq_invoice_items_active_sale_item', $itemIndexes);
        $this->assertContains('uq_invoice_items_invoice_sale_item', $itemIndexes);
        $this->assertContains('idx_invoice_items_invoice_sale', $itemIndexes);
        $this->assertContains('idx_invoice_items_sale', $itemIndexes);
        $this->assertContains('idx_invoice_items_sale_item', $itemIndexes);
        $this->assertContains('idx_invoice_items_work_unit', $itemIndexes);
        $this->assertContains('idx_invoice_items_invoice_work_unit', $itemIndexes);
    }
}

