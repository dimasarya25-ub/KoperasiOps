<?php

namespace Tests\Feature\Billing;

use App\Models\Branch;
use App\Models\Category;
use App\Models\DocumentNumberSequence;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingUiTest extends TestCase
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

        $this->bendahara = User::factory()->create(['name' => 'Bendahara UI']);
        $this->branchA = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'KCP Ngunut', 'code' => 'KCP-NG', 'is_active' => true]);

        $this->unitA1 = WorkUnit::create(['branch_id' => $this->branchA->id, 'name' => 'Frontliner', 'code' => 'FL-01', 'is_active' => true]);
        $this->unitA2 = WorkUnit::create(['branch_id' => $this->branchA->id, 'name' => 'Umum & SDM', 'code' => 'SDM-01', 'is_active' => true]);
        $this->unitB1 = WorkUnit::create(['branch_id' => $this->branchB->id, 'name' => 'Operasional Ngunut', 'code' => 'OP-01', 'is_active' => true]);

        $category = Category::create(['name' => 'ATK & Jasa']);
        $this->unit = Unit::create(['name' => 'Paket', 'symbol' => 'pkt']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'PRD-001',
            'name'        => 'Kertas HVS A4',
            'type'        => 'goods',
            'min_stock'   => 1,
            'is_active'   => true,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'SRV-001',
            'name'        => 'Jasa Fotocopy Berkas',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);
    }

    public function test_candidates_page_renders_and_filters_by_branch_and_period_for_whole_bons(): void
    {
        $bonA = $this->createPostedBon($this->branchA, $this->unitA1, 'BON-UI-001', '2026-11-10', [
            ['product' => $this->goodsProduct, 'selling_price' => '75000.00', 'subtotal_selling_price' => '75000.00'],
        ]);
        $bonB = $this->createPostedBon($this->branchB, $this->unitB1, 'BON-UI-002', '2026-11-12', [
            ['product' => $this->goodsProduct, 'selling_price' => '60000.00', 'subtotal_selling_price' => '60000.00'],
        ]);

        $response = $this->actingAs($this->bendahara)->get(route('billing.candidates.index', [
            'branch_id' => $this->branchA->id,
            'date_from' => '2026-11-01',
            'date_to'   => '2026-11-30',
        ]));

        $response->assertOk();
        $response->assertSee('Penagihan');
        $response->assertSee('Kandidat Tagihan (Bon Utuh)');
        $response->assertSee($bonA->sale_number);
        $response->assertSee('Frontliner');
        $response->assertDontSee($bonB->sale_number);
    }

    public function test_invoices_index_displays_draft_issued_and_cancelled_with_filters(): void
    {
        $draft = Invoice::create([
            'branch_id'                => $this->branchA->id,
            'branch_name_snapshot'     => $this->branchA->name,
            'branch_code_snapshot'     => $this->branchA->code,
            'invoice_date'             => '2026-11-15',
            'subject'                  => 'Draft Tagihan A',
            'status'                   => 'draft',
            'total_selling_amount'     => '55000.00',
            'total_cooperative_amount' => '50000.00',
            'total_fee_amount'         => '5000.00',
            'created_by'               => $this->bendahara->id,
        ]);

        $issued = Invoice::create([
            'invoice_number'           => 'Tla./KSC/122',
            'branch_id'                => $this->branchA->id,
            'branch_name_snapshot'     => $this->branchA->name,
            'branch_code_snapshot'     => $this->branchA->code,
            'invoice_date'             => '2026-11-16',
            'subject'                  => 'Issued Tagihan A',
            'status'                   => 'issued',
            'total_selling_amount'     => '100000.00',
            'total_cooperative_amount' => null,
            'total_fee_amount'         => '10000.00',
            'created_by'               => $this->bendahara->id,
            'issued_by'                => $this->bendahara->id,
            'issued_at'                => now(),
        ]);

        $cancelled = Invoice::create([
            'invoice_number'           => 'Tla./KSC/121',
            'branch_id'                => $this->branchB->id,
            'branch_name_snapshot'     => $this->branchB->name,
            'branch_code_snapshot'     => $this->branchB->code,
            'invoice_date'             => '2026-11-14',
            'subject'                  => 'Cancelled Tagihan B',
            'status'                   => 'cancelled',
            'total_selling_amount'     => '25000.00',
            'total_cooperative_amount' => '20000.00',
            'total_fee_amount'         => '5000.00',
            'created_by'               => $this->bendahara->id,
            'cancelled_by'             => $this->bendahara->id,
            'cancelled_at'             => now(),
            'cancellation_reason'      => 'Data uji',
        ]);

        $all = $this->actingAs($this->bendahara)->get(route('billing.invoices.index'));
        $all->assertOk();
        $all->assertSee('Draft Tagihan A');
        $all->assertSee('Tla./KSC/122');
        $all->assertSee('Tla./KSC/121');

        $filtered = $this->actingAs($this->bendahara)->get(route('billing.invoices.index', [
            'branch_id' => $this->branchA->id,
            'status'    => 'issued',
            'date_from' => '2026-11-15',
            'date_to'   => '2026-11-17',
        ]));

        $filtered->assertOk();
        $filtered->assertSee($issued->invoice_number);
        $filtered->assertDontSee($draft->subject);
        $filtered->assertDontSee($cancelled->invoice_number);
    }

    public function test_create_edit_and_show_preserve_whole_bon_snapshots_and_null_values(): void
    {
        $bon1 = $this->createPostedBon($this->branchA, $this->unitA1, 'BON-UI-010', '2026-11-10', [
            [
                'product'                    => $this->goodsProduct,
                'selling_price'              => '55000.00',
                'cooperative_price'          => '50000.00',
                'fee_amount'                 => '5000.00',
                'subtotal_selling_price'     => '55000.00',
                'subtotal_cooperative_price' => '50000.00',
                'subtotal_fee'               => '5000.00',
            ],
            [
                'product'                    => $this->serviceProduct,
                'selling_price'              => '30000.00',
                'cooperative_price'          => null,
                'fee_amount'                 => '5000.00',
                'subtotal_selling_price'     => '30000.00',
                'subtotal_cooperative_price' => null,
                'subtotal_fee'               => '5000.00',
            ],
        ]);
        $bon2 = $this->createPostedBon($this->branchA, $this->unitA2, 'BON-UI-011', '2026-11-11', [
            [
                'product'                    => $this->goodsProduct,
                'selling_price'              => '40000.00',
                'cooperative_price'          => '35000.00',
                'fee_amount'                 => '5000.00',
                'subtotal_selling_price'     => '40000.00',
                'subtotal_cooperative_price' => '35000.00',
                'subtotal_fee'               => '5000.00',
            ],
        ]);
        $bonOtherBranch = $this->createPostedBon($this->branchB, $this->unitB1, 'BON-UI-012', '2026-11-11', [
            ['product' => $this->goodsProduct],
        ]);

        // Halaman Create render
        $createRes = $this->actingAs($this->bendahara)->get(route('billing.invoices.create', [
            'branch_id' => $this->branchA->id,
            'sale_ids'  => [$bon1->id],
        ]));
        $createRes->assertOk();
        $createRes->assertSee('Buat Draft Invoice');
        $createRes->assertSee($bon1->sale_number);

        // Tolak penggabungan Bon lintas cabang melalui Web POST
        $crossRes = $this->actingAs($this->bendahara)->post(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-18',
            'sale_ids'     => [$bon1->id, $bonOtherBranch->id],
        ]);
        $crossRes->assertSessionHasErrors();

        // Buat Draft dengan Bon 1 (2 item, salah satunya NULL cooperative_price)
        $storeRes = $this->actingAs($this->bendahara)->post(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-18',
            'period_start' => '2026-11-01',
            'period_end'   => '2026-11-30',
            'subject'      => 'Tagihan ATK November',
            'sale_ids'     => [$bon1->id],
        ]);

        $invoice = Invoice::query()->latest('id')->firstOrFail();
        $storeRes->assertRedirect(route('billing.invoices.show', $invoice->id));
        $this->assertCount(2, $invoice->items);

        // Edit page & attach Whole-Bon 2 + detach Whole-Bon 1
        $editRes = $this->actingAs($this->bendahara)->get(route('billing.invoices.edit', $invoice->id));
        $editRes->assertOk();
        $editRes->assertSee($bon1->sale_number);
        $editRes->assertSee($bon2->sale_number);
        $editRes->assertSee('—');

        $this->actingAs($this->bendahara)->post(route('billing.invoices.sales.store', $invoice->id), [
            'sale_ids' => [$bon2->id],
        ])->assertRedirect(route('billing.invoices.show', $invoice->id));

        $invoice->refresh();
        $this->assertCount(3, $invoice->items);

        // Hapus Whole-Bon 1 (seluruh 2 item milik bon1 ikut terhapus utuh)
        $this->actingAs($this->bendahara)->delete(route('billing.invoices.sales.destroy', [$invoice->id, $bon1->id]))
            ->assertRedirect(route('billing.invoices.show', $invoice->id));

        $invoice->refresh();
        $this->assertCount(1, $invoice->items);
        $this->assertSame('40000.00', $invoice->total_selling_amount);

        // Kembalikan bon1 lagi untuk uji NULL di halaman Show dan Preview
        $this->actingAs($this->bendahara)->post(route('billing.invoices.sales.store', $invoice->id), [
            'sale_ids' => [$bon1->id],
        ])->assertRedirect(route('billing.invoices.show', $invoice->id));

        $showRes = $this->actingAs($this->bendahara)->get(route('billing.invoices.show', $invoice->id));
        $showRes->assertOk();
        $showRes->assertSee('HTML Preview Internal');
        $showRes->assertSee('Edit Draft &amp; Bon', false);
        $showRes->assertSee('Terbitkan Invoice');
        $showRes->assertSee('TLA/KSC/');
        $showRes->assertSee('name="sequence_number"', false);
        $showRes->assertSee('Masukkan tiga digit nomor dokumen sesuai pencatatan administrasi koperasi.');
        $showRes->assertDontSee('name="sequence_key"', false);
        $showRes->assertDontSee('name="sequence_period"', false);
        $showRes->assertDontSee('belum dikonfigurasi pada sistem.');

        $previewRes = $this->actingAs($this->bendahara)->get(route('billing.invoices.preview', $invoice->id));
        $previewRes->assertOk();
        $previewRes->assertSee('NOTA TAGIHAN PENJUALAN &amp; JASA', false);
        $previewRes->assertSee('Frontliner');
        $previewRes->assertSee('Umum &amp; SDM', false);
        $previewRes->assertSee('—');
    }

    public function test_issuance_validates_manual_input_allows_2027_start_001_rejects_duplicate_and_locks_edit_after_issue(): void
    {
        $bon1 = $this->createPostedBon($this->branchA, $this->unitA1, 'BON-UI-2027-01', '2027-01-10', [
            ['product' => $this->goodsProduct],
        ]);
        $bon2 = $this->createPostedBon($this->branchA, $this->unitA2, 'BON-UI-2027-02', '2027-01-11', [
            ['product' => $this->goodsProduct],
        ]);

        $this->actingAs($this->bendahara)->post(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2027-01-15',
            'sale_ids'     => [$bon1->id],
        ]);
        $invoice1 = Invoice::query()->latest('id')->firstOrFail();

        $this->actingAs($this->bendahara)->post(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2027-01-16',
            'sale_ids'     => [$bon2->id],
        ]);
        $invoice2 = Invoice::query()->latest('id')->firstOrFail();

        // 1. Input lifecycle terlarang tidak boleh diterima HTTP
        $tamperRes = $this->actingAs($this->bendahara)
            ->from(route('billing.invoices.show', $invoice1->id))
            ->post(route('billing.invoices.issue', $invoice1->id), [
                'sequence_number' => '001',
                'invoice_number'  => 'TLA/KSC/999',
                'document_year'   => 2028,
                'sequence_key'    => 'nota',
                'sequence_period' => '2027-01',
            ]);
        $tamperRes->assertRedirect(route('billing.invoices.show', $invoice1->id));
        $tamperRes->assertSessionHasErrors(['invoice_number', 'document_year', 'sequence_key', 'sequence_period']);

        // 2. Format invalid ('000' atau kosong) ditolak dan draft tetap draft
        $failRes = $this->actingAs($this->bendahara)
            ->from(route('billing.invoices.show', $invoice1->id))
            ->post(route('billing.invoices.issue', $invoice1->id), ['sequence_number' => '000']);
        $failRes->assertRedirect(route('billing.invoices.show', $invoice1->id));
        $failRes->assertSessionHasErrors(['sequence_number']);

        $invoice1->refresh();
        $this->assertSame('draft', $invoice1->status);
        $this->assertNull($invoice1->invoice_number);

        // 3. Tahun 2027 dimulai langsung dari '001' tanpa perlu sequence counter otomatis
        $issueRes = $this->actingAs($this->bendahara)
            ->post(route('billing.invoices.issue', $invoice1->id), [
                'sequence_number' => '001',
            ]);
        $issueRes->assertRedirect(route('billing.invoices.show', $invoice1->id));
        $issueRes->assertSessionHas('success');

        $invoice1->refresh();
        $this->assertSame('issued', $invoice1->status);
        $this->assertSame(2027, $invoice1->document_year);
        $this->assertSame('TLA/KSC/001', $invoice1->invoice_number);

        // 4. Draft invoice2 mencoba '001' lagi pada 2027 -> ditolak dengan pesan konflik, draft tetap ada & bisa isi '005'
        $dupRes = $this->actingAs($this->bendahara)
            ->from(route('billing.invoices.show', $invoice2->id))
            ->post(route('billing.invoices.issue', $invoice2->id), [
                'sequence_number' => '001',
            ]);
        $dupRes->assertRedirect(route('billing.invoices.show', $invoice2->id));
        $dupRes->assertSessionHasErrors(['sequence_number']);
        $this->assertSame('draft', $invoice2->fresh()->status);

        $this->actingAs($this->bendahara)
            ->post(route('billing.invoices.issue', $invoice2->id), [
                'sequence_number' => '005',
            ])
            ->assertRedirect(route('billing.invoices.show', $invoice2->id))
            ->assertSessionHas('success');
        $this->assertSame('TLA/KSC/005', $invoice2->fresh()->invoice_number);

        // 5. Proteksi status: halaman edit ditolak & tombol edit/issue/delete tidak tampil pada Show
        $editBlocked = $this->actingAs($this->bendahara)->get(route('billing.invoices.edit', $invoice1->id));
        $editBlocked->assertRedirect(route('billing.invoices.show', $invoice1->id));
        $editBlocked->assertSessionHas('error');

        $issuedShow = $this->actingAs($this->bendahara)->get(route('billing.invoices.show', $invoice1->id));
        $issuedShow->assertOk();
        $issuedShow->assertSee('TLA/KSC/001');
        $issuedShow->assertDontSee('Edit Draft &amp; Bon', false);
        $issuedShow->assertDontSee('Terbitkan Invoice');
        $issuedShow->assertDontSee('Hapus Draft');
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
        $totalSelling = '0.00';
        $totalCoop = null;
        $totalFee = '0.00';

        foreach ($itemsConfig as $cfg) {
            $subSell = (float) ($cfg['subtotal_selling_price'] ?? '55000.00');
            $totalSelling = number_format((float) $totalSelling + $subSell, 2, '.', '');

            if (array_key_exists('subtotal_cooperative_price', $cfg)) {
                if ($cfg['subtotal_cooperative_price'] !== null) {
                    $totalCoop = number_format((float) ($totalCoop ?? '0.00') + (float) $cfg['subtotal_cooperative_price'], 2, '.', '');
                }
            } else {
                $totalCoop = number_format((float) ($totalCoop ?? '0.00') + 50000.00, 2, '.', '');
            }

            $subFee = (float) ($cfg['subtotal_fee'] ?? '5000.00');
            $totalFee = number_format((float) $totalFee + $subFee, 2, '.', '');
        }

        $sale = Sale::create([
            'sale_number'              => $saleNumber,
            'transaction_type'         => 'bon',
            'branch_id'                => $branch->id,
            'work_unit_id'             => $workUnit->id,
            'pic_name'                 => 'PIC UI Test',
            'transaction_date'         => $date,
            'transaction_at'           => $date . ' 09:00:00',
            'status'                   => 'posted',
            'billing_status'           => 'unbilled',
            'total_selling_amount'     => $totalSelling,
            'total_cooperative_amount' => $totalCoop,
            'total_fee_amount'         => $totalFee,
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

