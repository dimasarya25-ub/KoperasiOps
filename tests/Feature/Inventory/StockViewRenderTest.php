<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockMutationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockViewRenderTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;
    protected Category $category;
    protected Unit $unit;
    protected Supplier $supplier;
    protected Product $productA;
    protected Product $productB;
    protected Product $inactiveProduct;
    protected Product $serviceProduct;
    protected StockMutationService $mutationService;
    protected StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create(['name' => 'Bendahara Koperasi']);
        $this->category = Category::create(['name' => 'Pangan & Sembako']);
        $this->unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        $this->supplier = Supplier::create([
            'name'      => 'PT Pangan Mandiri',
            'is_active' => true,
        ]);

        $this->productA = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'BRG-P01',
            'name'        => 'Beras Super 5kg',
            'type'        => 'goods',
            'is_active'   => true,
            'min_stock'   => 10,
        ]);

        $this->productB = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'BRG-P02',
            'name'        => 'Gula Pasir 1kg',
            'type'        => 'goods',
            'is_active'   => true,
            'min_stock'   => 5,
        ]);

        $this->inactiveProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'BRG-NONAKTIF',
            'name'        => 'Minyak Goreng Beku',
            'type'        => 'goods',
            'is_active'   => false,
            'min_stock'   => 5,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'JSA-001',
            'name'        => 'Layanan Packaging Box',
            'type'        => 'service',
            'is_active'   => true,
            'min_stock'   => null,
        ]);

        $this->mutationService = app(StockMutationService::class);
        $this->stockService = app(StockService::class);
    }

    /**
     * Uji Halaman Stock Overview: Menampilkan daftar barang, saldo terkini, metrik, dan tombol aksi.
     */
    public function test_stock_overview_page_renders_successfully_with_metrics_and_actions(): void
    {
        // Beri saldo awal pada productA
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productA->id,
            'mutation_type'  => 'initial_stock',
            'direction'      => 'in',
            'quantity'       => 25,
            'transaction_at' => now(),
        ], $this->bendahara);

        $response = $this->actingAs($this->bendahara)->get(route('inventory.overview'));

        $response->assertStatus(200);
        $response->assertSee('Stock Overview');
        $response->assertSee('Beras Super 5kg');
        $response->assertSee('Gula Pasir 1kg');
        $response->assertSee('Saldo Awal');
        $response->assertSee('Barang Masuk (In)');
        $response->assertSee('Barang Keluar (Out)');
        $response->assertSee('Opname Fisik');
        $response->assertSee('Kartu Stok');
        $response->assertSee('Total Barang Fisik');
        $response->assertSee('Stok Aman');
        $response->assertSee('Stok Habis');
    }

    /**
     * Uji Halaman Stock Overview: Filter status stok dan pencarian.
     */
    public function test_stock_overview_filter_by_status_and_search(): void
    {
        // productA saldo 25 (> min_stock 10) -> AMAN
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productA->id,
            'mutation_type'  => 'initial_stock',
            'direction'      => 'in',
            'quantity'       => 25,
            'transaction_at' => now(),
        ], $this->bendahara);

        // productB saldo 0 (<= 0) -> HABIS

        // Filter status=habis
        $responseHabis = $this->actingAs($this->bendahara)->get(route('inventory.overview', ['status' => 'habis']));
        $responseHabis->assertStatus(200);
        $responseHabis->assertSee('Gula Pasir 1kg');
        $responseHabis->assertDontSee('Beras Super 5kg');

        // Pencarian q=Beras
        $responseSearch = $this->actingAs($this->bendahara)->get(route('inventory.overview', ['q' => 'Beras']));
        $responseSearch->assertStatus(200);
        $responseSearch->assertSee('Beras Super 5kg');
        $responseSearch->assertDontSee('Gula Pasir 1kg');
    }

    /**
     * Uji Halaman Initial Stock: Hanya menampilkan produk yang belum pernah memiliki riwayat saldo awal.
     */
    public function test_initial_stock_page_only_lists_products_without_initial_stock(): void
    {
        // Beri saldo awal pada productA
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productA->id,
            'mutation_type'  => 'initial_stock',
            'direction'      => 'in',
            'quantity'       => 15,
            'transaction_at' => now(),
        ], $this->bendahara);

        $response = $this->actingAs($this->bendahara)->get(route('inventory.initial-stock.create'));

        $response->assertStatus(200);
        $response->assertSee('Inisialisasi Saldo Awal');
        $response->assertSee('Gula Pasir 1kg'); // Belum ada initial stock -> harus ada
        $response->assertDontSee('Beras Super 5kg'); // Sudah punya initial stock -> dilarang ada
    }

    /**
     * Uji Halaman Stock In: Menampilkan form pembelian tunggal dan opsi batch purchase.
     */
    public function test_stock_in_page_renders_with_suppliers_and_products(): void
    {
        $response = $this->actingAs($this->bendahara)->get(route('inventory.in.create'));

        $response->assertStatus(200);
        $response->assertSee('Penerimaan Barang Masuk (Stock In)');
        $response->assertSee('Pembelian Tunggal');
        $response->assertSee('Faktur Multi-Barang (Batch)');
        $response->assertSee('PT Pangan Mandiri');
        $response->assertSee('Beras Super 5kg');
        $response->assertSee('Gula Pasir 1kg');
        $response->assertSee('No. Referensi / Surat Jalan / Faktur');
    }

    /**
     * Uji Halaman Stock Out: Menampilkan form pengeluaran barang fisik aktif dan menolak non-aktif/service.
     */
    public function test_stock_out_page_renders_with_eligible_goods_and_mutation_types(): void
    {
        $response = $this->actingAs($this->bendahara)->get(route('inventory.out.create'));

        $response->assertStatus(200);
        $response->assertSee('Pengeluaran Barang Non-Penjualan');
        $response->assertSee('Pemakaian Internal (internal_use)');
        $response->assertSee('Pemberian / Donasi (donation)');
        $response->assertSee('Beras Super 5kg');
        $response->assertSee('Gula Pasir 1kg');
        // Produk non-aktif dan layanan service tidak boleh muncul dalam dropdown
        $response->assertDontSee('Minyak Goreng Beku');
        $response->assertDontSee('Layanan Packaging Box');
    }

    /**
     * Uji Halaman Stock Adjustment: Menampilkan form opname dan endpoint live preview delta.
     */
    public function test_stock_adjustment_page_renders_and_supports_ajax_preview(): void
    {
        // Beri saldo awal 30 pada productA
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productA->id,
            'mutation_type'  => 'initial_stock',
            'direction'      => 'in',
            'quantity'       => 30,
            'transaction_at' => '2026-11-20 08:00:00',
        ], $this->bendahara);

        // 1. Render halaman HTML form
        $response = $this->actingAs($this->bendahara)->get(route('inventory.adjustment.create'));
        $response->assertStatus(200);
        $response->assertSee('Penyesuaian Stok (Opname Fisik)');
        $response->assertSee('Beras Super 5kg');
        $response->assertDontSee('Minyak Goreng Beku');
        $response->assertDontSee('Layanan Packaging Box');

        // 2. Request AJAX Preview: Fisik 35 (Delta +5, IN)
        $resPreviewIn = $this->actingAs($this->bendahara)->getJson(route('inventory.adjustment.create', [
            'product_id'        => $this->productA->id,
            'opname_at'         => '2026-11-20 10:00:00',
            'physical_quantity' => 35,
        ]));

        $resPreviewIn->assertStatus(200);
        $resPreviewIn->assertJson([
            'book_balance'      => 30,
            'physical_quantity' => 35,
            'delta'             => 5,
            'direction'         => 'in',
            'is_noop'           => false,
        ]);

        // 3. Request AJAX Preview: Fisik 22 (Delta -8, OUT)
        $resPreviewOut = $this->actingAs($this->bendahara)->getJson(route('inventory.adjustment.create', [
            'product_id'        => $this->productA->id,
            'opname_at'         => '2026-11-20 10:00:00',
            'physical_quantity' => 22,
        ]));

        $resPreviewOut->assertStatus(200);
        $resPreviewOut->assertJson([
            'book_balance'      => 30,
            'physical_quantity' => 22,
            'delta'             => -8,
            'direction'         => 'out',
            'is_noop'           => false,
        ]);

        // 4. Request AJAX Preview: Fisik 30 (Delta 0, NO-OP)
        $resPreviewNoop = $this->actingAs($this->bendahara)->getJson(route('inventory.adjustment.create', [
            'product_id'        => $this->productA->id,
            'opname_at'         => '2026-11-20 10:00:00',
            'physical_quantity' => 30,
        ]));

        $resPreviewNoop->assertStatus(200);
        $resPreviewNoop->assertJson([
            'book_balance'      => 30,
            'physical_quantity' => 30,
            'delta'             => 0,
            'direction'         => 'none',
            'is_noop'           => true,
        ]);
    }

    /**
     * Uji Halaman History Index: Menampilkan riwayat transaksi, badge, filter, dan pagination.
     */
    public function test_stock_history_index_renders_with_filters_and_badges(): void
    {
        $m1 = $this->mutationService->postSingleMutation([
            'product_id'       => $this->productA->id,
            'mutation_type'    => 'purchase',
            'supplier_id'      => $this->supplier->id,
            'direction'        => 'in',
            'quantity'         => 45,
            'reference_number' => 'SJ-1001',
            'transaction_at'   => now()->subDays(2),
        ], $this->bendahara);

        $response = $this->actingAs($this->bendahara)->get(route('inventory.history.index'));

        $response->assertStatus(200);
        $response->assertSee('Riwayat Mutasi Persediaan');
        $response->assertSee('Beras Super 5kg');
        $response->assertSee('Pembelian');
        $response->assertSee('+45');
        $response->assertSee('SJ-1001');
        $response->assertSee('PT Pangan Mandiri');
        $response->assertSee('POSTED');
    }

    /**
     * Uji Halaman History Show & Reversal Modal:
     * - Menampilkan detail mutasi lengkap
     * - Menampilkan modal konfirmasi reversal untuk transaksi posted
     * - Menampilkan jejak contra-entry untuk transaksi reversed
     */
    public function test_stock_history_show_and_reversal_modal_workflow(): void
    {
        // 1. Transaksi Posted normal
        $purchase = $this->mutationService->postSingleMutation([
            'product_id'       => $this->productA->id,
            'supplier_id'      => $this->supplier->id,
            'mutation_type'    => 'purchase',
            'direction'        => 'in',
            'quantity'         => 50,
            'reference_number' => 'FAKTUR-200',
            'transaction_at'   => now()->subDay(),
        ], $this->bendahara);

        $resShow = $this->actingAs($this->bendahara)->get(route('inventory.history.show', $purchase));
        $resShow->assertStatus(200);
        $resShow->assertSee('Mutasi #' . $purchase->id);
        $resShow->assertSee('POSTED');
        $resShow->assertSee('FAKTUR-200');
        $resShow->assertSee('Batalkan Transaksi (Reversal)');
        $resShow->assertSee('Konfirmasi Reversal Transaksi #' . $purchase->id);

        // 2. Lakukan reversal
        $reversalContra = $this->mutationService->reverseTransaction($purchase->id, 'Faktur keliru dari vendor', $this->bendahara);

        // Cek halaman transaksi asal (sekarang reversed)
        $resReversed = $this->actingAs($this->bendahara)->get(route('inventory.history.show', $purchase));
        $resReversed->assertStatus(200);
        $resReversed->assertSee('REVERSED');
        $resReversed->assertSee('Transaksi Ini Telah Dibatalkan (Reversed)');
        $resReversed->assertSee('Mutasi #' . $reversalContra->id);
        $resReversed->assertDontSee('Batalkan Transaksi (Reversal)'); // Tombol reversal tidak ditampilkan lagi

        // Cek halaman contra-entry
        $resContra = $this->actingAs($this->bendahara)->get(route('inventory.history.show', $reversalContra));
        $resContra->assertStatus(200);
        $resContra->assertSee('Transaksi Pembalik (Contra-Entry)');
        $resContra->assertSee('Mutasi #' . $purchase->id);
        $resContra->assertSee('tidak dapat dibalik ulang');
    }

    /**
     * Uji Halaman Kartu Stok (Stock Card):
     * - Menampilkan KPI Saldo Saat Ini, Total Masuk, Total Keluar, Jumlah Entri Ledger
     * - Menampilkan urutan kronologis ledger dengan running balance
     */
    public function test_stock_card_renders_chronological_running_balance_and_kpi(): void
    {
        // Mutasi 1: Saldo awal 40 pada 08:00
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productA->id,
            'mutation_type'  => 'initial_stock',
            'direction'      => 'in',
            'quantity'       => 40,
            'transaction_at' => '2026-11-20 08:00:00',
        ], $this->bendahara);

        // Mutasi 2: Pembelian 20 pada 09:00
        $this->mutationService->postSingleMutation([
            'product_id'       => $this->productA->id,
            'mutation_type'    => 'purchase',
            'supplier_id'      => $this->supplier->id,
            'direction'        => 'in',
            'quantity'         => 20,
            'reference_number' => 'PO-301',
            'transaction_at'   => '2026-11-20 09:00:00',
        ], $this->bendahara);

        // Mutasi 3: Pemakaian kantor 15 pada 10:00
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productA->id,
            'mutation_type'  => 'internal_use',
            'direction'      => 'out',
            'quantity'       => 15,
            'reason'         => 'Kebutuhan dapur rapat',
            'transaction_at' => '2026-11-20 10:00:00',
        ], $this->bendahara);

        // Render Kartu Stok
        $response = $this->actingAs($this->bendahara)->get(route('inventory.card', $this->productA));

        $response->assertStatus(200);
        $response->assertSee('Kartu Stok: Beras Super 5kg');
        $response->assertSee('Saldo Saat Ini:');
        $response->assertSee('Saldo Akhir Saat Ini');
        $response->assertSee('Total Masuk (IN)');
        $response->assertSee('+60'); // 40 + 20
        $response->assertSee('Total Keluar (OUT)');
        $response->assertSee('-15');
        $response->assertSee('Integritas Ledger Deterministik');
        $response->assertSee('PO-301');
        $response->assertSee('Kebutuhan dapur rapat');
    }
}

