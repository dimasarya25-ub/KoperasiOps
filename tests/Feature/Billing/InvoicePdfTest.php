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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoicePdfTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;
    private Branch $branch;
    private WorkUnit $unitFrontliner;
    private WorkUnit $unitPmc1;
    private WorkUnit $unitPmc2;
    private Unit $unit;
    private Product $goodsProduct;
    private Product $serviceProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create(['name' => 'Bendahara PDF']);
        $this->branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);

        $this->unitFrontliner = WorkUnit::create(['branch_id' => $this->branch->id, 'name' => 'FRONTLINER', 'code' => 'FL', 'is_active' => true]);
        $this->unitPmc1 = WorkUnit::create(['branch_id' => $this->branch->id, 'name' => 'PMC 1', 'code' => 'PMC1', 'is_active' => true]);
        $this->unitPmc2 = WorkUnit::create(['branch_id' => $this->branch->id, 'name' => 'PMC 2', 'code' => 'PMC2', 'is_active' => true]);

        $category = Category::create(['name' => 'ATK']);
        $this->unit = Unit::create(['name' => 'Rim', 'symbol' => 'rim']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'ATK-HVS',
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

    public function test_unauthenticated_requests_to_pdf_endpoint_are_rejected(): void
    {
        $this->get(route('billing.invoices.pdf', 1))->assertRedirect(route('login'));
        $this->getJson(route('billing.invoices.pdf', 1))->assertStatus(401);
    }

    public function test_draft_and_cancelled_invoices_cannot_generate_pdf_and_show_page_hides_pdf_button(): void
    {
        $draft = Invoice::create([
            'branch_id'                => $this->branch->id,
            'branch_name_snapshot'     => $this->branch->name,
            'branch_code_snapshot'     => $this->branch->code,
            'invoice_date'             => '2026-11-28',
            'status'                   => 'draft',
            'total_selling_amount'     => '50000.00',
            'total_cooperative_amount' => '40000.00',
            'total_fee_amount'         => '10000.00',
            'created_by'               => $this->bendahara->id,
        ]);

        $cancelled = Invoice::create([
            'invoice_number'           => 'Tla./KSC/120',
            'branch_id'                => $this->branch->id,
            'branch_name_snapshot'     => $this->branch->name,
            'branch_code_snapshot'     => $this->branch->code,
            'invoice_date'             => '2026-11-20',
            'status'                   => 'cancelled',
            'total_selling_amount'     => '50000.00',
            'total_cooperative_amount' => '40000.00',
            'total_fee_amount'         => '10000.00',
            'created_by'               => $this->bendahara->id,
            'cancelled_by'             => $this->bendahara->id,
            'cancelled_at'             => now(),
            'cancellation_reason'      => 'Dibatalkan',
        ]);

        $this->actingAs($this->bendahara)->get(route('billing.invoices.show', $draft->id))
            ->assertOk()
            ->assertDontSee('Cetak PDF Nota Tagihan');

        $this->actingAs($this->bendahara)->get(route('billing.invoices.pdf', $draft->id))
            ->assertRedirect(route('billing.invoices.show', $draft->id))
            ->assertSessionHas('error');

        $this->actingAs($this->bendahara)->getJson(route('billing.invoices.pdf', $draft->id))
            ->assertStatus(409)
            ->assertJsonPath('error_type', 'state_conflict');

        $this->actingAs($this->bendahara)->get(route('billing.invoices.pdf', $cancelled->id))
            ->assertRedirect(route('billing.invoices.show', $cancelled->id))
            ->assertSessionHas('error');

        $this->actingAs($this->bendahara)->getJson(route('billing.invoices.pdf', $cancelled->id))
            ->assertStatus(409)
            ->assertJsonPath('error_type', 'state_conflict');
    }

    public function test_issued_multi_unit_invoice_generates_accurate_snapshot_pdf_without_mutating_data_or_sequence(): void
    {
        $sale1 = $this->createPostedSale('BON-202611-0001', $this->unitFrontliner, '2026-11-10', '80000.00', '60000.00', '20000.00');
        $saleItem1 = $this->createSaleItem($sale1, $this->goodsProduct, 2, '40000.00', '30000.00', '10000.00', '80000.00', '60000.00', '20000.00');

        $sale2 = $this->createPostedSale('BON-202611-0002', $this->unitPmc1, '2026-11-12', '50000.00', null, '5000.00');
        $saleItem2 = $this->createSaleItem($sale2, $this->serviceProduct, 1, '50000.00', null, '5000.00', '50000.00', null, '5000.00');

        $sale3 = $this->createPostedSale('BON-202611-0003', $this->unitPmc2, '2026-11-14', '252000.00', '217500.00', '34500.00');
        $saleItem3 = $this->createSaleItem($sale3, $this->goodsProduct, 1, '252000.00', '217500.00', '34500.00', '252000.00', '217500.00', '34500.00');

        $seq = DocumentNumberSequence::create([
            'sequence_key'     => 'shared_ksc_doc',
            'period'           => 'global',
            'current_sequence' => 127,
        ]);

        $invoice = Invoice::create([
            'invoice_number'           => 'Tla./KSC/127',
            'branch_id'                => $this->branch->id,
            'branch_name_snapshot'     => 'BNI KCU Tulungagung',
            'branch_code_snapshot'     => 'KCU-TA',
            'invoice_date'             => '2026-11-28',
            'period_start'             => '2026-11-01',
            'period_end'               => '2026-11-30',
            'subject'                  => 'Pemakaian ATK & Jasa',
            'status'                   => 'issued',
            'payment_status'           => 'unpaid',
            'total_selling_amount'     => '382000.00',
            'total_cooperative_amount' => '277500.00',
            'total_fee_amount'         => '59500.00',
            'created_by'               => $this->bendahara->id,
            'issued_by'                => $this->bendahara->id,
            'issued_at'                => now(),
        ]);

        InvoiceItem::create([
            'invoice_id'                 => $invoice->id,
            'sale_id'                    => $sale1->id,
            'sale_item_id'               => $saleItem1->id,
            'active_sale_item_id'        => $saleItem1->id,
            'work_unit_id'               => $this->unitFrontliner->id,
            'sale_number_snapshot'       => $sale1->sale_number,
            'transaction_date_snapshot'  => '2026-11-10',
            'work_unit_name_snapshot'    => 'FRONTLINER',
            'item_type'                  => 'goods',
            'item_name_snapshot'         => 'Kertas HVS A4 Snapshot',
            'item_code_snapshot'         => 'ATK-HVS',
            'unit_name_snapshot'         => 'Rim',
            'quantity'                   => 2,
            'selling_price'              => '40000.00',
            'cooperative_price'          => '30000.00',
            'fee_amount'                 => '10000.00',
            'subtotal_selling_price'     => '80000.00',
            'subtotal_cooperative_price' => '60000.00',
            'subtotal_fee'               => '20000.00',
        ]);

        InvoiceItem::create([
            'invoice_id'                 => $invoice->id,
            'sale_id'                    => $sale2->id,
            'sale_item_id'               => $saleItem2->id,
            'active_sale_item_id'        => $saleItem2->id,
            'work_unit_id'               => $this->unitPmc1->id,
            'sale_number_snapshot'       => $sale2->sale_number,
            'transaction_date_snapshot'  => '2026-11-12',
            'work_unit_name_snapshot'    => 'PMC 1',
            'item_type'                  => 'service',
            'item_name_snapshot'         => 'Jasa Fotocopy Snapshot',
            'item_code_snapshot'         => 'SRV-FC',
            'unit_name_snapshot'         => 'Rim',
            'quantity'                   => 1,
            'selling_price'              => '50000.00',
            'cooperative_price'          => null,
            'fee_amount'                 => '5000.00',
            'subtotal_selling_price'     => '50000.00',
            'subtotal_cooperative_price' => null,
            'subtotal_fee'               => '5000.00',
        ]);

        InvoiceItem::create([
            'invoice_id'                 => $invoice->id,
            'sale_id'                    => $sale3->id,
            'sale_item_id'               => $saleItem3->id,
            'active_sale_item_id'        => $saleItem3->id,
            'work_unit_id'               => $this->unitPmc2->id,
            'sale_number_snapshot'       => $sale3->sale_number,
            'transaction_date_snapshot'  => '2026-11-14',
            'work_unit_name_snapshot'    => 'PMC 2',
            'item_type'                  => 'goods',
            'item_name_snapshot'         => 'Kertas Kop Snapshot',
            'item_code_snapshot'         => 'ATK-KOP',
            'unit_name_snapshot'         => 'Dos',
            'quantity'                   => 1,
            'selling_price'              => '252000.00',
            'cooperative_price'          => '217500.00',
            'fee_amount'                 => '34500.00',
            'subtotal_selling_price'     => '252000.00',
            'subtotal_cooperative_price' => '217500.00',
            'subtotal_fee'               => '34500.00',
        ]);

        // Mutasi paksa pada sumber SaleItem/Product TIDAK boleh memengaruhi isi PDF (snapshot truth)
        DB::table('sale_items')->where('id', $saleItem1->id)->update([
            'item_name_snapshot' => 'NAMA BERUBAH DI BON',
            'selling_price'      => '999999.00',
        ]);
        $this->goodsProduct->update(['name' => 'PRODUK MASTER BERUBAH']);

        // Tombol PDF muncul pada detail issued invoice
        $this->actingAs($this->bendahara)->get(route('billing.invoices.show', $invoice->id))
            ->assertOk()
            ->assertSee('Cetak PDF Nota Tagihan')
            ->assertSee('Unduh PDF');

        // Generasi 1 (inline stream) & Generasi 2 (download attachment)
        $res1 = $this->actingAs($this->bendahara)->get(route('billing.invoices.pdf', $invoice->id));
        $res1->assertOk();
        $res1->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $res1->getContent());
        $this->assertStringContainsString('Nota-Tagihan-Tla.-KSC-127.pdf', (string) $res1->headers->get('content-disposition'));

        $res2 = $this->actingAs($this->bendahara)->get(route('billing.invoices.pdf', [$invoice->id, 'download' => 1]));
        $res2->assertOk();
        $this->assertStringContainsString('attachment', (string) $res2->headers->get('content-disposition'));

        $pdfBinary = (string) $res1->getContent();
        $pdfText = $this->extractTextFromPdfBinary($pdfBinary);

        // A4 Landscape dimensions in PDF points (~841.890 x 595.280)
        $this->assertMatchesRegularExpression('/841\.89\d*\s+595\.28\d*/', $pdfBinary);

        // Header, nomor nota, cabang, terbilang, unit kerja, dual pricing, Fee KOP & totals
        $this->assertStringContainsString('NOTA TAGIHAN', $pdfText);
        $this->assertStringContainsString('Tla./KSC/127', $pdfText);
        $this->assertStringContainsString('BNI KCU Tulungagung', $pdfText);
        $this->assertStringContainsString('Rp 382.000,00', $pdfText);
        $this->assertStringContainsString('Tiga Ratus Delapan Puluh Dua Ribu Rupiah', $pdfText);
        $this->assertStringContainsString('Kertas HVS A4 Snapshot', $pdfText);
        $this->assertStringContainsString('Jasa Fotocopy Snapshot', $pdfText);
        $this->assertStringContainsString('Kertas Kop Snapshot', $pdfText);
        $this->assertStringContainsString('FRONTLINER', $pdfText);
        $this->assertStringContainsString('PMC 1', $pdfText);
        $this->assertStringContainsString('PMC 2', $pdfText);
        $this->assertStringContainsString('40.000,00', $pdfText);
        $this->assertStringContainsString('30.000,00', $pdfText);
        $this->assertStringContainsString('20.000,00', $pdfText);
        $this->assertStringContainsString('277.500,00', $pdfText);
        $this->assertStringContainsString('59.500,00', $pdfText);
        $this->assertStringContainsString('—', $pdfText);
        $this->assertStringContainsString('KOPERASI PEGAWAI SWADHARMA BNI', $pdfText);

        // Snapshot tidak tertimpa perubahan sumber
        $this->assertStringNotContainsString('NAMA BERUBAH DI BON', $pdfText);
        $this->assertStringNotContainsString('PRODUK MASTER BERUBAH', $pdfText);

        // Data invoice & sequence counter tidak berubah sama sekali setelah generasi berulang
        $this->assertSame('issued', $invoice->fresh()->status);
        $this->assertSame('Tla./KSC/127', $invoice->fresh()->invoice_number);
        $this->assertSame(127, (int) $seq->fresh()->current_sequence);
    }

    public function test_long_multi_page_invoice_and_all_null_cooperative_total_render_cleanly(): void
    {
        // Catat tanpa sequence row sama sekali — membuktikan generasi PDF tidak bergantung sequence
        $invoice = Invoice::create([
            'invoice_number'           => 'Tla./KSC/129',
            'branch_id'                => $this->branch->id,
            'branch_name_snapshot'     => 'KCU Tulungagung',
            'branch_code_snapshot'     => 'KCU-TA',
            'invoice_date'             => '2026-11-29',
            'status'                   => 'issued',
            'payment_status'           => 'unpaid',
            'total_selling_amount'     => '350000.00',
            'total_cooperative_amount' => null,
            'total_fee_amount'         => '0.00',
            'created_by'               => $this->bendahara->id,
            'issued_by'                => $this->bendahara->id,
            'issued_at'                => now(),
        ]);

        // Buat 35 baris dari beberapa Bon & unit agar tabel melewati 1 halaman A4 Landscape
        for ($i = 1; $i <= 35; $i++) {
            $unit = $i % 3 === 0 ? $this->unitPmc2 : ($i % 2 === 0 ? $this->unitPmc1 : $this->unitFrontliner);
            $sale = $this->createPostedSale("BON-202611-01{$i}", $unit, '2026-11-29', '10000.00', null, '0.00');
            $saleItem = $this->createSaleItem($sale, $this->serviceProduct, 1, '10000.00', null, '0.00', '10000.00', null, '0.00');

            InvoiceItem::create([
                'invoice_id'                 => $invoice->id,
                'sale_id'                    => $sale->id,
                'sale_item_id'               => $saleItem->id,
                'work_unit_id'               => $unit->id,
                'sale_number_snapshot'       => $sale->sale_number,
                'transaction_date_snapshot'  => '2026-11-29',
                'work_unit_name_snapshot'    => $unit->name,
                'item_type'                  => 'service',
                'item_name_snapshot'         => "Item Layanan Panjang #{$i}",
                'item_code_snapshot'         => "SRV-{$i}",
                'unit_name_snapshot'         => 'Pcs',
                'quantity'                   => 1,
                'selling_price'              => '10000.00',
                'cooperative_price'          => null,
                'fee_amount'                 => '0.00',
                'subtotal_selling_price'     => '10000.00',
                'subtotal_cooperative_price' => null,
                'subtotal_fee'               => '0.00',
            ]);
        }

        $res = $this->actingAs($this->bendahara)->get(route('billing.invoices.pdf', $invoice->id));
        $res->assertOk();

        $pdfBinary = (string) $res->getContent();
        $pdfText = $this->extractTextFromPdfBinary($pdfBinary);

        // Pastikan PDF memiliki lebih dari 1 halaman
        preg_match_all('/\/Type\s*\/Page\b/', $pdfBinary, $pageMatches);
        $this->assertGreaterThan(1, count($pageMatches[0]));

        // Baris awal sampai baris akhir & total tetap terbaca utuh tanpa hilang baris
        $this->assertStringContainsString('Item Layanan Panjang #1', $pdfText);
        $this->assertStringContainsString('Item Layanan Panjang #35', $pdfText);
        $this->assertStringContainsString('Rp 350.000,00', $pdfText);
        $this->assertStringContainsString('Tiga Ratus Lima Puluh Ribu Rupiah', $pdfText);
        $this->assertStringContainsString('—', $pdfText);
    }

    public function test_tbd07_formatted_invoice_pdf_uses_saved_number_without_altering_registry_or_sequences(): void
    {
        $registryBefore = DocumentNumberRegistry::count();

        $invoice = Invoice::create([
            'invoice_number'           => 'TLA/KSC/005',
            'document_year'            => 2027,
            'branch_id'                => $this->branch->id,
            'branch_name_snapshot'     => 'KCU Tulungagung',
            'branch_code_snapshot'     => 'KCU-TA',
            'invoice_date'             => '2027-01-15',
            'status'                   => 'issued',
            'payment_status'           => 'unpaid',
            'total_selling_amount'     => '75000.00',
            'total_cooperative_amount' => '60000.00',
            'total_fee_amount'         => '15000.00',
            'created_by'               => $this->bendahara->id,
            'issued_by'                => $this->bendahara->id,
            'issued_at'                => now(),
        ]);

        $sale = $this->createPostedSale('BON-202701-0001', $this->unitFrontliner, '2027-01-10', '75000.00', '60000.00', '15000.00');
        $saleItem = $this->createSaleItem($sale, $this->goodsProduct, 1, '75000.00', '60000.00', '15000.00', '75000.00', '60000.00', '15000.00');

        InvoiceItem::create([
            'invoice_id'                 => $invoice->id,
            'sale_id'                    => $sale->id,
            'sale_item_id'               => $saleItem->id,
            'active_sale_item_id'        => $saleItem->id,
            'work_unit_id'               => $this->unitFrontliner->id,
            'sale_number_snapshot'       => $sale->sale_number,
            'transaction_date_snapshot'  => '2027-01-10',
            'work_unit_name_snapshot'    => 'FRONTLINER',
            'item_type'                  => 'goods',
            'item_name_snapshot'         => 'Kertas HVS A4',
            'unit_name_snapshot'         => 'Rim',
            'quantity'                   => 1,
            'selling_price'              => '75000.00',
            'cooperative_price'          => '60000.00',
            'fee_amount'                 => '15000.00',
            'subtotal_selling_price'     => '75000.00',
            'subtotal_cooperative_price' => '60000.00',
            'subtotal_fee'               => '15000.00',
        ]);

        DocumentNumberRegistry::create([
            'document_year'    => 2027,
            'sequence_number'  => 5,
            'formatted_number' => 'TLA/KSC/005',
            'document_type'    => 'invoice',
            'invoice_id'       => $invoice->id,
            'source_type'      => 'application_invoice',
            'issued_by'        => $this->bendahara->id,
            'issued_at'        => now(),
        ]);

        $resPreview = $this->actingAs($this->bendahara)->get(route('billing.invoices.pdf', $invoice->id));
        $resPreview->assertOk();
        $this->assertStringContainsString('Nota-Tagihan-TLA-KSC-005.pdf', (string) $resPreview->headers->get('content-disposition'));

        $resDownload = $this->actingAs($this->bendahara)->get(route('billing.invoices.pdf', [$invoice->id, 'download' => 1]));
        $resDownload->assertOk();
        $this->assertStringContainsString('attachment', (string) $resDownload->headers->get('content-disposition'));

        $pdfText = $this->extractTextFromPdfBinary((string) $resPreview->getContent());
        $this->assertStringContainsString('TLA/KSC/005', $pdfText);
        $this->assertStringContainsString('Rp 75.000,00', $pdfText);

        // Tidak ada pertambahan baris registry maupun perubahan status/nomor setelah preview & download ulang
        $this->assertSame($registryBefore + 1, DocumentNumberRegistry::count());
        $this->assertSame(0, DocumentNumberSequence::count());
        $this->assertSame('issued', $invoice->fresh()->status);
        $this->assertSame('TLA/KSC/005', $invoice->fresh()->invoice_number);
    }

    private function createPostedSale(
        string $saleNumber,
        WorkUnit $workUnit,
        string $date,
        string $totalSelling,
        ?string $totalCoop,
        string $totalFee
    ): Sale {
        return Sale::create([
            'sale_number'              => $saleNumber,
            'transaction_type'         => 'bon',
            'branch_id'                => $this->branch->id,
            'work_unit_id'             => $workUnit->id,
            'pic_name'                 => 'PIC PDF',
            'transaction_date'         => $date,
            'transaction_at'           => $date . ' 09:00:00',
            'status'                   => 'posted',
            'billing_status'           => 'billed',
            'total_selling_amount'     => $totalSelling,
            'total_cooperative_amount' => $totalCoop,
            'total_fee_amount'         => $totalFee,
            'created_by'               => $this->bendahara->id,
            'posted_by'                => $this->bendahara->id,
            'posted_at'                => now(),
        ]);
    }

    private function createSaleItem(
        Sale $sale,
        Product $product,
        int $qty,
        string $sellingPrice,
        ?string $coopPrice,
        string $fee,
        string $subSelling,
        ?string $subCoop,
        string $subFee
    ): SaleItem {
        return SaleItem::create([
            'sale_id'                    => $sale->id,
            'product_id'                 => $product->id,
            'unit_id'                    => $this->unit->id,
            'item_type'                  => $product->type,
            'item_name_snapshot'         => $product->name,
            'item_code_snapshot'         => $product->code,
            'unit_name_snapshot'         => $this->unit->name,
            'quantity'                   => $qty,
            'selling_price'              => $sellingPrice,
            'cooperative_price'          => $coopPrice,
            'fee_amount'                 => $fee,
            'subtotal_selling_price'     => $subSelling,
            'subtotal_cooperative_price' => $subCoop,
            'subtotal_fee'               => $subFee,
            'billing_status'             => 'billed',
        ]);
    }

    /**
     * Mengekstrak teks terbaca dari seluruh FlateDecode PDF streams (termasuk UTF-16BE DomPDF).
     */
    private function extractTextFromPdfBinary(string $pdfBinary): string
    {
        $collected = '';

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdfBinary, $matches)) {
            foreach ($matches[1] as $rawStream) {
                $decoded = @gzuncompress($rawStream);
                $chunk = $decoded !== false ? $decoded : $rawStream;

                if (!str_contains($chunk, 'BT')) {
                    continue;
                }

                // Ekstrak seluruh string literal PDF "(...)" di dalam content stream BT..ET
                if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)/s', $chunk, $parenMatches)) {
                    foreach ($parenMatches[1] as $rawText) {
                        $unescaped = strtr($rawText, [
                            '\\('  => '(',
                            '\\)'  => ')',
                            '\\\\' => '\\',
                            '\\r'  => "\r",
                            '\\n'  => "\n",
                            '\\t'  => "\t",
                        ]);

                        if (str_contains($unescaped, "\x00")) {
                            if (strlen($unescaped) % 2 === 1) {
                                $unescaped .= "\x00";
                            }
                            $utf8 = @mb_convert_encoding($unescaped, 'UTF-8', 'UTF-16BE');
                            $collected .= ' ' . (is_string($utf8) ? $utf8 : str_replace("\x00", '', $unescaped));
                        } else {
                            $collected .= ' ' . $unescaped;
                        }
                    }
                }
            }
        }

        return preg_replace('/\s+/', ' ', $collected) ?? $collected;
    }
}
