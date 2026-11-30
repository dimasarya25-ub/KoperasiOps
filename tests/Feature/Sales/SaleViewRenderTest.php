<?php

namespace Tests\Feature\Sales;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\SaleCancellationService;
use App\Services\SaleDraftService;
use App\Services\SalePostingService;
use App\Services\StockMutationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SaleViewRenderTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;
    private Branch $branchA;
    private Branch $branchB;
    private WorkUnit $unitA;
    private WorkUnit $unitB;
    private Unit $pcsUnit;
    private Product $goodsProduct;
    private Product $serviceProduct;
    private SaleDraftService $draftService;
    private SalePostingService $postingService;
    private SaleCancellationService $cancellationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create(['name' => 'Bendahara UI']);
        $this->branchA = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'KCP Ngunut', 'code' => 'KCP-NGN', 'is_active' => true]);

        $this->unitA = WorkUnit::create([
            'branch_id' => $this->branchA->id,
            'name'      => 'Frontliner',
            'code'      => 'FL-01',
            'pic_name'  => 'Siti Aminah',
            'is_active' => true,
        ]);

        $this->unitB = WorkUnit::create([
            'branch_id' => $this->branchB->id,
            'name'      => 'Bagian Umum',
            'code'      => 'UMM-01',
            'pic_name'  => 'Budi Santoso',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'ATK & Layanan']);
        $this->pcsUnit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->pcsUnit->id,
            'code'        => 'ATK-001',
            'name'        => 'Pulpen Gel Hitam',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->pcsUnit->id,
            'code'        => 'JSA-001',
            'name'        => 'Jasa Fotocopy & Jilid',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);

        $this->draftService = app(SaleDraftService::class);
        $this->postingService = app(SalePostingService::class);
        $this->cancellationService = app(SaleCancellationService::class);

        app(StockMutationService::class)->postSingleMutation([
            'product_id'       => $this->goodsProduct->id,
            'direction'        => 'in',
            'mutation_type'    => 'initial_stock',
            'quantity'         => 100,
            'reference_number' => 'INIT-UI-TEST',
            'transaction_at'   => '2026-11-01 08:00:00',
        ], $this->bendahara);
    }

    // =========================================================================
    // A. SALES INDEX
    // =========================================================================

    public function test_unauthenticated_user_cannot_view_sales_index_or_detail(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->branchA->id,
            'work_unit_id'     => $this->unitA->id,
        ], $this->bendahara);

        $this->get(route('sales.index'))->assertRedirect(route('login'));
        $this->get(route('sales.show', $draft->id))->assertRedirect(route('login'));
    }

    public function test_sales_index_displays_empty_state_when_no_bon_exists(): void
    {
        $response = $this->actingAs($this->bendahara)->get(route('sales.index'));

        $response->assertStatus(200)
            ->assertViewIs('sales.index')
            ->assertSee('Daftar Bon Unit Kerja BNI')
            ->assertSee('Belum ada transaksi Bon tercatat')
            ->assertSee('Tahap 4: Bon &amp; Penjualan', false);
    }

    public function test_sales_index_excludes_direct_sales_and_sorts_deterministically(): void
    {
        $oldBon = $this->draftService->createDraft([
            'transaction_date'    => '2026-11-20',
            'branch_id'           => $this->branchA->id,
            'work_unit_id'        => $this->unitA->id,
            'pic_name'            => 'PIC Lama',
            'physical_bon_number' => 'FISIK-LAMA',
        ], $this->bendahara);

        $sameDateFirst = $this->draftService->createDraft([
            'transaction_date'    => '2026-11-25',
            'branch_id'           => $this->branchA->id,
            'work_unit_id'        => $this->unitA->id,
            'pic_name'            => 'PIC Urut Pertama ID Kecil',
            'physical_bon_number' => 'FISIK-A',
        ], $this->bendahara);

        $sameDateSecond = $this->draftService->createDraft([
            'transaction_date'    => '2026-11-25',
            'branch_id'           => $this->branchB->id,
            'work_unit_id'        => $this->unitB->id,
            'pic_name'            => 'PIC Urut Terbaru ID Besar',
            'physical_bon_number' => 'FISIK-B',
        ], $this->bendahara);

        // Sisipkan direct sale langsung ke tabel -> tidak boleh tampil di halaman Bon
        Sale::create([
            'transaction_type'     => 'direct',
            'transaction_date'     => '2026-11-25',
            'status'               => 'draft',
            'pic_name'             => 'Direct Customer Rahasia',
            'total_selling_amount' => '99000.00',
            'total_fee_amount'     => '0.00',
            'created_by'           => $this->bendahara->id,
        ]);

        $response = $this->actingAs($this->bendahara)->get(route('sales.index'));

        $response->assertStatus(200)
            ->assertSee('PIC Urut Terbaru ID Besar')
            ->assertSee('PIC Urut Pertama ID Kecil')
            ->assertSee('PIC Lama')
            ->assertDontSee('Direct Customer Rahasia');

        // Verifikasi urutan transaction_date DESC, id DESC pada paginator
        $items = $response->viewData('sales')->getCollection()->pluck('id')->all();
        $this->assertSame([$sameDateSecond->id, $sameDateFirst->id, $oldBon->id], $items);
    }

    public function test_sales_index_filters_and_pagination_preserve_query_string_and_handle_invalid_params(): void
    {
        // Buat 16 Bon posted (untuk menguji pagination page 1 & page 2 dengan query string filter)
        for ($i = 1; $i <= 16; $i++) {
            $bon = $this->draftService->createDraft([
                'transaction_date' => '2026-11-25',
                'branch_id'        => $this->branchA->id,
                'work_unit_id'     => $this->unitA->id,
                'pic_name'         => sprintf('Siti #%02d', $i),
                'items'            => [
                    [
                        'product_id'        => $this->goodsProduct->id,
                        'quantity'          => 1,
                        'selling_price'     => '10000.00',
                        'cooperative_price' => '8000.00',
                    ],
                ],
            ], $this->bendahara);

            $this->postingService->postSale($bon->id, [
                'transaction_at' => '2026-11-25T09:00',
            ], $this->bendahara);
        }

        // Buat 1 Bon draft di cabang B
        $draftB = $this->draftService->createDraft([
            'transaction_date'    => '2026-11-22',
            'branch_id'           => $this->branchB->id,
            'work_unit_id'        => $this->unitB->id,
            'pic_name'            => 'Budi Santoso',
            'physical_bon_number' => 'BON-FISIK-999',
        ], $this->bendahara);

        // Buat 1 Bon cancelled di cabang A tanggal 2026-11-21
        $cancelledA = $this->draftService->createDraft([
            'transaction_date' => '2026-11-21',
            'branch_id'        => $this->branchA->id,
            'work_unit_id'     => $this->unitA->id,
            'pic_name'         => 'Deni Cancelled',
            'items'            => [
                [
                    'product_id'        => $this->serviceProduct->id,
                    'quantity'          => 1,
                    'selling_price'     => '25000.00',
                    'cooperative_price' => '20000.00',
                ],
            ],
        ], $this->bendahara);
        $postedToCancel = $this->postingService->postSale($cancelledA->id, [
            'transaction_at' => '2026-11-21T10:15',
        ], $this->bendahara);
        $this->cancellationService->cancelSale($postedToCancel->id, 'Batal uji filter', $this->bendahara);

        // 1. Pagination + query string dipertahankan (status=posted)
        $page1 = $this->actingAs($this->bendahara)->get(route('sales.index', ['status' => 'posted']));
        $page1->assertStatus(200)
            ->assertSee('status=posted&amp;page=2', false)
            ->assertDontSee('Budi Santoso')
            ->assertDontSee('Deni Cancelled');

        $page2 = $this->actingAs($this->bendahara)->get(route('sales.index', ['status' => 'posted', 'page' => 2]));
        $page2->assertStatus(200);
        $this->assertCount(1, $page2->viewData('sales'));

        // 2. Filter cabang B
        $branchRes = $this->actingAs($this->bendahara)->get(route('sales.index', ['branch_id' => $this->branchB->id]));
        $branchRes->assertStatus(200)
            ->assertSee('Budi Santoso')
            ->assertSee('BON-FISIK-999')
            ->assertDontSee('Siti #01');

        // 3. Filter pencarian nomor Bon (internal & fisik) + PIC
        $this->actingAs($this->bendahara)
            ->get(route('sales.index', ['sale_number' => $postedToCancel->sale_number]))
            ->assertStatus(200)
            ->assertSee($postedToCancel->sale_number)
            ->assertSee('Deni Cancelled');

        $this->actingAs($this->bendahara)
            ->get(route('sales.index', ['sale_number' => 'BON-FISIK-999']))
            ->assertStatus(200)
            ->assertSee('Budi Santoso');

        $this->actingAs($this->bendahara)
            ->get(route('sales.index', ['pic_name' => 'Budi Santoso']))
            ->assertStatus(200)
            ->assertSee('BON-FISIK-999')
            ->assertDontSee('Deni Cancelled');

        // 4. Filter rentang tanggal
        $this->actingAs($this->bendahara)
            ->get(route('sales.index', ['date_from' => '2026-11-21', 'date_to' => '2026-11-22']))
            ->assertStatus(200)
            ->assertSee('Budi Santoso')
            ->assertSee('Deni Cancelled')
            ->assertDontSee('Siti #16');

        // 5. Filter hasil kosong -> empty state + reset filter
        $this->actingAs($this->bendahara)
            ->get(route('sales.index', ['pic_name' => 'TidakAdaSamaSekali']))
            ->assertStatus(200)
            ->assertSee('Tidak ada transaksi Bon yang cocok')
            ->assertSee('Reset Filter');

        // 6. Query param tidak valid diabaikan secara aman tanpa SQL error/500
        $invalidRes = $this->actingAs($this->bendahara)->get(route('sales.index', [
            'status'    => 'invalid-status',
            'branch_id' => 'abc',
            'date_from' => '25-11-2026',
        ]));
        $invalidRes->assertStatus(200)
            ->assertSee('Beberapa parameter filter tidak valid dan diabaikan:');
    }

    public function test_sales_index_displays_accurate_status_summary_and_items_count_across_filters(): void
    {
        // Draft 1 (Cabang A, 0 item)
        $draftEmpty = $this->draftService->createDraft([
            'transaction_date' => '2026-11-24',
            'branch_id'        => $this->branchA->id,
            'work_unit_id'     => $this->unitA->id,
            'pic_name'         => 'PIC Draft Kosong',
        ], $this->bendahara);

        // Draft 2 (Cabang B, 1 item)
        $draftOneItem = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->branchB->id,
            'work_unit_id'     => $this->unitB->id,
            'pic_name'         => 'PIC Draft Satu Item',
            'items'            => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 2,
                    'selling_price'     => '10000.00',
                    'cooperative_price' => '8000.00',
                ],
            ],
        ], $this->bendahara);

        // Posted 1 (Cabang A, 2 items)
        $postedTwoItems = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->branchA->id,
            'work_unit_id'     => $this->unitA->id,
            'pic_name'         => 'PIC Posted Dua Item',
            'items'            => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 3,
                    'selling_price'     => '15000.00',
                    'cooperative_price' => '12000.00',
                ],
                [
                    'product_id'        => $this->serviceProduct->id,
                    'quantity'          => 1,
                    'selling_price'     => '20000.00',
                    'cooperative_price' => '17000.00',
                ],
            ],
        ], $this->bendahara);
        $postedTwoItems = $this->postingService->postSale($postedTwoItems->id, [
            'transaction_at' => '2026-11-25T10:00',
        ], $this->bendahara);

        // Cancelled 1 (Cabang A, 1 item)
        $toCancel = $this->draftService->createDraft([
            'transaction_date' => '2026-11-26',
            'branch_id'        => $this->branchA->id,
            'work_unit_id'     => $this->unitA->id,
            'pic_name'         => 'PIC Cancelled Satu Item',
            'items'            => [
                [
                    'product_id'        => $this->serviceProduct->id,
                    'quantity'          => 1,
                    'selling_price'     => '30000.00',
                    'cooperative_price' => '25000.00',
                ],
            ],
        ], $this->bendahara);
        $postedToCancel = $this->postingService->postSale($toCancel->id, [
            'transaction_at' => '2026-11-26T11:00',
        ], $this->bendahara);
        $this->cancellationService->cancelSale($postedToCancel->id, 'Uji summary cancelled', $this->bendahara);

        // 1. Tanpa filter: total=4 (2 draft, 1 posted, 1 cancelled) dan items_count akurat di setiap baris
        $unfiltered = $this->actingAs($this->bendahara)->get(route('sales.index'));
        $unfiltered->assertStatus(200);

        $this->assertSame([
            'total'     => 4,
            'draft'     => 2,
            'posted'    => 1,
            'cancelled' => 1,
        ], $unfiltered->viewData('summary'));

        $countsById = $unfiltered->viewData('sales')->getCollection()->pluck('items_count', 'id')->all();
        $this->assertSame(0, (int) $countsById[$draftEmpty->id]);
        $this->assertSame(1, (int) $countsById[$draftOneItem->id]);
        $this->assertSame(2, (int) $countsById[$postedTwoItems->id]);
        $this->assertSame(1, (int) $countsById[$postedToCancel->id]);
        $unfiltered->assertSee('2 item')->assertSee('1 item')->assertSee('0 item');

        // 2. Filter cabang A: total=3 (1 draft, 1 posted, 1 cancelled)
        $branchARes = $this->actingAs($this->bendahara)->get(route('sales.index', ['branch_id' => $this->branchA->id]));
        $branchARes->assertStatus(200);
        $this->assertSame([
            'total'     => 3,
            'draft'     => 1,
            'posted'    => 1,
            'cancelled' => 1,
        ], $branchARes->viewData('summary'));

        // 3. Filter pencarian q + rentang tanggal: hanya postedTwoItems yang lolos (total=1, posted=1)
        $searchAndDateRes = $this->actingAs($this->bendahara)->get(route('sales.index', [
            'q'         => 'Posted Dua',
            'date_from' => '2026-11-25',
            'date_to'   => '2026-11-25',
        ]));
        $searchAndDateRes->assertStatus(200)
            ->assertSee($postedTwoItems->sale_number)
            ->assertDontSee('PIC Draft Kosong');
        $this->assertSame([
            'total'     => 1,
            'draft'     => 0,
            'posted'    => 1,
            'cancelled' => 0,
        ], $searchAndDateRes->viewData('summary'));

        // 4. Filter status=draft: summary mencerminkan filter status aktif (total=2, draft=2)
        $statusDraftRes = $this->actingAs($this->bendahara)->get(route('sales.index', ['status' => 'draft']));
        $statusDraftRes->assertStatus(200);
        $this->assertSame([
            'total'     => 2,
            'draft'     => 2,
            'posted'    => 0,
            'cancelled' => 0,
        ], $statusDraftRes->viewData('summary'));

        // 5. Endpoint JSON index tetap mengembalikan status 200 beserta items_count
        $this->actingAs($this->bendahara)
            ->getJson(route('sales.index', ['branch_id' => $this->branchA->id]))
            ->assertOk()
            ->assertJsonFragment(['id' => $postedTwoItems->id, 'items_count' => 2]);
    }

    // =========================================================================
    // B & C. SALES DETAIL, SNAPSHOT PRESERVATION, STATE BADGES, SECURITY
    // =========================================================================

    public function test_sales_detail_renders_draft_posted_cancelled_and_404_states(): void
    {
        // 1. Draft
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->branchA->id,
            'work_unit_id'     => $this->unitA->id,
            'pic_name'         => 'Siti <script>alert(1)</script>',
            'notes'            => 'Catatan draft',
            'items'            => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 2,
                    'selling_price'     => '15000.00',
                    'cooperative_price' => '12000.00',
                    'notes'             => 'Catatan baris item',
                ],
            ],
        ], $this->bendahara);

        $draftRes = $this->actingAs($this->bendahara)->get(route('sales.show', $draft->id));
        $draftRes->assertStatus(200)
            ->assertViewIs('sales.show')
            ->assertSee('Draft Bon #' . $draft->id)
            ->assertSee('Status Draft — Transaksi Belum Dibukukan')
            ->assertSee('Belum diterbitkan (Draft)')
            ->assertDontSee('BON-')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('Rp 30.000,00')
            ->assertSee('Rp 24.000,00')
            ->assertSee('Rp 6.000,00');

        // 2. Posted
        $postedDraft = $this->draftService->createDraft([
            'transaction_date'    => '2026-11-25',
            'branch_id'           => $this->branchA->id,
            'work_unit_id'        => $this->unitA->id,
            'pic_name'            => 'Siti Aminah',
            'physical_bon_number' => 'FISIK-002',
            'items'               => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 3,
                    'selling_price'     => '10000.00',
                    'cooperative_price' => '8000.00',
                ],
                [
                    'product_id'        => $this->serviceProduct->id,
                    'quantity'          => 2,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '3500.00',
                ],
            ],
        ], $this->bendahara);

        $posted = $this->postingService->postSale($postedDraft->id, [
            'transaction_at' => '2026-11-25T14:30',
        ], $this->bendahara);

        $postedRes = $this->actingAs($this->bendahara)->get(route('sales.show', $posted->id));
        $postedRes->assertStatus(200)
            ->assertSee($posted->sale_number)
            ->assertSee('Bon Sah &amp; Telah Dibukukan', false)
            ->assertSee('Unbilled')
            ->assertSee('Bendahara UI')
            ->assertSee('14:30 WIB')
            ->assertSee('Rp 40.000,00')
            ->assertSee('Rp 31.000,00')
            ->assertSee('Rp 9.000,00');

        // 3. Cancelled tetap menampilkan detail transaksi + alasan pembatalan
        $this->cancellationService->cancelSale(
            $posted->id,
            'Unit kerja membatalkan permintaan ATK',
            $this->bendahara
        );

        $cancelledRes = $this->actingAs($this->bendahara)->get(route('sales.show', $posted->id));
        $cancelledRes->assertStatus(200)
            ->assertSee('Cancelled')
            ->assertSee('Bon Dibatalkan — Stok Fisik Telah Dibalik')
            ->assertSee('Unit kerja membatalkan permintaan ATK')
            ->assertSee('Rp 40.000,00')
            ->assertSee('Pulpen Gel Hitam');

        // 4. Not found -> 404 & direct sale -> 404
        $this->actingAs($this->bendahara)->get(route('sales.show', 999999))->assertNotFound();

        $directSale = Sale::create([
            'transaction_type'     => 'direct',
            'transaction_date'     => '2026-11-25',
            'status'               => 'draft',
            'total_selling_amount' => '10000.00',
            'total_fee_amount'     => '0.00',
            'created_by'           => $this->bendahara->id,
        ]);
        $this->actingAs($this->bendahara)->get(route('sales.show', $directSale->id))->assertNotFound();
    }

    public function test_sales_detail_preserves_item_snapshots_and_formats_large_decimals_without_float_loss(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->branchA->id,
            'work_unit_id'     => $this->unitA->id,
            'pic_name'         => 'Siti Snapshot',
            'items'            => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 1,
                    'selling_price'     => '50000.00',
                    'cooperative_price' => '40000.00',
                ],
            ],
        ], $this->bendahara);

        $posted = $this->postingService->postSale($draft->id, [
            'transaction_at' => '2026-11-25T11:00',
        ], $this->bendahara);

        // Mutasi master produk & unit setelah transaksi diposting
        $this->goodsProduct->update([
            'name' => 'PRODUK MASTER SUDAH DIUBAH',
            'code' => 'NEW-MASTER-CODE',
        ]);
        $this->pcsUnit->update(['name' => 'LusinMasterBaru']);

        // Uji nilai nominal besar melalui query DB serta string batas maksimum DECIMAL(15,2) pada komponen currency
        Sale::whereKey($posted->id)->update([
            'total_selling_amount'     => '123456789012.34',
            'total_cooperative_amount' => '100000000000.00',
            'total_fee_amount'         => '23456789012.34',
        ]);
        SaleItem::where('sale_id', $posted->id)->update([
            'subtotal_selling_price'     => '123456789012.34',
            'subtotal_cooperative_price' => '100000000000.00',
            'subtotal_fee'               => '23456789012.34',
        ]);

        $response = $this->actingAs($this->bendahara)->get(route('sales.show', $posted->id));

        $response->assertStatus(200)
            ->assertSee('Pulpen Gel Hitam')
            ->assertSee('ATK-001')
            ->assertSee('Pcs')
            ->assertDontSee('PRODUK MASTER SUDAH DIUBAH')
            ->assertDontSee('NEW-MASTER-CODE')
            ->assertDontSee('LusinMasterBaru')
            ->assertSee('Rp 123.456.789.012,34')
            ->assertSee('Rp 100.000.000.000,00')
            ->assertSee('Rp 23.456.789.012,34')
            ->assertDontSee('E+11')
            ->assertDontSee(route('sales.edit', $posted->id));

        $maxDecimalHtml = Blade::render('<x-sales.currency amount="9999999999999.99" />');
        $this->assertStringContainsString('Rp 9.999.999.999.999,99', $maxDecimalHtml);
    }

    public function test_sales_ui_renders_responsive_containers_without_unbuilt_route_links(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->branchA->id,
            'work_unit_id'     => $this->unitA->id,
            'pic_name'         => 'PIC Responsive',
        ], $this->bendahara);

        $indexHtml = $this->actingAs($this->bendahara)
            ->get(route('sales.index'))
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('hidden md:block overflow-x-auto', $indexHtml);
        $this->assertStringContainsString('md:hidden divide-y', $indexHtml);
        $this->assertStringContainsString(route('sales.create'), $indexHtml);

        $showHtml = $this->actingAs($this->bendahara)
            ->get(route('sales.show', $draft->id))
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('Belum ada item rincian', $showHtml);
        $this->assertStringContainsString(route('sales.edit', $draft->id), $showHtml);
    }
}
