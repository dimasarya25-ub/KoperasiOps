<?php

namespace Tests\Feature\Billing;

use App\Models\Branch;
use App\Models\Category;
use App\Models\DocumentNumberSequence;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingHttpControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;
    private Branch $branchA;
    private Branch $branchB;
    private WorkUnit $unitA1;
    private WorkUnit $unitA2;
    private WorkUnit $unitB1;
    private Unit $unit;
    private Product $goodsProduct;
    private Product $serviceProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create(['name' => 'Bendahara Billing']);
        $this->branchA = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'KCP Ngunut', 'code' => 'KCP-NG', 'is_active' => true]);

        $this->unitA1 = WorkUnit::create(['branch_id' => $this->branchA->id, 'name' => 'Frontliner', 'code' => 'FL-01', 'is_active' => true]);
        $this->unitA2 = WorkUnit::create(['branch_id' => $this->branchA->id, 'name' => 'PMC 1', 'code' => 'PMC-01', 'is_active' => true]);
        $this->unitB1 = WorkUnit::create(['branch_id' => $this->branchB->id, 'name' => 'Operasional', 'code' => 'OPS-01', 'is_active' => true]);

        $category = Category::create(['name' => 'ATK']);
        $this->unit = Unit::create(['name' => 'Rim', 'symbol' => 'rim']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'PRD-A4',
            'name'        => 'Kertas HVS A4',
            'type'        => 'goods',
            'min_stock'   => 1,
            'is_active'   => true,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'SRV-FC',
            'name'        => 'Jasa Fotocopy',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);
    }

    public function test_candidate_listing_and_filtering_returns_eligible_whole_bons_only(): void
    {
        $bonA = $this->createPostedBon($this->branchA, $this->unitA1, 'BON-202611-0001', '2026-11-10', [
            ['product' => $this->goodsProduct],
        ]);
        $this->createPostedBon($this->branchB, $this->unitB1, 'BON-202611-0002', '2026-11-15', [
            ['product' => $this->goodsProduct],
        ]);

        $res = $this->actingAs($this->bendahara)->getJson(route('billing.candidates.index', [
            'branch_id' => $this->branchA->id,
            'date_from' => '2026-11-01',
            'date_to'   => '2026-11-30',
        ]));

        $res->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bonA->id)
            ->assertJsonPath('summary.total_bons', 1);

        // Invalid filter tanggal -> 422
        $this->actingAs($this->bendahara)->getJson(route('billing.candidates.index', [
            'date_from' => '2026-11-20',
            'date_to'   => '2026-11-10',
        ]))->assertStatus(422);
    }

    public function test_draft_crud_whole_bon_attach_detach_and_cross_branch_rejection_via_http(): void
    {
        $bonA1 = $this->createPostedBon($this->branchA, $this->unitA1, 'BON-202611-0010', '2026-11-10', [
            ['product' => $this->goodsProduct],
            ['product' => $this->serviceProduct, 'cooperative_price' => null, 'subtotal_cooperative_price' => null, 'fee_amount' => '0.00', 'subtotal_fee' => '0.00'],
        ]);
        $bonA2 = $this->createPostedBon($this->branchA, $this->unitA2, 'BON-202611-0011', '2026-11-12', [
            ['product' => $this->goodsProduct],
        ]);
        $bonB = $this->createPostedBon($this->branchB, $this->unitB1, 'BON-202611-0012', '2026-11-12', [
            ['product' => $this->goodsProduct],
        ]);

        // 1. Create Draft
        $createRes = $this->actingAs($this->bendahara)->postJson(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-30',
            'subject'      => 'Tagihan KCU Nov 2026',
            'sale_ids'     => [$bonA1->id],
        ]);
        $createRes->assertStatus(201)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.invoice_number', null)
            ->assertJsonCount(2, 'data.items');

        $invoiceId = (int) $createRes->json('data.id');
        $this->assertSame(0, InvoiceItem::whereNotNull('active_sale_item_id')->count());

        // 2. Attach Bon A2 utuh -> berhasil
        $attachRes = $this->actingAs($this->bendahara)->postJson(route('billing.invoices.sales.store', $invoiceId), [
            'sale_ids' => [$bonA2->id],
        ]);
        $attachRes->assertStatus(200)->assertJsonCount(3, 'data.items');

        // 3. Reject cross-branch Bon B -> 422 branch_mismatch
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.sales.store', $invoiceId), [
            'sale_ids' => [$bonB->id],
        ])->assertStatus(422)->assertJsonPath('error_type', 'branch_mismatch');

        // 4. Update draft metadata
        $this->actingAs($this->bendahara)->patchJson(route('billing.invoices.update', $invoiceId), [
            'subject' => 'Tagihan Revisi KCU',
        ])->assertStatus(200)->assertJsonPath('data.subject', 'Tagihan Revisi KCU');

        // 5. Detach Bon A1 utuh (kedua itemnya keluar bersama)
        $this->actingAs($this->bendahara)->deleteJson(route('billing.invoices.sales.destroy', [$invoiceId, $bonA1->id]))
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.sale_id', $bonA2->id);

        // 6. Listing & Detail
        $this->actingAs($this->bendahara)->getJson(route('billing.invoices.index', ['status' => 'draft']))
            ->assertStatus(200)
            ->assertJsonPath('summary.draft', 1)
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->bendahara)->getJson(route('billing.invoices.show', $invoiceId))
            ->assertStatus(200)
            ->assertJsonPath('data.id', $invoiceId);

        $this->actingAs($this->bendahara)->getJson(route('billing.invoices.show', 999999))
            ->assertStatus(404);

        // 7. Delete draft -> Bon sumber tetap posted & unbilled
        $this->actingAs($this->bendahara)->deleteJson(route('billing.invoices.destroy', $invoiceId))
            ->assertStatus(200);
        $this->assertNull(Invoice::find($invoiceId));
        $this->assertSame('unbilled', $bonA2->fresh()->billing_status);
    }

    public function test_issuance_validates_manual_number_blocks_tampering_rejects_same_year_duplicate_and_protects_non_draft(): void
    {
        $bon1 = $this->createPostedBon($this->branchA, $this->unitA1, 'BON-202701-0020', '2027-01-10', [
            ['product' => $this->goodsProduct],
        ]);
        $bon2 = $this->createPostedBon($this->branchA, $this->unitA2, 'BON-202701-0021', '2027-01-11', [
            ['product' => $this->goodsProduct],
        ]);

        $draftA = $this->actingAs($this->bendahara)->postJson(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2027-01-15',
            'sale_ids'     => [$bon1->id],
        ])->assertStatus(201)->json('data.id');

        $draftB = $this->actingAs($this->bendahara)->postJson(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2027-01-15',
            'sale_ids'     => [$bon1->id],
        ])->assertStatus(201)->json('data.id');

        $draftOther = $this->actingAs($this->bendahara)->postJson(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2027-02-01',
            'sale_ids'     => [$bon2->id],
        ])->assertStatus(201)->json('data.id');

        // 1. Kosong atau format invalid -> wajib ditolak 422
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.issue', $draftA), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sequence_number']);

        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.issue', $draftA), ['sequence_number' => '000'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sequence_number']);

        $this->assertSame('draft', Invoice::find($draftA)->status);
        $this->assertSame('unbilled', $bon1->fresh()->billing_status);

        // 2. Pastikan invoice_number, document_year, sequence_key, sequence_period tidak dapat dimanipulasi via HTTP
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.issue', $draftA), [
            'sequence_number' => '005',
            'invoice_number'  => 'TLA/KSC/999',
            'document_year'   => 2028,
            'sequence_key'    => 'ksc_billing',
            'sequence_period' => 'OVERRIDE',
        ])->assertStatus(422)->assertJsonValidationErrors(['invoice_number', 'document_year', 'sequence_key', 'sequence_period']);

        // 3. Terbitkan draftA dengan nomor manual lompat '005' di tahun 2027 -> sukses
        $issueRes = $this->actingAs($this->bendahara)->postJson(route('billing.invoices.issue', $draftA), [
            'sequence_number' => '005',
        ]);
        $issueRes->assertStatus(200)
            ->assertJsonPath('data.status', 'issued')
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.document_year', 2027)
            ->assertJsonPath('data.invoice_number', 'TLA/KSC/005');

        $this->assertSame('billed', $bon1->fresh()->billing_status);
        $this->assertSame(1, InvoiceItem::where('invoice_id', $draftA)->whereNotNull('active_sale_item_id')->count());

        // 4. DraftOther mencoba memakai '005' di tahun sama (2027) -> ditolak 422 duplicate_document_number, bon2 tetap unbilled
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.issue', $draftOther), [
            'sequence_number' => '005',
        ])
            ->assertStatus(422)
            ->assertJsonPath('error_type', 'duplicate_document_number')
            ->assertJsonValidationErrors(['sequence_number']);
        $this->assertSame('draft', Invoice::find($draftOther)->status);
        $this->assertSame('unbilled', $bon2->fresh()->billing_status);

        // 5. DraftB konflik klaim Bon1 -> 409 already_claimed
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.issue', $draftB), [
            'sequence_number' => '008',
        ])
            ->assertStatus(409)
            ->assertJsonPath('error_type', 'already_claimed');

        // 6. Proteksi invoice non-draft (issued) -> 409 state_conflict
        $this->actingAs($this->bendahara)->patchJson(route('billing.invoices.update', $draftA), ['subject' => 'Hack'])
            ->assertStatus(409)->assertJsonPath('error_type', 'state_conflict');
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.sales.store', $draftA), ['sale_ids' => [$bon1->id]])
            ->assertStatus(409)->assertJsonPath('error_type', 'state_conflict');
        $this->actingAs($this->bendahara)->deleteJson(route('billing.invoices.sales.destroy', [$draftA, $bon1->id]))
            ->assertStatus(409)->assertJsonPath('error_type', 'state_conflict');
        $this->actingAs($this->bendahara)->deleteJson(route('billing.invoices.destroy', $draftA))
            ->assertStatus(409)->assertJsonPath('error_type', 'state_conflict');
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.issue', $draftA), ['sequence_number' => '009'])
            ->assertStatus(409)->assertJsonPath('error_type', 'state_conflict');
    }

    /**
     * @param  array<int, array<string, mixed>>  $itemsConfig
     */
    private function createPostedBon(
        Branch $branch,
        WorkUnit $workUnit,
        string $saleNumber,
        string $date,
        array $itemsConfig
    ): Sale {
        $sale = Sale::create([
            'sale_number'              => $saleNumber,
            'transaction_type'         => 'bon',
            'branch_id'                => $branch->id,
            'work_unit_id'             => $workUnit->id,
            'pic_name'                 => 'PIC HTTP Test',
            'transaction_date'         => $date,
            'transaction_at'           => $date . ' 09:00:00',
            'status'                   => 'posted',
            'billing_status'           => 'unbilled',
            'total_selling_amount'     => '55000.00',
            'total_cooperative_amount' => '50000.00',
            'total_fee_amount'         => '5000.00',
            'created_by'               => $this->bendahara->id,
            'posted_by'                => $this->bendahara->id,
            'posted_at'                => now(),
        ]);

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
                'billing_status'             => 'unbilled',
            ]);
        }

        return $sale->fresh(['items']);
    }
}

