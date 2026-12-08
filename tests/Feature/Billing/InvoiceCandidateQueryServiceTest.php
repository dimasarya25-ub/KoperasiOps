<?php

namespace Tests\Feature\Billing;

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
use App\Services\InvoiceCandidateQueryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceCandidateQueryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected InvoiceCandidateQueryService $service;
    protected User $user;
    protected Branch $branchA;
    protected Branch $branchB;
    protected WorkUnit $unitA1;
    protected WorkUnit $unitA2;
    protected WorkUnit $unitB1;
    protected Product $goodsProduct;
    protected Product $serviceProduct;
    protected Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(InvoiceCandidateQueryService::class);
        $this->user = User::factory()->create();

        $this->branchA = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'KCP Ngunut', 'code' => 'KCP-NG', 'is_active' => true]);

        $this->unitA1 = WorkUnit::create([
            'branch_id' => $this->branchA->id,
            'name'      => 'Frontliner',
            'code'      => 'FL-01',
            'pic_name'  => 'Rina',
            'is_active' => true,
        ]);

        $this->unitA2 = WorkUnit::create([
            'branch_id' => $this->branchA->id,
            'name'      => 'PMC 1',
            'code'      => 'PMC-01',
            'pic_name'  => 'Dedi',
            'is_active' => true,
        ]);

        $this->unitB1 = WorkUnit::create([
            'branch_id' => $this->branchB->id,
            'name'      => 'Operasional',
            'code'      => 'OPS-01',
            'pic_name'  => 'Budi',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'ATK']);
        $this->unit = Unit::create(['name' => 'Rim', 'symbol' => 'rim']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'ATK-01',
            'name'        => 'Kertas A4',
            'type'        => 'goods',
            'min_stock'   => 1,
            'is_active'   => true,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'SRV-01',
            'name'        => 'Fotocopy',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);
    }

    public function test_returns_only_eligible_whole_bon_candidates_and_excludes_invalid_or_claimed_bons(): void
    {
        // 1. Kandidat valid cabang A (multi-item, semua unbilled)
        $validA = $this->createSale([
            'sale_number'    => 'BON-202611-0001',
            'branch_id'      => $this->branchA->id,
            'work_unit_id'   => $this->unitA1->id,
            'pic_name'       => 'Rina',
            'transaction_date' => '2026-11-10',
            'status'         => 'posted',
            'billing_status' => 'unbilled',
        ], [
            ['product' => $this->goodsProduct, 'billing_status' => 'unbilled'],
            ['product' => $this->serviceProduct, 'billing_status' => 'unbilled', 'cooperative_price' => null, 'subtotal_cooperative_price' => null, 'fee_amount' => '0.00', 'subtotal_fee' => '0.00'],
        ]);

        // 2. Kandidat valid cabang A meskipun sudah masuk ke DRAFT invoice (tanpa klaim aktif)
        $validInDraftA = $this->createSale([
            'sale_number'    => 'BON-202611-0002',
            'branch_id'      => $this->branchA->id,
            'work_unit_id'   => $this->unitA2->id,
            'pic_name'       => 'Dedi',
            'transaction_date' => '2026-11-12',
            'status'         => 'posted',
            'billing_status' => 'unbilled',
        ], [
            ['product' => $this->goodsProduct, 'billing_status' => 'unbilled'],
        ]);

        $draftInvoice = Invoice::create([
            'branch_id'            => $this->branchA->id,
            'branch_name_snapshot' => $this->branchA->name,
            'invoice_date'         => '2026-11-30',
            'status'               => 'draft',
            'created_by'           => $this->user->id,
        ]);
        InvoiceItem::create([
            'invoice_id'                => $draftInvoice->id,
            'sale_id'                   => $validInDraftA->id,
            'sale_item_id'              => $validInDraftA->items->first()->id,
            'active_sale_item_id'       => null,
            'work_unit_id'              => $this->unitA2->id,
            'sale_number_snapshot'      => $validInDraftA->sale_number,
            'transaction_date_snapshot' => '2026-11-12',
            'work_unit_name_snapshot'   => $this->unitA2->name,
            'item_type'                 => 'goods',
            'item_name_snapshot'        => $this->goodsProduct->name,
            'unit_name_snapshot'        => $this->unit->name,
            'quantity'                  => 1,
            'selling_price'             => '55000.00',
            'subtotal_selling_price'    => '55000.00',
        ]);

        // 3. Direct sale (harus dikecualikan)
        $this->createSale([
            'sale_number'      => 'DIR-202611-0001',
            'transaction_type' => 'direct',
            'branch_id'        => $this->branchA->id,
            'work_unit_id'     => $this->unitA1->id,
            'status'           => 'posted',
            'billing_status'   => 'unbilled',
        ], [['product' => $this->goodsProduct, 'billing_status' => 'unbilled']]);

        // 4. Draft Bon (harus dikecualikan)
        $this->createSale([
            'sale_number'    => null,
            'branch_id'      => $this->branchA->id,
            'work_unit_id'   => $this->unitA1->id,
            'status'         => 'draft',
            'billing_status' => null,
        ], [['product' => $this->goodsProduct, 'billing_status' => null]]);

        // 5. Cancelled Bon (harus dikecualikan)
        $this->createSale([
            'sale_number'         => 'BON-202611-0003',
            'branch_id'           => $this->branchA->id,
            'work_unit_id'        => $this->unitA1->id,
            'status'              => 'cancelled',
            'billing_status'      => 'unbilled',
            'cancellation_reason' => 'Batal',
        ], [['product' => $this->goodsProduct, 'billing_status' => 'unbilled']]);

        // 6. Bon dengan salah satu item tidak unbilled (Whole-Bon completeness guard)
        $this->createSale([
            'sale_number'    => 'BON-202611-0004',
            'branch_id'      => $this->branchA->id,
            'work_unit_id'   => $this->unitA1->id,
            'status'         => 'posted',
            'billing_status' => 'unbilled',
        ], [
            ['product' => $this->goodsProduct, 'billing_status' => 'unbilled'],
            ['product' => $this->serviceProduct, 'billing_status' => 'billed'],
        ]);

        // 7. Bon dengan klaim aktif (active_sale_item_id terisi)
        $claimedSale = $this->createSale([
            'sale_number'    => 'BON-202611-0005',
            'branch_id'      => $this->branchA->id,
            'work_unit_id'   => $this->unitA1->id,
            'status'         => 'posted',
            'billing_status' => 'unbilled',
        ], [['product' => $this->goodsProduct, 'billing_status' => 'unbilled']]);

        $issuedInvoice = Invoice::create([
            'invoice_number'       => 'Tla./KSC/122',
            'branch_id'            => $this->branchA->id,
            'branch_name_snapshot' => $this->branchA->name,
            'invoice_date'         => '2026-11-30',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
        ]);
        $claimedItem = $claimedSale->items->first();
        InvoiceItem::create([
            'invoice_id'                => $issuedInvoice->id,
            'sale_id'                   => $claimedSale->id,
            'sale_item_id'              => $claimedItem->id,
            'active_sale_item_id'       => $claimedItem->id,
            'work_unit_id'              => $this->unitA1->id,
            'sale_number_snapshot'      => $claimedSale->sale_number,
            'transaction_date_snapshot' => '2026-11-10',
            'work_unit_name_snapshot'   => $this->unitA1->name,
            'item_type'                 => 'goods',
            'item_name_snapshot'        => $this->goodsProduct->name,
            'unit_name_snapshot'        => $this->unit->name,
            'quantity'                  => 1,
            'selling_price'             => '55000.00',
            'subtotal_selling_price'    => '55000.00',
        ]);

        // 8. Bon posted tapi tanpa item (corrupt empty sale)
        $this->createSale([
            'sale_number'    => 'BON-202611-0006',
            'branch_id'      => $this->branchA->id,
            'work_unit_id'   => $this->unitA1->id,
            'status'         => 'posted',
            'billing_status' => 'unbilled',
        ], []);

        $paginator = $this->service->paginate([], 25);
        $ids = collect($paginator->items())->pluck('id')->all();

        $this->assertSame([$validInDraftA->id, $validA->id], $ids);
        $this->assertTrue($paginator->items()[0]->relationLoaded('branch'));
        $this->assertTrue($paginator->items()[0]->relationLoaded('workUnit'));
        $this->assertTrue($paginator->items()[0]->relationLoaded('items'));
        $this->assertSame(2, $paginator->items()[1]->items_count);
    }

    public function test_filters_by_branch_period_and_search_and_summarizes_safely(): void
    {
        $saleA = $this->createSale([
            'sale_number'              => 'BON-202610-0010',
            'physical_bon_number'      => 'FISIK-101',
            'branch_id'                => $this->branchA->id,
            'work_unit_id'             => $this->unitA1->id,
            'pic_name'                 => 'Siti Aminah',
            'transaction_date'         => '2026-10-15',
            'total_selling_amount'     => '100000.00',
            'total_cooperative_amount' => null,
            'total_fee_amount'         => '0.00',
        ], [['product' => $this->serviceProduct, 'billing_status' => 'unbilled', 'cooperative_price' => null, 'subtotal_cooperative_price' => null, 'fee_amount' => '0.00', 'subtotal_fee' => '0.00']]);

        $saleB = $this->createSale([
            'sale_number'              => 'BON-202611-0020',
            'branch_id'                => $this->branchB->id,
            'work_unit_id'             => $this->unitB1->id,
            'pic_name'                 => 'Budi',
            'transaction_date'         => '2026-11-05',
            'total_selling_amount'     => '55000.00',
            'total_cooperative_amount' => '50000.00',
            'total_fee_amount'         => '5000.00',
        ], [['product' => $this->goodsProduct, 'billing_status' => 'unbilled']]);

        // Filter branchA + Oktober
        $filtered = $this->service->paginate([
            'branch_id' => $this->branchA->id,
            'date_from' => '2026-10-01',
            'date_to'   => '2026-10-31',
            'q'         => 'FISIK-101',
        ]);

        $this->assertSame([$saleA->id], collect($filtered->items())->pluck('id')->all());

        // Summarize all candidates (campuran NULL + non-NULL cooperative_amount)
        $summaryAll = $this->service->summarize();
        $this->assertSame(2, $summaryAll['total_bons']);
        $this->assertSame('155000.00', $summaryAll['total_selling_amount']);
        $this->assertSame('50000.00', $summaryAll['total_cooperative_amount']);
        $this->assertSame('5000.00', $summaryAll['total_fee_amount']);
        $this->assertSame([$this->branchA->id => 1, $this->branchB->id => 1], $summaryAll['counts_by_branch']);

        // Summarize hanya saleA (total_cooperative_amount tetap NULL)
        $summaryA = $this->service->summarize(['branch_id' => $this->branchA->id]);
        $this->assertSame(1, $summaryA['total_bons']);
        $this->assertNull($summaryA['total_cooperative_amount']);
        $this->assertSame('100000.00', $summaryA['total_selling_amount']);
        $this->assertSame([$this->branchA->id => 1], $summaryA['counts_by_branch']);
    }

    /**
     * @param  array<string, mixed>  $saleOverrides
     * @param  array<int, array<string, mixed>>  $itemsConfig
     */
    private function createSale(array $saleOverrides, array $itemsConfig): Sale
    {
        $sale = Sale::create(array_merge([
            'transaction_type'         => 'bon',
            'branch_id'                => $this->branchA->id,
            'work_unit_id'             => $this->unitA1->id,
            'pic_name'                 => 'Rina',
            'transaction_date'         => '2026-11-10',
            'transaction_at'           => '2026-11-10 09:00:00',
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
                'quantity'                   => 1,
                'selling_price'              => $cfg['selling_price'] ?? '55000.00',
                'cooperative_price'          => array_key_exists('cooperative_price', $cfg) ? $cfg['cooperative_price'] : '50000.00',
                'fee_amount'                 => $cfg['fee_amount'] ?? '5000.00',
                'subtotal_selling_price'     => $cfg['subtotal_selling_price'] ?? '55000.00',
                'subtotal_cooperative_price' => array_key_exists('subtotal_cooperative_price', $cfg) ? $cfg['subtotal_cooperative_price'] : '50000.00',
                'subtotal_fee'               => $cfg['subtotal_fee'] ?? '5000.00',
                'billing_status'             => $cfg['billing_status'] ?? 'unbilled',
            ]);
        }

        return $sale->fresh(['items']);
    }
}

