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
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingIntegrationAcceptanceTest extends TestCase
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

        $this->bendahara = User::factory()->create(['name' => 'Bendahara Acceptance']);
        $this->branchA = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'KCP Ngunut', 'code' => 'KCP-NG', 'is_active' => true]);

        $this->unitA1 = WorkUnit::create(['branch_id' => $this->branchA->id, 'name' => 'Frontliner', 'code' => 'FL-01', 'is_active' => true]);
        $this->unitA2 = WorkUnit::create(['branch_id' => $this->branchA->id, 'name' => 'Operasional', 'code' => 'OP-01', 'is_active' => true]);
        $this->unitB1 = WorkUnit::create(['branch_id' => $this->branchB->id, 'name' => 'Kas Ngunut', 'code' => 'KN-01', 'is_active' => true]);

        $category = Category::create(['name' => 'ATK & Layanan']);
        $this->unit = Unit::create(['name' => 'Paket', 'symbol' => 'pkt']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'ATK-01',
            'name'        => 'Kertas F4 80gr',
            'type'        => 'goods',
            'min_stock'   => 1,
            'is_active'   => true,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'JASA-01',
            'name'        => 'Jasa Jilid Spiral',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);
    }

    public function test_end_to_end_whole_bon_billing_workflow_and_anti_double_billing_protection(): void
    {
        // Siapkan kandidat Bon multi-unit dan luar periode/cabang serta transaksi direct (non-kandidat)
        $bonA1 = $this->createSale($this->branchA, $this->unitA1, 'BON-ACC-001', '2026-11-10', 'bon', 'posted', [
            [
                'product'                    => $this->goodsProduct,
                'selling_price'              => '65000.00',
                'cooperative_price'          => '60000.00',
                'fee_amount'                 => '5000.00',
                'subtotal_selling_price'     => '65000.00',
                'subtotal_cooperative_price' => '60000.00',
                'subtotal_fee'               => '5000.00',
            ],
            [
                'product'                    => $this->serviceProduct,
                'selling_price'              => '25000.00',
                'cooperative_price'          => null,
                'fee_amount'                 => '5000.00',
                'subtotal_selling_price'     => '25000.00',
                'subtotal_cooperative_price' => null,
                'subtotal_fee'               => '5000.00',
            ],
        ]);
        $bonA2 = $this->createSale($this->branchA, $this->unitA2, 'BON-ACC-002', '2026-11-12', 'bon', 'posted', [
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
        $bonA3Detach = $this->createSale($this->branchA, $this->unitA1, 'BON-ACC-003', '2026-11-14', 'bon', 'posted', [
            ['product' => $this->goodsProduct],
        ]);
        // Luar cabang & transaksi direct tidak boleh masuk kandidat KCU-TA
        $this->createSale($this->branchB, $this->unitB1, 'BON-ACC-OTHER', '2026-11-11', 'bon', 'posted', [
            ['product' => $this->goodsProduct],
        ]);
        $this->createSale($this->branchA, $this->unitA1, 'DIR-ACC-001', '2026-11-11', 'direct', 'posted', [
            ['product' => $this->goodsProduct],
        ]);

        // 1-2. Kandidat Bon difilter cabang & periode
        $candJson = $this->actingAs($this->bendahara)->getJson(route('billing.candidates.index', [
            'branch_id' => $this->branchA->id,
            'date_from' => '2026-11-01',
            'date_to'   => '2026-11-30',
        ]));
        $candJson->assertOk();
        $candidateNumbers = collect($candJson->json('data'))->pluck('sale_number')->all();
        $this->assertEqualsCanonicalizing(['BON-ACC-001', 'BON-ACC-002', 'BON-ACC-003'], $candidateNumbers);

        // 3. Buat 2 draft bersaing (Lock-on-Issue: keduanya boleh menyertakan bonA1 selama masih draft)
        $this->actingAs($this->bendahara)->post(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-20',
            'period_start' => '2026-11-01',
            'period_end'   => '2026-11-30',
            'subject'      => 'Tagihan Utama KCU',
            'sale_ids'     => [$bonA1->id, $bonA3Detach->id],
        ])->assertRedirect();
        $invoicePrimary = Invoice::query()->latest('id')->firstOrFail();

        $this->actingAs($this->bendahara)->post(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-20',
            'subject'      => 'Draft Saingan KCU',
            'sale_ids'     => [$bonA1->id],
        ])->assertRedirect();
        $invoiceCompeting = Invoice::query()->latest('id')->firstOrFail();

        // Selama masih draft, active_sale_item_id harus NULL & Sale/SaleItem sumber tetap unbilled
        $this->assertSame(0, InvoiceItem::whereNotNull('active_sale_item_id')->count());
        $this->assertSame('unbilled', $bonA1->fresh()->billing_status);

        // 4-5. Tambah Bon A2 & keluarkan Bon A3 secara utuh pada draft utama, lalu edit header
        $this->actingAs($this->bendahara)->post(route('billing.invoices.sales.store', $invoicePrimary->id), [
            'sale_ids' => [$bonA2->id],
        ])->assertRedirect(route('billing.invoices.show', $invoicePrimary->id));

        $this->actingAs($this->bendahara)->delete(route('billing.invoices.sales.destroy', [$invoicePrimary->id, $bonA3Detach->id]))
            ->assertRedirect(route('billing.invoices.show', $invoicePrimary->id));

        $this->actingAs($this->bendahara)->patch(route('billing.invoices.update', $invoicePrimary->id), [
            'subject' => 'Tagihan Final November KCU',
            'notes'   => 'Terdiri dari 2 Bon utuh multi-unit',
        ])->assertRedirect(route('billing.invoices.show', $invoicePrimary->id));

        $invoicePrimary->refresh();
        $this->assertCount(3, $invoicePrimary->items); // 2 item dari bonA1 + 1 item dari bonA2
        $this->assertSame('130000.00', $invoicePrimary->total_selling_amount);
        $this->assertSame('95000.00', $invoicePrimary->total_cooperative_amount);
        $this->assertSame('15000.00', $invoicePrimary->total_fee_amount);

        // 6. Periksa halaman Detail & HTML Preview (melestarikan NULL cooperative_price sebagai "—")
        $showRes = $this->actingAs($this->bendahara)->get(route('billing.invoices.show', $invoicePrimary->id));
        $showRes->assertOk()
            ->assertSee('Tagihan Final November KCU')
            ->assertSee('BON-ACC-001')
            ->assertSee('BON-ACC-002')
            ->assertDontSee('BON-ACC-003')
            ->assertSee('Rp 130.000,00')
            ->assertSee('—');

        $previewRes = $this->actingAs($this->bendahara)->get(route('billing.invoices.preview', $invoicePrimary->id));
        $previewRes->assertOk()
            ->assertSee('Frontliner')
            ->assertSee('Operasional')
            ->assertSee('Jasa Jilid Spiral')
            ->assertSee('—');

        // 7. Terbitkan draft utama dengan nomor manual 005
        $this->actingAs($this->bendahara)->post(route('billing.invoices.issue', $invoicePrimary->id), [
            'sequence_number' => '005',
        ])
            ->assertRedirect(route('billing.invoices.show', $invoicePrimary->id))
            ->assertSessionHas('success');

        $invoicePrimary->refresh();
        $this->assertSame('issued', $invoicePrimary->status);
        $this->assertSame('unpaid', $invoicePrimary->payment_status);
        $this->assertSame(2026, $invoicePrimary->document_year);
        $this->assertSame('TLA/KSC/005', $invoicePrimary->invoice_number);

        // 8. Seluruh Sale & SaleItem terlampir berubah menjadi billed; active_sale_item_id terisi; bonA3 tetap unbilled
        $this->assertSame('billed', $bonA1->fresh()->billing_status);
        $this->assertSame('billed', $bonA2->fresh()->billing_status);
        $this->assertSame('unbilled', $bonA3Detach->fresh()->billing_status);
        $this->assertSame(['billed'], $bonA1->items()->pluck('billing_status')->unique()->all());
        $this->assertSame(['billed'], $bonA2->items()->pluck('billing_status')->unique()->all());

        foreach ($invoicePrimary->items as $item) {
            $this->assertSame((int) $item->sale_item_id, (int) $item->active_sale_item_id);
        }

        // Pastikan draft saingan yang memuat bonA1 DITOLAK saat issuance (anti-double billing)
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.issue', $invoiceCompeting->id), [
            'sequence_number' => '008',
        ])
            ->assertStatus(409)
            ->assertJsonPath('error_type', 'already_claimed');
        $this->assertSame('draft', $invoiceCompeting->fresh()->status);

        // Pastikan bonA1 & bonA2 tidak lagi muncul di kandidat, sedangkan bonA3Detach masih tersedia
        $afterCand = $this->actingAs($this->bendahara)->getJson(route('billing.candidates.index', [
            'branch_id' => $this->branchA->id,
        ]));
        $afterCand->assertOk();
        $this->assertSame(['BON-ACC-003'], collect($afterCand->json('data'))->pluck('sale_number')->all());
    }

    public function test_security_audit_boundaries_block_tampering_mass_assignment_and_issued_mutations(): void
    {
        $bonA = $this->createSale($this->branchA, $this->unitA1, 'BON-SEC-001', '2026-11-10', 'bon', 'posted', [
            ['product' => $this->goodsProduct],
        ]);
        $bonB = $this->createSale($this->branchB, $this->unitB1, 'BON-SEC-002', '2026-11-10', 'bon', 'posted', [
            ['product' => $this->goodsProduct],
        ]);
        $directSale = $this->createSale($this->branchA, $this->unitA1, 'DIR-SEC-001', '2026-11-10', 'direct', 'posted', [
            ['product' => $this->goodsProduct],
        ]);

        // Unauthenticated requests diblokir
        $this->getJson(route('billing.candidates.index'))->assertStatus(401);
        $this->postJson(route('billing.invoices.store'), [])->assertStatus(401);

        // Mass-assignment & lifecycle fields injection ditolak 422
        $tamperedStore = $this->actingAs($this->bendahara)->postJson(route('billing.invoices.store'), [
            'branch_id'            => $this->branchA->id,
            'invoice_date'         => '2026-11-15',
            'status'               => 'issued',
            'invoice_number'       => 'Tla./KSC/999',
            'total_selling_amount' => '1.00',
            'sequence_key'         => 'hijack',
            'sequence_period'      => '2026-11',
            'sale_ids'             => [$bonA->id],
        ]);
        $tamperedStore->assertStatus(422)
            ->assertJsonValidationErrors(['status', 'invoice_number', 'total_selling_amount', 'sequence_key', 'sequence_period']);

        // Partial item selection / direct sale / cross-branch Bon ditolak
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.store'), [
            'branch_id'     => $this->branchA->id,
            'invoice_date'  => '2026-11-15',
            'sale_item_ids' => [$bonA->items->first()->id],
        ])->assertStatus(422)->assertJsonValidationErrors(['sale_item_ids']);

        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-15',
            'sale_ids'     => [$bonB->id],
        ])->assertStatus(422)->assertJsonPath('error_type', 'branch_mismatch');

        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-15',
            'sale_ids'     => [$directSale->id],
        ])->assertStatus(422)->assertJsonPath('error_type', 'stale_candidate');

        // Buat draft sah
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.store'), [
            'branch_id'    => $this->branchA->id,
            'invoice_date' => '2026-11-15',
            'sale_ids'     => [$bonA->id],
        ])->assertStatus(201);
        $invoice = Invoice::query()->latest('id')->firstOrFail();

        // Mengubah branch draft saat masih memuat Bon ditolak
        $this->actingAs($this->bendahara)->patchJson(route('billing.invoices.update', $invoice->id), [
            'branch_id' => $this->branchB->id,
        ])->assertStatus(422)->assertJsonPath('error_type', 'branch_mismatch');

        // Manipulasi sequence/field lengkap pada issuance ditolak 422
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.issue', $invoice->id), [
            'sequence_number'  => '001',
            'invoice_number'   => 'TLA/KSC/001',
            'formatted_number' => 'TLA/KSC/001',
            'document_year'    => 2027,
            'document_type'    => 'cover_letter',
            'sequence_key'     => 'nota',
            'sequence_period'  => '2026-11',
        ])->assertStatus(422)->assertJsonValidationErrors([
            'invoice_number',
            'formatted_number',
            'document_year',
            'document_type',
            'sequence_key',
            'sequence_period',
        ]);

        // Terbitkan resmi
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.issue', $invoice->id), [
            'sequence_number' => '001',
        ])
            ->assertStatus(200);

        // Invoice issued kebal terhadap seluruh mutasi HTTP & model deletion
        $this->actingAs($this->bendahara)->getJson(route('billing.invoices.edit', $invoice->id))
            ->assertStatus(409);
        $this->actingAs($this->bendahara)->patchJson(route('billing.invoices.update', $invoice->id), ['subject' => 'Ubah paksa'])
            ->assertStatus(409);
        $this->actingAs($this->bendahara)->deleteJson(route('billing.invoices.destroy', $invoice->id))
            ->assertStatus(409);
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.sales.store', $invoice->id), ['sale_ids' => [$bonB->id]])
            ->assertStatus(409);
        $this->actingAs($this->bendahara)->deleteJson(route('billing.invoices.sales.destroy', [$invoice->id, $bonA->id]))
            ->assertStatus(409);
        $this->actingAs($this->bendahara)->postJson(route('billing.invoices.issue', $invoice->id), [
            'sequence_number' => '009',
        ])
            ->assertStatus(409);

        $this->expectException(DomainException::class);
        $invoice->fresh()->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $itemsConfig
     */
    private function createSale(
        Branch $branch,
        WorkUnit $workUnit,
        string $saleNumber,
        string $date,
        string $type,
        string $status,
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
            'transaction_type'         => $type,
            'branch_id'                => $branch->id,
            'work_unit_id'             => $workUnit->id,
            'pic_name'                 => 'PIC Acceptance',
            'transaction_date'         => $date,
            'transaction_at'           => $date . ' 09:30:00',
            'status'                   => $status,
            'billing_status'           => 'unbilled',
            'total_selling_amount'     => $totalSelling,
            'total_cooperative_amount' => $totalCoop,
            'total_fee_amount'         => $totalFee,
            'created_by'               => $this->bendahara->id,
            'posted_by'                => $status === 'posted' ? $this->bendahara->id : null,
            'posted_at'                => $status === 'posted' ? now() : null,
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

