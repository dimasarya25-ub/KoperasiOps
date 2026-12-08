<?php

namespace Tests\Feature\Ui;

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
use App\Services\InvoiceIssuanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Uix5BillingUiTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create([
            'name'  => 'Bendahara UIX5',
            'email' => 'bendahara.uix5@koperasiops.local',
        ]);
    }

    public function test_billing_invoices_index_renders_empty_filtered_and_status_specific_actions(): void
    {
        // 1. Empty state
        $this->actingAs($this->bendahara)->get(route('billing.invoices.index'))
            ->assertOk()
            ->assertSee('data-empty-state="empty"', false)
            ->assertSee('Belum ada invoice tercatat');

        // 2. Filtered state
        $this->actingAs($this->bendahara)->get(route('billing.invoices.index', ['q' => 'TLA/KSC/999']))
            ->assertOk()
            ->assertSee('data-empty-state="filtered"', false)
            ->assertSee('Tidak ada invoice yang sesuai filter')
            ->assertSee('Reset Filter');

        // 3. Seed draft, issued, and cancelled invoices
        $branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $unit = WorkUnit::create(['branch_id' => $branch->id, 'name' => 'Frontliner', 'code' => 'FL-01', 'is_active' => true]);
        $category = Category::create(['name' => 'ATK']);
        $uom = Unit::create(['name' => 'Rim', 'symbol' => 'rim']);
        $product = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $uom->id,
            'code'        => 'ATK-01',
            'name'        => 'Kertas HVS A4',
            'type'        => 'goods',
            'min_stock'   => 1,
            'is_active'   => true,
        ]);

        $bonDraft = $this->createPostedBon($branch, $unit, 'BON-UIX5-01', '2026-11-10', $product);
        $bonIssued = $this->createPostedBon($branch, $unit, 'BON-UIX5-02', '2026-11-11', $product);

        $draftService = app(InvoiceDraftService::class);
        $issuanceService = app(InvoiceIssuanceService::class);

        $draftInvoice = $draftService->createDraft([
            'branch_id'    => $branch->id,
            'invoice_date' => '2026-11-20',
            'subject'      => 'Tagihan Draft UIX5',
            'sale_ids'     => [$bonDraft->id],
        ], $this->bendahara);

        $issuedDraft = $draftService->createDraft([
            'branch_id'    => $branch->id,
            'invoice_date' => '2026-11-21',
            'subject'      => 'Tagihan Issued UIX5',
            'sale_ids'     => [$bonIssued->id],
        ], $this->bendahara);
        $issuedInvoice = $issuanceService->issueInvoice($issuedDraft->id, ['sequence_number' => '007'], $this->bendahara);

        $cancelledInvoice = Invoice::create([
            'invoice_number'           => 'TLA/KSC/008',
            'document_year'            => 2026,
            'branch_id'                => $branch->id,
            'branch_name_snapshot'     => $branch->name,
            'branch_code_snapshot'     => $branch->code,
            'invoice_date'             => '2026-11-22',
            'subject'                  => 'Tagihan Batal UIX5',
            'status'                   => 'cancelled',
            'total_selling_amount'     => '50000.00',
            'total_cooperative_amount' => null,
            'total_fee_amount'         => '0.00',
            'created_by'               => $this->bendahara->id,
            'cancelled_by'             => $this->bendahara->id,
            'cancelled_at'             => now(),
            'cancellation_reason'      => 'Dibatalkan UIX5',
        ]);

        $res = $this->actingAs($this->bendahara)->get(route('billing.invoices.index'));
        $res->assertOk()
            ->assertSee('Draft #' . $draftInvoice->id)
            ->assertSee($issuedInvoice->invoice_number)
            ->assertSee($cancelledInvoice->invoice_number)
            ->assertSee('1 Bon')
            ->assertSee('Frontliner')
            ->assertSee(route('billing.invoices.edit', $draftInvoice->id), false)
            ->assertDontSee(route('billing.invoices.edit', $issuedInvoice->id), false)
            ->assertDontSee(route('billing.invoices.edit', $cancelledInvoice->id), false)
            ->assertSee(route('billing.invoices.pdf', $issuedInvoice->id), false)
            ->assertDontSee(route('billing.invoices.pdf', $draftInvoice->id), false)
            ->assertDontSee(route('billing.invoices.pdf', $cancelledInvoice->id), false);
    }

    public function test_billing_candidates_and_create_handle_empty_and_prerequisite_states(): void
    {
        // 1. Create page tanpa cabang aktif -> prerequisite empty state
        $this->actingAs($this->bendahara)->get(route('billing.invoices.create'))
            ->assertOk()
            ->assertSee('data-empty-state="prerequisite"', false)
            ->assertSee('Cabang BNI Aktif Belum Tersedia')
            ->assertDontSee('Simpan Draft Invoice');

        // 2. Candidates empty vs filtered
        $this->actingAs($this->bendahara)->get(route('billing.candidates.index'))
            ->assertOk()
            ->assertSee('data-empty-state="empty"', false)
            ->assertSee('Belum ada Bon yang siap ditagihkan');

        $this->actingAs($this->bendahara)->get(route('billing.candidates.index', ['q' => 'BON-NOPE']))
            ->assertOk()
            ->assertSee('data-empty-state="filtered"', false)
            ->assertSee('Tidak ada kandidat Bon yang cocok');
    }

    public function test_billing_show_and_edit_fix_status_badges_preserve_null_and_explain_issuance_consequences(): void
    {
        $branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $unit = WorkUnit::create(['branch_id' => $branch->id, 'name' => 'Operasional', 'code' => 'OPS-01', 'is_active' => true]);
        $category = Category::create(['name' => 'Jasa']);
        $uom = Unit::create(['name' => 'Paket', 'symbol' => 'pkt']);
        $product = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $uom->id,
            'code'        => 'SRV-01',
            'name'        => 'Jasa Penjilidan',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);

        $bon = $this->createPostedBon($branch, $unit, 'BON-UIX5-NULL', '2026-11-12', $product, cooperativePrice: null);

        $draft = app(InvoiceDraftService::class)->createDraft([
            'branch_id'    => $branch->id,
            'invoice_date' => '2026-11-25',
            'subject'      => 'Uji Null & Issuance',
            'sale_ids'     => [$bon->id],
        ], $this->bendahara);

        // Edit page merender badge Draft (bukan '—') & preserve NULL
        $this->actingAs($this->bendahara)->get(route('billing.invoices.edit', $draft->id))
            ->assertOk()
            ->assertSee('Draft Only')
            ->assertSee('Status Saat Ini:')
            ->assertSee('bg-amber-50 text-amber-800 border-amber-200', false)
            ->assertSee('Draft')
            ->assertSee('data-billing-detach-bon', false);

        // Show page Draft merender konsekuensi penerbitan lengkap
        $this->actingAs($this->bendahara)->get(route('billing.invoices.show', $draft->id))
            ->assertOk()
            ->assertSee('Status Draft — Nomor Dokumen Belum Diterbitkan')
            ->assertSee('Konsekuensi Penerbitan Invoice:')
            ->assertSee('Seluruh Bon terkait diklaim aktif agar tidak terjadi penagihan ganda.')
            ->assertSee('Draft tidak lagi dapat diedit seperti sebelumnya.')
            ->assertSee('id="issue-number-preview"', false)
            ->assertSee('TLA/KSC/');

        // Issuance -> Issued view menampilkan Terbit (Issued), tahun dokumen, tombol PDF, tanpa tombol Edit/Hapus/Payment
        $issued = app(InvoiceIssuanceService::class)->issueInvoice($draft->id, ['sequence_number' => '012'], $this->bendahara);

        $this->actingAs($this->bendahara)->get(route('billing.invoices.show', $issued->id))
            ->assertOk()
            ->assertSee('TLA/KSC/012')
            ->assertSee('Terbit (Issued)')
            ->assertSee('Tahun Dokumen (TBD-07)')
            ->assertSee('2026')
            ->assertSee('Cetak PDF Nota Tagihan')
            ->assertSee('Unduh PDF')
            ->assertDontSee('Edit Draft &amp; Bon', false)
            ->assertDontSee('Terbitkan Invoice')
            ->assertDontSee('Hapus Draft');
    }

    public function test_billing_js_has_no_native_confirm_or_alert_and_uses_koperasi_confirm(): void
    {
        $billingJs = file_get_contents(resource_path('js/billing/billing-ui.js'));

        $this->assertNotFalse($billingJs);
        $this->assertDoesNotMatchRegularExpression('/\b(window\.)?(confirm|alert)\s*\(/', $billingJs);
        $this->assertStringContainsString('KoperasiConfirm.open', $billingJs);
        $this->assertStringContainsString('data-billing-detach-bon', $billingJs);
    }

    private function createPostedBon(
        Branch $branch,
        WorkUnit $workUnit,
        string $saleNumber,
        string $date,
        Product $product,
        ?string $cooperativePrice = '40000.00'
    ): Sale {
        $fee = $cooperativePrice === null ? '0.00' : '10000.00';

        $sale = Sale::create([
            'transaction_type'         => 'bon',
            'sale_number'              => $saleNumber,
            'transaction_date'         => $date,
            'transaction_at'           => "{$date} 10:00:00",
            'branch_id'                => $branch->id,
            'work_unit_id'             => $workUnit->id,
            'pic_name'                 => 'PIC UIX5',
            'status'                   => 'posted',
            'billing_status'           => 'unbilled',
            'total_selling_amount'     => '50000.00',
            'total_cooperative_amount' => $cooperativePrice,
            'total_fee_amount'         => $fee,
            'created_by'               => $this->bendahara->id,
            'posted_by'                => $this->bendahara->id,
            'posted_at'                => now(),
        ]);

        SaleItem::create([
            'sale_id'                    => $sale->id,
            'product_id'                 => $product->id,
            'unit_id'                    => $product->unit_id,
            'item_type'                  => $product->type,
            'item_name_snapshot'         => $product->name,
            'item_code_snapshot'         => $product->code,
            'unit_name_snapshot'         => 'Pcs',
            'quantity'                   => 1,
            'selling_price'              => '50000.00',
            'cooperative_price'          => $cooperativePrice,
            'fee_amount'                 => $fee,
            'subtotal_selling_price'     => '50000.00',
            'subtotal_cooperative_price' => $cooperativePrice,
            'subtotal_fee'               => $fee,
            'billing_status'             => 'unbilled',
        ]);

        return $sale;
    }
}
