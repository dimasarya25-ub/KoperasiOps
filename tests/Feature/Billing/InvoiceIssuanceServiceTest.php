<?php

namespace Tests\Feature\Billing;

use App\Exceptions\DuplicateDocumentNumberException;
use App\Exceptions\EmptyInvoiceException;
use App\Exceptions\IncompleteBonSelectionException;
use App\Exceptions\InvalidDocumentSequenceException;
use App\Exceptions\InvalidInvoiceStateException;
use App\Exceptions\SaleItemAlreadyClaimedException;
use App\Exceptions\StaleInvoiceCandidateException;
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
use App\Services\InvoiceDraftService;
use App\Services\InvoiceIssuanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceIssuanceServiceTest extends TestCase
{
    use RefreshDatabase;

    protected InvoiceDraftService $draftService;
    protected InvoiceIssuanceService $issuanceService;
    protected User $creator;
    protected User $issuer;
    protected Branch $branchA;
    protected WorkUnit $unitFrontliner;
    protected WorkUnit $unitPmc;
    protected Product $goodsProduct;
    protected Product $serviceProduct;
    protected Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->draftService = app(InvoiceDraftService::class);
        $this->issuanceService = app(InvoiceIssuanceService::class);
        $this->creator = User::factory()->create();
        $this->issuer = User::factory()->create();

        $this->branchA = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $this->unitFrontliner = WorkUnit::create([
            'branch_id' => $this->branchA->id,
            'name'      => 'Frontliner',
            'code'      => 'FL-01',
            'is_active' => true,
        ]);
        $this->unitPmc = WorkUnit::create([
            'branch_id' => $this->branchA->id,
            'name'      => 'PMC 1',
            'code'      => 'PMC-01',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'ATK & Layanan']);
        $this->unit = Unit::create(['name' => 'Rim', 'symbol' => 'rim']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'PRD-01',
            'name'        => 'Kertas HVS A4',
            'type'        => 'goods',
            'min_stock'   => 1,
            'is_active'   => true,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'SRV-01',
            'name'        => 'Jasa Fotocopy',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);
    }

    public function test_issues_multi_bon_multi_unit_invoice_atomically_and_updates_all_statuses(): void
    {
        $seq = DocumentNumberSequence::create([
            'sequence_key'     => 'ksc_billing',
            'period'           => 'TEST_SEQ',
            'current_sequence' => 0,
        ]);

        $bon1 = $this->createPostedBon($this->unitFrontliner, 'BON-202611-0001', [
            [
                'product'                    => $this->goodsProduct,
                'quantity'                   => 2,
                'selling_price'              => '55000.00',
                'cooperative_price'          => '50000.00',
                'fee_amount'                 => '5000.00',
                'subtotal_selling_price'     => '110000.00',
                'subtotal_cooperative_price' => '100000.00',
                'subtotal_fee'               => '10000.00',
            ],
            [
                'product'                    => $this->serviceProduct,
                'quantity'                   => 1,
                'selling_price'              => '40000.00',
                'cooperative_price'          => null,
                'fee_amount'                 => '0.00',
                'subtotal_selling_price'     => '40000.00',
                'subtotal_cooperative_price' => null,
                'subtotal_fee'               => '0.00',
            ],
        ]);

        $bon2 = $this->createPostedBon($this->unitPmc, 'BON-202611-0002', [
            [
                'product'                    => $this->goodsProduct,
                'quantity'                   => 1,
                'selling_price'              => '25000.00',
                'cooperative_price'          => '20000.00',
                'fee_amount'                 => '5000.00',
                'subtotal_selling_price'     => '25000.00',
                'subtotal_cooperative_price' => '20000.00',
                'subtotal_fee'               => '5000.00',
            ],
        ]);

        $draft = $this->draftService->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2027-01-15',
            'sale_ids'     => [$bon1->id, $bon2->id],
        ], $this->creator);

        $this->assertNull($draft->invoice_number);
        $this->assertNull($draft->document_year);

        $issued = $this->issuanceService->issueInvoice($draft->id, [
            'sequence_number' => '001',
        ], $this->issuer);

        $this->assertSame('issued', $issued->status);
        $this->assertSame('unpaid', $issued->payment_status);
        $this->assertSame('TLA/KSC/001', $issued->invoice_number);
        $this->assertSame(2027, $issued->document_year);
        $this->assertSame($this->issuer->id, $issued->issued_by);
        $this->assertNotNull($issued->issued_at);
        $this->assertSame('175000.00', (string) $issued->total_selling_amount);
        $this->assertSame('120000.00', (string) $issued->total_cooperative_amount);
        $this->assertSame('15000.00', (string) $issued->total_fee_amount);

        // Legacy counter tidak boleh naik pada penerbitan manual
        $this->assertSame(0, $seq->fresh()->current_sequence);

        // Registry mencatat nomor 001 tahun 2027 terkait ke invoice ini
        $registry = DocumentNumberRegistry::where('invoice_id', $issued->id)->first();
        $this->assertNotNull($registry);
        $this->assertSame(2027, $registry->document_year);
        $this->assertSame(1, $registry->sequence_number);
        $this->assertSame('TLA/KSC/001', $registry->formatted_number);
        $this->assertSame('invoice', $registry->document_type);

        // Seluruh invoice_items mengklaim sale_item_id secara utuh
        $this->assertCount(3, $issued->items);
        foreach ($issued->items as $invoiceItem) {
            $this->assertSame($invoiceItem->sale_item_id, $invoiceItem->active_sale_item_id);
        }

        // Seluruh SaleItem dan header Sale berstatus 'billed'
        $this->assertSame('billed', $bon1->fresh()->billing_status);
        $this->assertSame('billed', $bon2->fresh()->billing_status);
        foreach ($bon1->fresh()->items as $item) {
            $this->assertSame('billed', $item->billing_status);
        }
        foreach ($bon2->fresh()->items as $item) {
            $this->assertSame('billed', $item->billing_status);
        }

        // Legacy sequence counter tetap 0 (tidak dinaikkan pada penerbitan manual)
        $this->assertSame(0, $seq->fresh()->current_sequence);
    }

    public function test_rejects_empty_and_non_draft_invoices_without_advancing_sequence(): void
    {
        $seq = DocumentNumberSequence::create([
            'sequence_key'     => 'ksc_billing',
            'period'           => 'TEST_SEQ',
            'current_sequence' => 10,
        ]);

        $emptyDraft = $this->draftService->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-30',
        ], $this->creator);

        try {
            $this->issuanceService->issueInvoice($emptyDraft->id, [
                'sequence_number' => '011',
            ], $this->issuer);
            $this->fail('Empty draft invoice must be rejected.');
        } catch (EmptyInvoiceException) {
            // Expected
        }

        $issued = Invoice::create([
            'invoice_number'       => 'TLA/KSC/010',
            'document_year'        => 2026,
            'branch_id'            => $this->branchA->id,
            'branch_name_snapshot' => $this->branchA->name,
            'invoice_date'         => '2026-11-30',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->creator->id,
        ]);

        $cancelled = Invoice::create([
            'invoice_number'       => 'Tla./KSC/9',
            'branch_id'            => $this->branchA->id,
            'branch_name_snapshot' => $this->branchA->name,
            'invoice_date'         => '2026-11-30',
            'status'               => 'cancelled',
            'payment_status'       => null,
            'created_by'           => $this->creator->id,
        ]);

        foreach ([$issued, $cancelled] as $nonDraft) {
            try {
                $this->issuanceService->issueInvoice($nonDraft->id, [
                    'sequence_key'    => 'ksc_billing',
                    'sequence_period' => 'TEST_SEQ',
                ], $this->issuer);
                $this->fail('Non-draft invoice must be rejected.');
            } catch (InvalidInvoiceStateException) {
                // Expected
            }
        }

        $this->assertSame(10, $seq->fresh()->current_sequence);
    }

    public function test_rejects_incomplete_bon_selection_and_rolls_back_all_changes(): void
    {
        $seq = DocumentNumberSequence::create([
            'sequence_key'     => 'ksc_billing',
            'period'           => 'TEST_SEQ',
            'current_sequence' => 0,
        ]);

        $bonValid = $this->createPostedBon($this->unitFrontliner, 'BON-202611-0010', [
            ['product' => $this->goodsProduct],
        ]);
        $bonIncomplete = $this->createPostedBon($this->unitPmc, 'BON-202611-0011', [
            ['product' => $this->goodsProduct],
            ['product' => $this->serviceProduct],
        ]);

        $draft = $this->draftService->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-30',
            'sale_ids'     => [$bonValid->id, $bonIncomplete->id],
        ], $this->creator);

        // Simulasikan 1 baris item milik bonIncomplete hilang/tertinggal di draft
        $itemToRemove = $draft->items()->where('sale_id', $bonIncomplete->id)->first();
        $itemToRemove->delete();

        try {
            $this->issuanceService->issueInvoice($draft->id, [
                'sequence_key'    => 'ksc_billing',
                'sequence_period' => 'TEST_SEQ',
            ], $this->issuer);
            $this->fail('Incomplete Bon must be rejected by Whole-Bon completeness check.');
        } catch (IncompleteBonSelectionException $e) {
            $this->assertStringContainsString('BON-202611-0011', $e->getMessage());
        }

        // Rollback penuh: bonValid pun tidak berubah menjadi billed, sequence tetap 0
        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertNull($draft->fresh()->invoice_number);
        $this->assertSame('unbilled', $bonValid->fresh()->billing_status);
        $this->assertSame('unbilled', $bonIncomplete->fresh()->billing_status);
        $this->assertSame(0, InvoiceItem::whereNotNull('active_sale_item_id')->count());
        $this->assertSame(0, $seq->fresh()->current_sequence);
    }

    public function test_rejects_already_billed_bon_and_prevents_two_drafts_from_issuing_same_bon(): void
    {
        $seq = DocumentNumberSequence::create([
            'sequence_key'     => 'ksc_billing',
            'period'           => 'TEST_SEQ',
            'current_sequence' => 121,
        ]);

        $bon = $this->createPostedBon($this->unitFrontliner, 'BON-202611-0020', [
            ['product' => $this->goodsProduct],
            ['product' => $this->serviceProduct],
        ]);

        // Dua draft memilih Bon yang sama (karena draft tidak mengunci SaleItem)
        $draftA = $this->draftService->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-30',
            'sale_ids'     => [$bon->id],
        ], $this->creator);

        $draftB = $this->draftService->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-30',
            'sale_ids'     => [$bon->id],
        ], $this->creator);

        // Draft A terbit berhasil dengan nomor manual 005
        $issuedA = $this->issuanceService->issueInvoice($draftA->id, [
            'sequence_number' => '005',
        ], $this->issuer);

        $this->assertSame('TLA/KSC/005', $issuedA->invoice_number);

        // Draft B wajib ditolak (Bon sudah billed & active_sale_item_id terklaim) bahkan dengan nomor berbeda
        try {
            $this->issuanceService->issueInvoice($draftB->id, [
                'sequence_number' => '006',
            ], $this->issuer);
            $this->fail('Second draft claiming same Bon must be rejected.');
        } catch (SaleItemAlreadyClaimedException) {
            // Expected
        }

        // Pastikan Draft B tetap draft, tidak ber-nomor, dan nomor 006 tidak ikut terklaim
        $this->assertSame('draft', $draftB->fresh()->status);
        $this->assertNull($draftB->fresh()->invoice_number);
        $this->assertSame(0, DocumentNumberRegistry::where('document_year', 2026)->where('sequence_number', 6)->count());
        foreach ($draftB->fresh()->items as $itemB) {
            $this->assertNull($itemB->active_sale_item_id);
        }
    }

    public function test_rolls_back_everything_if_manual_number_invalid_duplicate_or_bon_cancelled(): void
    {
        $bon1 = $this->createPostedBon($this->unitFrontliner, 'BON-202611-0030', [
            ['product' => $this->goodsProduct],
        ]);

        $draft = $this->draftService->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-30',
            'sale_ids'     => [$bon1->id],
        ], $this->creator);

        // 1. Tanpa sequence_number manual -> ditolak aman & status tetap draft/unbilled
        try {
            $this->issuanceService->issueInvoice($draft->id, [], $this->issuer);
            $this->fail('Issuance without manual sequence number must fail safely.');
        } catch (InvalidDocumentSequenceException) {
            // Expected
        }

        // 2. Menggunakan nomor historis tahun 2026 (mis. 122) -> ditolak & rollback penuh
        try {
            $this->issuanceService->issueInvoice($draft->id, ['sequence_number' => '122'], $this->issuer);
            $this->fail('Reusing 2026 historical number must fail.');
        } catch (DuplicateDocumentNumberException $e) {
            $this->assertStringContainsString('Nomor TLA/KSC/122 sudah digunakan pada tahun 2026', $e->getMessage());
        }

        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertNull($draft->fresh()->invoice_number);
        $this->assertSame('unbilled', $bon1->fresh()->billing_status);
        $this->assertSame(0, InvoiceItem::whereNotNull('active_sale_item_id')->count());

        // 3. Nomor valid '005', tapi Bon sumber dibatalkan sebelum issue -> rollback penuh & registry 005 tetap kosong
        DB::table('sales')->where('id', $bon1->id)->update([
            'status'              => 'cancelled',
            'cancellation_reason' => 'Dibatalkan sebelum issue',
        ]);

        try {
            $this->issuanceService->issueInvoice($draft->id, [
                'sequence_number' => '005',
            ], $this->issuer);
            $this->fail('Cancelled Bon must be rejected at issuance.');
        } catch (StaleInvoiceCandidateException) {
            // Expected
        }

        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertNull($draft->fresh()->invoice_number);
        $this->assertSame(0, DocumentNumberRegistry::where('document_year', 2026)->where('sequence_number', 5)->count());
    }

    public function test_skipped_manual_numbers_annual_reset_and_null_cooperative_total_work_correctly(): void
    {
        $serviceBon = $this->createPostedBon($this->unitFrontliner, 'BON-202611-0040', [
            [
                'product'                    => $this->serviceProduct,
                'selling_price'              => '1021500.00',
                'cooperative_price'          => null,
                'fee_amount'                 => '0.00',
                'subtotal_selling_price'     => '1021500.00',
                'subtotal_cooperative_price' => null,
                'subtotal_fee'               => '0.00',
            ],
        ], [
            'total_selling_amount'     => '1021500.00',
            'total_cooperative_amount' => null,
            'total_fee_amount'         => '0.00',
        ]);

        $goodsBon2027a = $this->createPostedBon($this->unitPmc, 'BON-202701-0041', [
            ['product' => $this->goodsProduct],
        ], ['transaction_date' => '2027-01-05', 'transaction_at' => '2027-01-05 09:00:00']);

        $goodsBon2027b = $this->createPostedBon($this->unitPmc, 'BON-202701-0042', [
            ['product' => $this->goodsProduct],
        ], ['transaction_date' => '2027-01-06', 'transaction_at' => '2027-01-06 09:00:00']);

        $goodsBon2028 = $this->createPostedBon($this->unitPmc, 'BON-202801-0043', [
            ['product' => $this->goodsProduct],
        ], ['transaction_date' => '2028-01-04', 'transaction_at' => '2028-01-04 09:00:00']);

        $draft2026 = $this->draftService->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-12-28',
            'sale_ids'     => [$serviceBon->id],
        ], $this->creator);

        $draft2027First = $this->draftService->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2027-01-10',
            'sale_ids'     => [$goodsBon2027a->id],
        ], $this->creator);

        $draft2027Skipped = $this->draftService->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2027-01-15',
            'sale_ids'     => [$goodsBon2027b->id],
        ], $this->creator);

        $draft2028First = $this->draftService->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2028-01-05',
            'sale_ids'     => [$goodsBon2028->id],
        ], $this->creator);

        $issued2026 = $this->issuanceService->issueInvoice($draft2026->id, [
            'sequence_number' => '001',
        ], $this->issuer);
        $issued2027First = $this->issuanceService->issueInvoice($draft2027First->id, [
            'sequence_number' => '001',
        ], $this->issuer);
        $issued2027Skipped = $this->issuanceService->issueInvoice($draft2027Skipped->id, [
            'sequence_number' => '005',
        ], $this->issuer);
        $issued2028First = $this->issuanceService->issueInvoice($draft2028First->id, [
            'sequence_number' => '001',
        ], $this->issuer);

        $this->assertSame('TLA/KSC/001', $issued2026->invoice_number);
        $this->assertSame(2026, $issued2026->document_year);
        $this->assertSame('TLA/KSC/001', $issued2027First->invoice_number);
        $this->assertSame(2027, $issued2027First->document_year);
        $this->assertSame('TLA/KSC/005', $issued2027Skipped->invoice_number);
        $this->assertSame(2027, $issued2027Skipped->document_year);
        $this->assertSame('TLA/KSC/001', $issued2028First->invoice_number);
        $this->assertSame(2028, $issued2028First->document_year);

        $this->assertNull($issued2026->total_cooperative_amount);
        $this->assertSame('1021500.00', (string) $issued2026->total_selling_amount);
        $this->assertSame('billed', $serviceBon->fresh()->billing_status);
        $this->assertSame('billed', $goodsBon2027a->fresh()->billing_status);
        $this->assertSame('billed', $goodsBon2027b->fresh()->billing_status);
        $this->assertSame('billed', $goodsBon2028->fresh()->billing_status);
    }

    /**
     * @param  array<int, array<string, mixed>>  $itemsConfig
     * @param  array<string, mixed>  $saleOverrides
     */
    private function createPostedBon(
        WorkUnit $workUnit,
        string $saleNumber,
        array $itemsConfig,
        array $saleOverrides = []
    ): Sale {
        $sale = Sale::create(array_merge([
            'sale_number'              => $saleNumber,
            'transaction_type'         => 'bon',
            'branch_id'                => $this->branchA->id,
            'work_unit_id'             => $workUnit->id,
            'pic_name'                 => 'PIC Test',
            'transaction_date'         => '2026-11-20',
            'transaction_at'           => '2026-11-20 10:00:00',
            'status'                   => 'posted',
            'billing_status'           => 'unbilled',
            'total_selling_amount'     => '55000.00',
            'total_cooperative_amount' => '50000.00',
            'total_fee_amount'         => '5000.00',
            'created_by'               => $this->creator->id,
            'posted_by'                => $this->creator->id,
            'posted_at'                => now(),
        ], $saleOverrides));

        foreach ($itemsConfig as $cfg) {
            /** @var Product $product */
            $product = $cfg['product'];
            SaleItem::create([
                'sale_id'                    => $sale->id,
                'product_id'                 => $product->id,
                'unit_id'                    => $this->unit->id,
                'item_type'                  => $product->type,
                'item_name_snapshot'         => $product->name,
                'item_code_snapshot'         => $product->code,
                'unit_name_snapshot'         => $this->unit->name,
                'quantity'                   => $cfg['quantity'] ?? 1,
                'selling_price'              => $cfg['selling_price'] ?? '55000.00',
                'cooperative_price'          => array_key_exists('cooperative_price', $cfg) ? $cfg['cooperative_price'] : '50000.00',
                'fee_amount'                 => $cfg['fee_amount'] ?? '5000.00',
                'subtotal_selling_price'     => $cfg['subtotal_selling_price'] ?? '55000.00',
                'subtotal_cooperative_price' => array_key_exists('subtotal_cooperative_price', $cfg) ? $cfg['subtotal_cooperative_price'] : '50000.00',
                'subtotal_fee'               => $cfg['subtotal_fee'] ?? '5000.00',
                'billing_status'             => 'unbilled',
            ]);
        }

        return $sale->fresh(['items']);
    }
}

