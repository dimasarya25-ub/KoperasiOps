<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMutation;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockMutationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Integration Test Komprehensif Milestone 3.5:
 * Menguji integrasi end-to-end seluruh alur modular persediaan KoperasiOps (Skenario A - E)
 * mencakup konsistensi ledger, atomisitas batch, kalkulasi delta opname fisik, reversal contra-entry,
 * dan deterministic chronological running balance.
 */
class StockIntegrationAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;
    protected Category $category;
    protected Unit $unitPcs;
    protected Supplier $supplier;
    protected Product $productA;
    protected Product $productB;
    protected Product $productC;
    protected Product $serviceProduct;
    protected StockService $stockService;
    protected StockMutationService $mutationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create(['name' => 'Bendahara Koperasi BNI']);
        $this->category = Category::create(['name' => 'Kategori Pangan & Sembako']);
        $this->unitPcs = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        $this->supplier = Supplier::create([
            'name'      => 'PT Distributor Sembako Mandiri',
            'is_active' => true,
        ]);

        $this->productA = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitPcs->id,
            'code'        => 'BRG-001',
            'name'        => 'Beras Premium 5kg',
            'type'        => 'goods',
            'is_active'   => true,
            'min_stock'   => 10,
        ]);

        $this->productB = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitPcs->id,
            'code'        => 'BRG-002',
            'name'        => 'Minyak Goreng 2L',
            'type'        => 'goods',
            'is_active'   => true,
            'min_stock'   => 5,
        ]);

        $this->productC = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitPcs->id,
            'code'        => 'BRG-003',
            'name'        => 'Gula Kristal 1kg',
            'type'        => 'goods',
            'is_active'   => true,
            'min_stock'   => 8,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitPcs->id,
            'code'        => 'SRV-001',
            'name'        => 'Jasa Packaging & Kirim',
            'type'        => 'service',
            'is_active'   => true,
            'min_stock'   => null,
        ]);

        $this->stockService = app(StockService::class);
        $this->mutationService = app(StockMutationService::class);
    }

    /**
     * Skenario A — Alur Stok Normal Siklus Hidup Barang Persediaan:
     * 1. Inisialisasi Saldo Awal (Initial Stock).
     * 2. Pembelian Barang Masuk (Stock In Single).
     * 3. Pengeluaran Non-Penjualan (Stock Out Internal Use).
     * 4. Penyesuaian Fisik Opname (Stock Adjustment).
     * 5. Verifikasi Stock Overview (Metrik & Status Aman/Menipis/Habis).
     * 6. Verifikasi Kartu Stok (Stock Card).
     */
    public function test_scenario_a_normal_stock_lifecycle_integration(): void
    {
        $t1 = now()->subHours(4)->format('Y-m-d H:i:s');
        $t2 = now()->subHours(3)->format('Y-m-d H:i:s');
        $t3 = now()->subHours(2)->format('Y-m-d H:i:s');
        $t4 = now()->subHour()->format('Y-m-d H:i:s');

        // 1. Initial Stock: 50 pcs
        $resInitial = $this->actingAs($this->bendahara)
            ->post(route('inventory.initial-stock.store'), [
                'product_id'     => $this->productA->id,
                'quantity'       => 50,
                'transaction_at' => $t1,
                'reason'         => 'Saldo awal pembukuan tahun berjalan',
            ]);
        $resInitial->assertRedirect(route('inventory.overview'));
        $resInitial->assertSessionHas('success');
        $this->assertEquals(50, $this->stockService->getCurrentStock($this->productA->id));

        // 2. Stock In (Purchase): 30 pcs
        $resIn = $this->actingAs($this->bendahara)
            ->post(route('inventory.in.store'), [
                'product_id'       => $this->productA->id,
                'supplier_id'      => $this->supplier->id,
                'quantity'         => 30,
                'reference_number' => 'SJ-VENDOR-101',
                'transaction_at'   => $t2,
                'reason'           => 'Pengadaan stok reguler',
            ]);
        $resIn->assertRedirect(route('inventory.overview'));
        $resIn->assertSessionHas('success');
        $this->assertEquals(80, $this->stockService->getCurrentStock($this->productA->id));

        // 3. Stock Out (Internal Use): 20 pcs
        $resOut = $this->actingAs($this->bendahara)
            ->post(route('inventory.out.store'), [
                'product_id'     => $this->productA->id,
                'mutation_type'  => 'internal_use',
                'quantity'       => 20,
                'transaction_at' => $t3,
                'reason'         => 'Konsumsi rapat kerja pengurus',
            ]);
        $resOut->assertRedirect(route('inventory.overview'));
        $resOut->assertSessionHas('success');
        $this->assertEquals(60, $this->stockService->getCurrentStock($this->productA->id));

        // 4. Stock Adjustment: Opname fisik menunjukkan 55 pcs (Delta: 55 - 60 = -5)
        $resAdj = $this->actingAs($this->bendahara)
            ->post(route('inventory.adjustment.store'), [
                'product_id'        => $this->productA->id,
                'physical_quantity' => 55,
                'opname_at'         => $t4,
                'reason'            => 'Koreksi susut/kerusakan kemasan saat opname fisik',
            ]);
        $resAdj->assertRedirect(route('inventory.overview'));
        $resAdj->assertSessionHas('success');
        $this->assertEquals(55, $this->stockService->getCurrentStock($this->productA->id));

        // 5. Verifikasi Stock Overview: Memastikan saldo dan metrik konsisten
        $resOverview = $this->actingAs($this->bendahara)->get(route('inventory.overview'));
        $resOverview->assertStatus(200);
        $resOverview->assertSee('Beras Premium 5kg');
        $resOverview->assertSee('55'); // Saldo terkini
        $resOverview->assertSee('Stok Aman'); // 55 > min_stock 10

        // 6. Verifikasi Stock Card: Kronologi dan running balance langkah-demi-langkah
        $resCard = $this->actingAs($this->bendahara)->get(route('inventory.card', $this->productA));
        $resCard->assertStatus(200);
        $resCard->assertSee('Kartu Stok: Beras Premium 5kg');
        $resCard->assertSee('Saldo Saat Ini:');
        $resCard->assertSee('Saldo Akhir Saat Ini');
        $resCard->assertSee('55');
        $resCard->assertSee('Total Masuk (IN)');
        $resCard->assertSee('+80'); // 50 + 30
        $resCard->assertSee('Total Keluar (OUT)');
        $resCard->assertSee('-25'); // 20 + 5
        $resCard->assertSee('SJ-VENDOR-101');
        $resCard->assertSee('Konsumsi rapat kerja pengurus');
    }

    /**
     * Skenario B — Batch Purchase Atomicity & Isolation:
     * 1. Multi-item batch purchase sukses dengan reference dan UUID yang sama.
     * 2. Pencegahan duplikasi produk dalam satu batch (Client & Server Guard).
     * 3. Rollback atomik all-or-nothing apabila salah satu item tidak valid (misal: produk service).
     */
    public function test_scenario_b_batch_purchase_atomicity_and_isolation(): void
    {
        $t = now()->subHours(2)->format('Y-m-d H:i:s');

        // 1. Batch Purchase sukses 3 produk sekaligus
        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.in.batch'), [
                'supplier_id'      => $this->supplier->id,
                'reference_number' => 'FAKTUR-GABUNGAN-001',
                'transaction_at'   => $t,
                'reason'           => 'Pembelian kulakan mingguan sembako',
                'items' => [
                    ['product_id' => $this->productA->id, 'quantity' => 15],
                    ['product_id' => $this->productB->id, 'quantity' => 25],
                    ['product_id' => $this->productC->id, 'quantity' => 40],
                ],
            ]);

        $response->assertRedirect(route('inventory.overview'));
        $response->assertSessionHas('success');

        // Pastikan seluruh saldo produk bertambah sesuai
        $this->assertEquals(15, $this->stockService->getCurrentStock($this->productA->id));
        $this->assertEquals(25, $this->stockService->getCurrentStock($this->productB->id));
        $this->assertEquals(40, $this->stockService->getCurrentStock($this->productC->id));

        // Pastikan seluruh baris mutasi memiliki batch_uuid yang sama dan reference_number identik
        $batchUuid = StockMutation::where('reference_number', 'FAKTUR-GABUNGAN-001')->value('batch_uuid');
        $this->assertNotNull($batchUuid);
        $this->assertEquals(3, StockMutation::where('batch_uuid', $batchUuid)->count());
        $this->assertEquals(3, StockMutation::where('batch_uuid', $batchUuid)->where('status', 'posted')->count());

        // 2. Batch Purchase ditolak jika ada produk duplikat dalam batch yang sama
        $resDuplicate = $this->actingAs($this->bendahara)
            ->post(route('inventory.in.batch'), [
                'supplier_id'      => $this->supplier->id,
                'reference_number' => 'FAKTUR-INVALID-DUP',
                'transaction_at'   => now(),
                'items' => [
                    ['product_id' => $this->productA->id, 'quantity' => 10],
                    ['product_id' => $this->productA->id, 'quantity' => 20], // Duplikasi
                ],
            ]);
        $resDuplicate->assertSessionHasErrors(['items.1.product_id']);

        // 3. All-or-nothing rollback jika salah satu item merupakan tipe service
        $initialTotalMutations = StockMutation::count();
        $resService = $this->actingAs($this->bendahara)
            ->post(route('inventory.in.batch'), [
                'supplier_id'      => $this->supplier->id,
                'reference_number' => 'FAKTUR-INVALID-SRV',
                'transaction_at'   => now(),
                'items' => [
                    ['product_id' => $this->productA->id, 'quantity' => 10],
                    ['product_id' => $this->serviceProduct->id, 'quantity' => 5], // Service dilarang!
                ],
            ]);
        $resService->assertSessionHasErrors(['items']);
        // Tidak ada baris yang tersimpan (rollback sempurna)
        $this->assertEquals($initialTotalMutations, StockMutation::count());
        $this->assertEquals(15, $this->stockService->getCurrentStock($this->productA->id)); // Saldo tetap
    }

    /**
     * Skenario C — Stock Adjustment Delta Calculation & Historical Timestamp Integrity:
     * 1. Delta positif (Fisik > Buku) -> Mutasi IN.
     * 2. Delta negatif (Fisik < Buku) -> Mutasi OUT.
     * 3. Delta nol (Fisik == Buku) -> No-Op (tanpa penulisan mutasi baru).
     * 4. Opname historis yang menyebabkan saldo timeline berikutnya menjadi minus ditolak dan di-rollback.
     * 5. Konsistensi preview AJAX dan eksekusi submit.
     */
    public function test_scenario_c_stock_adjustment_delta_and_historical_integrity(): void
    {
        $t1 = now()->subHours(5)->format('Y-m-d H:i:s');
        $t2 = now()->subHours(4)->format('Y-m-d H:i:s');
        $t3 = now()->subHours(3)->format('Y-m-d H:i:s');
        $t4 = now()->subHours(2)->format('Y-m-d H:i:s');
        $tFuture = now()->subHour()->format('Y-m-d H:i:s');
        $tHistoric = now()->subHours(3)->subMinutes(30)->format('Y-m-d H:i:s');

        // Berikan saldo awal 40
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productA->id,
            'mutation_type'  => 'initial_stock',
            'direction'      => 'in',
            'quantity'       => 40,
            'transaction_at' => $t1,
        ], $this->bendahara);

        // 1. Delta Positif: Preview & Submit Fisik = 48 (Delta +8)
        $resPreviewPlus = $this->actingAs($this->bendahara)->getJson(route('inventory.adjustment.create', [
            'product_id'        => $this->productA->id,
            'opname_at'         => $t2,
            'physical_quantity' => 48,
        ]));
        $resPreviewPlus->assertStatus(200);
        $resPreviewPlus->assertJson([
            'book_balance'      => 40,
            'physical_quantity' => 48,
            'delta'             => 8,
            'direction'         => 'in',
            'is_noop'           => false,
        ]);

        $this->actingAs($this->bendahara)->post(route('inventory.adjustment.store'), [
            'product_id'        => $this->productA->id,
            'physical_quantity' => 48,
            'opname_at'         => $t2,
            'reason'            => 'Ditemukan kelebihan stok fisik saat opname',
        ])->assertSessionHas('success');
        $this->assertEquals(48, $this->stockService->getCurrentStock($this->productA->id));

        // 2. Delta Negatif: Preview & Submit Fisik = 42 (Delta -6)
        $resPreviewMinus = $this->actingAs($this->bendahara)->getJson(route('inventory.adjustment.create', [
            'product_id'        => $this->productA->id,
            'opname_at'         => $t3,
            'physical_quantity' => 42,
        ]));
        $resPreviewMinus->assertStatus(200);
        $resPreviewMinus->assertJson([
            'book_balance'      => 48,
            'physical_quantity' => 42,
            'delta'             => -6,
            'direction'         => 'out',
            'is_noop'           => false,
        ]);

        $this->actingAs($this->bendahara)->post(route('inventory.adjustment.store'), [
            'product_id'        => $this->productA->id,
            'physical_quantity' => 42,
            'opname_at'         => $t3,
            'reason'            => 'Pengurangan selisih opname fisik',
        ])->assertSessionHas('success');
        $this->assertEquals(42, $this->stockService->getCurrentStock($this->productA->id));

        // 3. Delta Nol (No-Op): Fisik = 42 (Delta 0)
        $resPreviewZero = $this->actingAs($this->bendahara)->getJson(route('inventory.adjustment.create', [
            'product_id'        => $this->productA->id,
            'opname_at'         => $t4,
            'physical_quantity' => 42,
        ]));
        $resPreviewZero->assertStatus(200);
        $resPreviewZero->assertJson([
            'book_balance'      => 42,
            'physical_quantity' => 42,
            'delta'             => 0,
            'direction'         => 'none',
            'is_noop'           => true,
        ]);

        $countBefore = StockMutation::count();
        $this->actingAs($this->bendahara)->post(route('inventory.adjustment.store'), [
            'product_id'        => $this->productA->id,
            'physical_quantity' => 42,
            'opname_at'         => $t4,
            'reason'            => 'Stok fisik sesuai buku',
        ])->assertSessionHas('info');
        $this->assertEquals($countBefore, StockMutation::count()); // Tidak ada baris mutasi baru dibuat

        // 4. Opname Historis yang menyebabkan saldo negatif di masa depan harus ditolak
        // Misalkan pada tFuture terjadi pengeluaran 40 pcs -> Saldo akhir menjadi 2 pcs
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productA->id,
            'mutation_type'  => 'internal_use',
            'direction'      => 'out',
            'quantity'       => 40,
            'transaction_at' => $tFuture,
            'reason'         => 'Pengeluaran kantor besar',
        ], $this->bendahara);
        $this->assertEquals(2, $this->stockService->getCurrentStock($this->productA->id));

        // Lakukan opname lampau pada tHistoric (sebelum pengeluaran jam tFuture) dengan fisik 5 pcs
        // Saldo buku pada tHistoric adalah 48. Jika fisik diubah jadi 5 (Delta -43), maka pada jam tFuture:
        // Saldo = 5 - 6 (opname t3) - 40 (tFuture) = -41 (NEGATIF!)
        $resHistoricalNegative = $this->actingAs($this->bendahara)->post(route('inventory.adjustment.store'), [
            'product_id'        => $this->productA->id,
            'physical_quantity' => 5,
            'opname_at'         => $tHistoric,
            'reason'            => 'Koreksi lampau yang berakibat defisit minus',
        ]);
        $resHistoricalNegative->assertSessionHas('error');
        // Saldo tetap utuh 2 pcs, transaksi rollback sempurna
        $this->assertEquals(2, $this->stockService->getCurrentStock($this->productA->id));
    }

    /**
     * Skenario D — Reversal Matrix, Contra-Entry Atomicity & Audit Trail Protection:
     * 1. Reversal transaksi Pembelian (Purchase IN) -> Contra-entry OUT.
     * 2. Reversal transaksi Pengeluaran (Stock Out OUT) -> Contra-entry IN.
     * 3. Reversal transaksi Penyesuaian Opname (Adjustment IN/OUT) -> Contra-entry arah berlawanan.
     * 4. Proteksi penolakan Reversal-of-Reversal.
     * 5. Proteksi penolakan Double Reversal pada transaksi yang sudah berstatus 'reversed'.
     * 6. Rollback atomik jika reversal menyebabkan saldo timeline menjadi negatif.
     */
    public function test_scenario_d_reversal_matrix_atomicity_and_protection(): void
    {
        $tPast1 = now()->subHours(4)->format('Y-m-d H:i:s');
        $tPast2 = now()->subHours(3)->format('Y-m-d H:i:s');
        $tPast3 = now()->subHours(2)->format('Y-m-d H:i:s');

        // 1. Reversal Purchase (IN):
        $purchase = $this->mutationService->postSingleMutation([
            'product_id'       => $this->productA->id,
            'supplier_id'      => $this->supplier->id,
            'mutation_type'    => 'purchase',
            'direction'        => 'in',
            'quantity'         => 50,
            'reference_number' => 'INV-REV-01',
            'transaction_at'   => $tPast1,
        ], $this->bendahara);
        $this->assertEquals(50, $this->stockService->getCurrentStock($this->productA->id));

        $resRevPurchase = $this->actingAs($this->bendahara)
            ->post(route('inventory.reversal.store', $purchase), [
                'reason' => 'Salah faktur dari vendor',
            ]);
        $resRevPurchase->assertSessionHas('success');
        $purchase->refresh();
        $this->assertEquals('reversed', $purchase->status);
        $this->assertEquals(0, $this->stockService->getCurrentStock($this->productA->id));

        $contraPurchase = StockMutation::where('reversal_of_id', $purchase->id)->first();
        $this->assertNotNull($contraPurchase);
        $this->assertEquals('reversal', $contraPurchase->mutation_type);
        $this->assertEquals('out', $contraPurchase->direction); // Berlawanan dengan IN
        $this->assertEquals(50, $contraPurchase->quantity);
        $this->assertNull($contraPurchase->batch_uuid);

        // 2. Reversal Stock Out (OUT):
        // Isi stok 30 -> keluarkan 10 -> balik pengeluaran -> saldo kembali 30
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productB->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 30,
            'transaction_at' => $tPast1,
        ], $this->bendahara);

        $out = $this->mutationService->postSingleMutation([
            'product_id'     => $this->productB->id,
            'mutation_type'  => 'internal_use',
            'direction'      => 'out',
            'quantity'       => 10,
            'transaction_at' => $tPast2,
            'reason'         => 'Salah ambil barang di gudang',
        ], $this->bendahara);
        $this->assertEquals(20, $this->stockService->getCurrentStock($this->productB->id));

        $this->actingAs($this->bendahara)
            ->post(route('inventory.reversal.store', $out), [
                'reason' => 'Pengembalian barang karena salah ambil',
            ])->assertSessionHas('success');
        $out->refresh();
        $this->assertEquals('reversed', $out->status);
        $this->assertEquals(30, $this->stockService->getCurrentStock($this->productB->id));

        $contraOut = StockMutation::where('reversal_of_id', $out->id)->first();
        $this->assertEquals('in', $contraOut->direction); // Berlawanan dengan OUT

        // 3. Reversal Adjustment:
        // Berikan productC saldo 30 -> opname ke 35 (Delta +5) -> balik opname -> saldo kembali 30
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productC->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 30,
            'transaction_at' => $tPast1,
        ], $this->bendahara);

        $adjResult = $this->mutationService->postStockAdjustment([
            'product_id'        => $this->productC->id,
            'physical_quantity' => 35, // Delta +5 IN
            'opname_at'         => $tPast2,
            'reason'            => 'Opname sementara',
        ], $this->bendahara);
        $adjMutation = $adjResult['mutation'];
        $this->assertEquals(35, $this->stockService->getCurrentStock($this->productC->id));

        $this->actingAs($this->bendahara)
            ->post(route('inventory.reversal.store', $adjMutation), [
                'reason' => 'Opname dibatalkan auditor',
            ])->assertSessionHas('success');
        $this->assertEquals(30, $this->stockService->getCurrentStock($this->productC->id));

        // 4. Proteksi: Reversal-of-Reversal DITOLAK
        $resContraRev = $this->actingAs($this->bendahara)
            ->post(route('inventory.reversal.store', $contraPurchase), [
                'reason' => 'Coba membalik contra-entry',
            ]);
        $resContraRev->assertSessionHas('error');

        // 5. Proteksi: Double Reversal pada transaksi yang sudah 'reversed' DITOLAK
        $resDoubleRev = $this->actingAs($this->bendahara)
            ->post(route('inventory.reversal.store', $purchase), [
                'reason' => 'Coba reversal kedua kalinya',
            ]);
        $resDoubleRev->assertSessionHas('error');

        // 6. Rollback atomik jika reversal menyebabkan saldo negatif:
        // Gunakan produk uji terisolasi: Pembelian 20 -> Pengeluaran 15 -> Saldo sisa 5.
        // Jika mutasi pembelian 20 di-reverse, saldo menjadi 5 - 20 = -15 (Ditolak dan di-rollback!)
        $prodDeficit = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitPcs->id,
            'code'        => 'BRG-DEFICIT-TEST',
            'name'        => 'Produk Uji Defisit Reversal',
            'type'        => 'goods',
            'is_active'   => true,
            'min_stock'   => 5,
        ]);

        $purchaseDeficit = $this->mutationService->postSingleMutation([
            'product_id'     => $prodDeficit->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 20,
            'transaction_at' => $tPast1,
        ], $this->bendahara);

        $this->mutationService->postSingleMutation([
            'product_id'     => $prodDeficit->id,
            'mutation_type'  => 'internal_use',
            'direction'      => 'out',
            'quantity'       => 15,
            'transaction_at' => $tPast2,
            'reason'         => 'Pemakaian kantor sebagian',
        ], $this->bendahara);
        $this->assertEquals(5, $this->stockService->getCurrentStock($prodDeficit->id));

        $resRevDeficit = $this->actingAs($this->bendahara)
            ->post(route('inventory.reversal.store', $purchaseDeficit), [
                'reason' => 'Coba reverse yang mengakibatkan saldo minus',
            ]);
        $resRevDeficit->assertSessionHas('error');
        $purchaseDeficit->refresh();
        $this->assertEquals('posted', $purchaseDeficit->status); // Status tetap posted, tidak diubah
        $this->assertEquals(5, $this->stockService->getCurrentStock($prodDeficit->id));
    }

    /**
     * Skenario E — Ledger Chronology & Running Balance Invariance:
     * Menguji bahwa urutan deterministik `transaction_at ASC, id ASC`
     * menghasilkan saldo berjalan yang konsisten secara matematis di setiap titik waktu,
     * serta mencocokkan kesetaraan mutlak antara saldo Stock Overview dan Kartu Stok.
     */
    public function test_scenario_e_ledger_chronology_and_running_balance_invariance(): void
    {
        $t1 = now()->subHours(5)->format('Y-m-d H:i:s');
        $t2 = now()->subHours(4)->format('Y-m-d H:i:s');
        $t3 = now()->subHours(3)->format('Y-m-d H:i:s');
        $t4 = now()->subHours(2)->format('Y-m-d H:i:s');

        // T1: Saldo Awal 100
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productA->id,
            'mutation_type'  => 'initial_stock',
            'direction'      => 'in',
            'quantity'       => 100,
            'transaction_at' => $t1,
        ], $this->bendahara);

        // T2: Pembelian 50 (Saldo jadi 150)
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->productA->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 50,
            'transaction_at' => $t2,
        ], $this->bendahara);

        // T3: Pengeluaran Internal 30 (Saldo jadi 120)
        $out = $this->mutationService->postSingleMutation([
            'product_id'     => $this->productA->id,
            'mutation_type'  => 'internal_use',
            'direction'      => 'out',
            'quantity'       => 30,
            'transaction_at' => $t3,
            'reason'         => 'Pemakaian internal operasional',
        ], $this->bendahara);

        // T4: Opname Fisik 140 (Delta +20 IN, Saldo jadi 140)
        $this->mutationService->postStockAdjustment([
            'product_id'        => $this->productA->id,
            'physical_quantity' => 140,
            'opname_at'         => $t4,
            'reason'            => 'Opname fisik tengah hari',
        ], $this->bendahara);

        // T5 (now): Reversal terhadap T3 (Pengeluaran Internal 30 dibalik -> Contra-entry IN 30 pada now(), Saldo jadi 170)
        $this->mutationService->reverseTransaction($out->id, 'Batal pemakaian kantor', $this->bendahara);

        // Ambil kalkulasi running balance dari StockService
        $runningHistory = $this->stockService->calculateRunningBalance($this->productA->id);
        $this->assertCount(5, $runningHistory);

        // Verifikasi langkah-demi-langkah running balance
        // Entri 1: Initial Stock (+100) -> 100
        $this->assertEquals(100, $runningHistory[0]['running_balance']);
        // Entri 2: Purchase (+50) -> 150
        $this->assertEquals(150, $runningHistory[1]['running_balance']);
        // Entri 3: Out (-30) -> 120 (status 'reversed')
        $this->assertEquals(120, $runningHistory[2]['running_balance']);
        // Entri 4: Adjustment (+20) -> 140
        $this->assertEquals(140, $runningHistory[3]['running_balance']);
        // Entri 5: Contra-entry Reversal (+30) -> 170
        $this->assertEquals(170, $runningHistory[4]['running_balance']);

        // Verifikasi Kesetaraan Saldo Akhir Antarhalaman:
        // 1. StockService::getCurrentStock
        $finalCurrentStock = $this->stockService->getCurrentStock($this->productA->id);
        $this->assertEquals(170, $finalCurrentStock);

        // 2. Stock Overview HTTP View
        $resOverview = $this->actingAs($this->bendahara)->get(route('inventory.overview'));
        $resOverview->assertStatus(200);
        $resOverview->assertSee('Beras Premium 5kg');
        $resOverview->assertSee('170');

        // 3. Stock Card HTTP View
        $resCard = $this->actingAs($this->bendahara)->get(route('inventory.card', $this->productA));
        $resCard->assertStatus(200);
        $resCard->assertSee('170');
        $resCard->assertSee('Total Masuk (IN)');
        $resCard->assertSee('+200'); // 100 + 50 + 20 + 30
        $resCard->assertSee('Total Keluar (OUT)');
        $resCard->assertSee('-30'); // 30
    }
}
