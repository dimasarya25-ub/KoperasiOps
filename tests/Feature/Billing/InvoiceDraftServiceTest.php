<?php

namespace Tests\Feature\Billing;

use App\Exceptions\InvalidInvoiceStateException;
use App\Exceptions\InvoiceBranchMismatchException;
use App\Exceptions\SaleItemAlreadyClaimedException;
use App\Exceptions\StaleInvoiceCandidateException;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\InvoiceDraftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class InvoiceDraftServiceTest extends TestCase
{
    use RefreshDatabase;

    protected InvoiceDraftService $service;
    protected User $user;
    protected Branch $branchA;
    protected Branch $branchB;
    protected WorkUnit $unitFrontliner;
    protected WorkUnit $unitPmc;
    protected WorkUnit $unitOtherBranch;
    protected Product $goodsProduct;
    protected Product $serviceProduct;
    protected Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(InvoiceDraftService::class);
        $this->user = User::factory()->create();

        $this->branchA = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'KCP Ngunut', 'code' => 'KCP-NG', 'is_active' => true]);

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

        $this->unitOtherBranch = WorkUnit::create([
            'branch_id' => $this->branchB->id,
            'name'      => 'Operasional',
            'code'      => 'OPS-01',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'ATK & Jasa']);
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

    public function test_creates_empty_draft_and_adds_multiple_whole_bons_from_different_work_units_same_branch(): void
    {
        $sale1 = $this->createPostedBon($this->branchA, $this->unitFrontliner, 'BON-202611-0001', '2026-11-05', [
            [
                'product'                    => $this->goodsProduct,
                'quantity'                   => 2,
                'selling_price'              => '55000.00',
                'cooperative_price'          => '50000.00',
                'fee_amount'                 => '5000.00',
                'subtotal_selling_price'     => '110000.00',
                'subtotal_cooperative_price' => '100000.00',
                'subtotal_fee'               => '10000.00',
                'notes'                      => 'Catatan item ATK',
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

        $sale2 = $this->createPostedBon($this->branchA, $this->unitPmc, 'BON-202611-0002', '2026-11-06', [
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

        $draft = $this->service->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-30',
            'period_start' => '2026-11-01',
            'period_end'   => '2026-11-30',
            'subject'      => 'Tagihan November 2026',
        ], $this->user);

        $this->assertSame('draft', $draft->status);
        $this->assertNull($draft->invoice_number);
        $this->assertNull($draft->payment_status);
        $this->assertNull($draft->total_cooperative_amount);
        $this->assertSame('0.00', (string) $draft->total_selling_amount);

        // Tambahkan 2 Bon utuh lintas unit kerja dalam 1 cabang
        $updated = $this->service->addSales($draft->id, [$sale1->id, $sale2->id], $this->user);

        $this->assertCount(3, $updated->items);
        $this->assertSame('175000.00', (string) $updated->total_selling_amount);
        $this->assertSame('120000.00', (string) $updated->total_cooperative_amount);
        $this->assertSame('15000.00', (string) $updated->total_fee_amount);

        // Verifikasi snapshot, unit kerja, pelestarian NULL, dan active_sale_item_id = NULL
        $serviceInvoiceItem = $updated->items->firstWhere('item_type', 'service');
        $this->assertNotNull($serviceInvoiceItem);
        $this->assertNull($serviceInvoiceItem->cooperative_price);
        $this->assertNull($serviceInvoiceItem->subtotal_cooperative_price);
        $this->assertSame('0.00', (string) $serviceInvoiceItem->fee_amount);
        $this->assertSame('Frontliner', $serviceInvoiceItem->work_unit_name_snapshot);
        $this->assertSame('BON-202611-0001', $serviceInvoiceItem->sale_number_snapshot);

        foreach ($updated->items as $invoiceItem) {
            $this->assertNull($invoiceItem->active_sale_item_id);
        }

        // Data Bon sumber tidak berubah & tidak terkunci
        $this->assertSame('unbilled', $sale1->fresh()->billing_status);
        $this->assertSame('unbilled', $sale2->fresh()->billing_status);
        $this->assertSame(0, InvoiceItem::whereNotNull('active_sale_item_id')->count());
    }

    public function test_preserves_null_total_cooperative_amount_when_all_items_have_null_cooperative_price(): void
    {
        $serviceBon = $this->createPostedBon($this->branchA, $this->unitFrontliner, 'BON-202611-0010', '2026-11-15', [
            [
                'product'                    => $this->serviceProduct,
                'quantity'                   => 1,
                'selling_price'              => '1021500.00',
                'cooperative_price'          => null,
                'fee_amount'                 => '0.00',
                'subtotal_selling_price'     => '1021500.00',
                'subtotal_cooperative_price' => null,
                'subtotal_fee'               => '0.00',
            ],
        ]);

        $draft = $this->service->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-30',
            'sale_ids'     => [$serviceBon->id],
        ], $this->user);

        $this->assertSame('1021500.00', (string) $draft->total_selling_amount);
        $this->assertNull($draft->total_cooperative_amount);
        $this->assertSame('0.00', (string) $draft->total_fee_amount);
        $this->assertNull($draft->items->first()->cooperative_price);
        $this->assertNull($draft->items->first()->subtotal_cooperative_price);
    }

    public function test_rejects_cross_branch_bon_and_prevents_duplicate_bon_in_same_draft(): void
    {
        $saleA = $this->createPostedBon($this->branchA, $this->unitFrontliner, 'BON-202611-0011', '2026-11-15', [
            ['product' => $this->goodsProduct],
        ]);
        $saleB = $this->createPostedBon($this->branchB, $this->unitOtherBranch, 'BON-202611-0012', '2026-11-15', [
            ['product' => $this->goodsProduct],
        ]);

        $draft = $this->service->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-30',
            'sale_ids'     => [$saleA->id],
        ], $this->user);

        // Tolak Bon lintas cabang
        try {
            $this->service->addSales($draft->id, [$saleB->id], $this->user);
            $this->fail('Cross-branch Bon should be rejected.');
        } catch (InvoiceBranchMismatchException $e) {
            $this->assertStringContainsString('cabang berbeda', $e->getMessage());
        }

        // Tolak duplikasi Bon yang sama di draft yang sama
        $this->expectException(InvalidArgumentException::class);
        $this->service->addSales($draft->id, [$saleA->id], $this->user);
    }

    public function test_rejects_claimed_or_non_eligible_bon_in_add_sales(): void
    {
        $draft = $this->service->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-30',
        ], $this->user);

        // Bon dibatalkan
        $cancelledBon = $this->createPostedBon($this->branchA, $this->unitFrontliner, 'BON-202611-0021', '2026-11-15', [
            ['product' => $this->goodsProduct],
        ], ['status' => 'cancelled', 'cancellation_reason' => 'Batal']);

        try {
            $this->service->addSales($draft->id, [$cancelledBon->id], $this->user);
            $this->fail('Cancelled Bon should be rejected.');
        } catch (StaleInvoiceCandidateException $e) {
            $this->assertStringContainsString('cancelled', $e->getMessage());
        }

        // Bon dengan klaim aktif di invoice issued lain
        $claimedBon = $this->createPostedBon($this->branchA, $this->unitFrontliner, 'BON-202611-0022', '2026-11-15', [
            ['product' => $this->goodsProduct],
        ]);
        $issued = Invoice::create([
            'invoice_number'       => 'Tla./KSC/122',
            'branch_id'            => $this->branchA->id,
            'branch_name_snapshot' => $this->branchA->name,
            'invoice_date'         => '2026-11-30',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
        ]);
        $claimedItem = $claimedBon->items->first();
        InvoiceItem::create([
            'invoice_id'                => $issued->id,
            'sale_id'                   => $claimedBon->id,
            'sale_item_id'              => $claimedItem->id,
            'active_sale_item_id'       => $claimedItem->id,
            'work_unit_id'              => $this->unitFrontliner->id,
            'sale_number_snapshot'      => $claimedBon->sale_number,
            'transaction_date_snapshot' => '2026-11-15',
            'work_unit_name_snapshot'   => $this->unitFrontliner->name,
            'item_type'                 => 'goods',
            'item_name_snapshot'        => $this->goodsProduct->name,
            'unit_name_snapshot'        => $this->unit->name,
            'quantity'                  => 1,
            'selling_price'             => '55000.00',
            'subtotal_selling_price'    => '55000.00',
        ]);

        $this->expectException(SaleItemAlreadyClaimedException::class);
        $this->service->addSales($draft->id, [$claimedBon->id], $this->user);
    }

    public function test_removes_whole_bon_updates_draft_and_deletes_draft_without_affecting_source_bons(): void
    {
        $sale1 = $this->createPostedBon($this->branchA, $this->unitFrontliner, 'BON-202611-0031', '2026-11-15', [
            ['product' => $this->goodsProduct],
            ['product' => $this->serviceProduct, 'cooperative_price' => null, 'subtotal_cooperative_price' => null, 'fee_amount' => '0.00', 'subtotal_fee' => '0.00'],
        ]);
        $sale2 = $this->createPostedBon($this->branchA, $this->unitPmc, 'BON-202611-0032', '2026-11-16', [
            ['product' => $this->goodsProduct],
        ]);

        $draft = $this->service->createDraft([
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-28',
            'sale_ids'     => [$sale1->id, $sale2->id],
        ], $this->user);

        $this->assertCount(3, $draft->items);

        // Keluarkan sale1 secara utuh (kedua itemnya hilang bersamaan)
        $afterRemove = $this->service->removeSale($draft->id, $sale1->id, $this->user);
        $this->assertCount(1, $afterRemove->items);
        $this->assertSame($sale2->id, $afterRemove->items->first()->sale_id);
        $this->assertSame('55000.00', (string) $afterRemove->total_selling_amount);

        // Lanjutkan & perbarui metadata draft
        $resumed = $this->service->updateDraft($draft->id, [
            'invoice_date' => '2026-11-30',
            'subject'      => 'Tagihan Final Draft',
            'notes'        => 'Catatan revisi',
        ], $this->user);
        $this->assertSame('2026-11-30', $resumed->invoice_date->toDateString());
        $this->assertSame('Tagihan Final Draft', $resumed->subject);
        $this->assertCount(1, $resumed->items);

        // Hapus draft secara aman
        $this->service->deleteDraft($draft->id, $this->user);
        $this->assertNull(Invoice::find($draft->id));
        $this->assertSame(0, InvoiceItem::where('invoice_id', $draft->id)->count());

        // Data Bon sumber tetap utuh 100%
        $this->assertSame('posted', $sale1->fresh()->status);
        $this->assertSame('unbilled', $sale1->fresh()->billing_status);
        $this->assertSame(2, $sale1->fresh()->items()->count());
        $this->assertSame('unbilled', $sale2->fresh()->billing_status);
    }

    public function test_protects_issued_and_cancelled_invoices_from_all_draft_mutations(): void
    {
        $sale = $this->createPostedBon($this->branchA, $this->unitFrontliner, 'BON-202611-0041', '2026-11-15', [
            ['product' => $this->goodsProduct],
        ]);

        $issued = Invoice::create([
            'invoice_number'       => 'Tla./KSC/124',
            'branch_id'            => $this->branchA->id,
            'branch_name_snapshot' => $this->branchA->name,
            'invoice_date'         => '2026-11-30',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
        ]);

        $cancelled = Invoice::create([
            'invoice_number'       => 'Tla./KSC/125',
            'branch_id'            => $this->branchA->id,
            'branch_name_snapshot' => $this->branchA->name,
            'invoice_date'         => '2026-11-30',
            'status'               => 'cancelled',
            'payment_status'       => null,
            'created_by'           => $this->user->id,
        ]);

        foreach ([$issued, $cancelled] as $protected) {
            try {
                $this->service->updateDraft($protected->id, ['subject' => 'Ubah'], $this->user);
                $this->fail('Non-draft invoice update must be rejected.');
            } catch (InvalidInvoiceStateException $e) {
                $this->assertStringContainsString('tidak dapat diubah', $e->getMessage());
            }

            try {
                $this->service->addSales($protected->id, [$sale->id], $this->user);
                $this->fail('Non-draft invoice addSales must be rejected.');
            } catch (InvalidInvoiceStateException $e) {
                $this->assertStringContainsString('tidak dapat diubah', $e->getMessage());
            }

            try {
                $this->service->removeSale($protected->id, $sale->id, $this->user);
                $this->fail('Non-draft invoice removeSale must be rejected.');
            } catch (InvalidInvoiceStateException $e) {
                $this->assertStringContainsString('tidak dapat diubah', $e->getMessage());
            }

            try {
                $this->service->deleteDraft($protected->id, $this->user);
                $this->fail('Non-draft invoice deleteDraft must be rejected.');
            } catch (InvalidInvoiceStateException $e) {
                $this->assertStringContainsString('tidak dapat diubah atau dihapus', $e->getMessage());
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $itemsConfig
     * @param  array<string, mixed>  $saleOverrides
     */
    private function createPostedBon(
        Branch $branch,
        WorkUnit $workUnit,
        string $saleNumber,
        string $date,
        array $itemsConfig,
        array $saleOverrides = []
    ): Sale {
        $sale = Sale::create(array_merge([
            'sale_number'              => $saleNumber,
            'transaction_type'         => 'bon',
            'branch_id'                => $branch->id,
            'work_unit_id'             => $workUnit->id,
            'pic_name'                 => 'PIC Test',
            'transaction_date'         => $date,
            'transaction_at'           => $date . ' 09:00:00',
            'status'                   => 'posted',
            'billing_status'           => 'unbilled',
            'total_selling_amount'     => '55000.00',
            'total_cooperative_amount' => '50000.00',
            'total_fee_amount'         => '5000.00',
            'created_by'               => $this->user->id,
            'posted_by'                => $this->user->id,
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
                'billing_status'             => $cfg['billing_status'] ?? 'unbilled',
                'notes'                      => $cfg['notes'] ?? null,
            ]);
        }

        return $sale->fresh(['items']);
    }
}

