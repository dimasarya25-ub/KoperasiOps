<?php

namespace Tests\Feature\Inventory;

use App\Exceptions\ImmutableMutationException;
use App\Exceptions\InvalidMutationStateException;
use App\Exceptions\InvalidProductTypeException;
use App\Exceptions\StockInsufficientException;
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

class StockPostingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Product $goodsProduct;
    protected Product $serviceProduct;
    protected Supplier $supplier;
    protected StockService $stockService;
    protected StockMutationService $mutationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $category = Category::create(['name' => 'Kategori Utama']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Buku Tulis',
            'type' => 'goods',
            'min_stock' => 10,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Jasa Servis Printer',
            'type' => 'service',
            'min_stock' => null,
        ]);

        $this->supplier = Supplier::create([
            'name' => 'Pemasok Utama',
        ]);

        $this->stockService = app(StockService::class);
        $this->mutationService = app(StockMutationService::class);
    }

    public function test_posting_stock_in_purchase_increases_balance(): void
    {
        $mutation = $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'supplier_id' => $this->supplier->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => now(),
            'reason' => 'Pengadaan stok awal',
        ], $this->user);

        $this->assertEquals('posted', $mutation->status);
        $this->assertEquals(50, $this->stockService->getCurrentStock($this->goodsProduct->id));
        $this->assertNotNull($mutation->posted_at);
        $this->assertEquals($this->user->id, $mutation->posted_by);
    }

    public function test_posting_stock_out_internal_use_decreases_balance_when_sufficient(): void
    {
        // Masukkan stok awal 50
        $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'supplier_id' => $this->supplier->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => now()->subHours(2),
        ], $this->user);

        // Keluarkan stok 20
        $out = $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'internal_use',
            'direction' => 'out',
            'quantity' => 20,
            'transaction_at' => now(),
            'reason' => 'Keperluan operasional rapat',
        ], $this->user);

        $this->assertEquals('posted', $out->status);
        $this->assertEquals(30, $this->stockService->getCurrentStock($this->goodsProduct->id));
    }

    public function test_posting_stock_out_fails_and_rolls_back_when_stock_insufficient(): void
    {
        // Masukkan stok 10
        $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 10,
            'transaction_at' => now()->subHour(),
        ], $this->user);

        $this->expectException(StockInsufficientException::class);

        // Coba keluarkan 25 (stok hanya 10)
        $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'internal_use',
            'direction' => 'out',
            'quantity' => 25,
            'transaction_at' => now(),
            'reason' => 'Permintaan berlebih',
        ], $this->user);

        // Verifikasi saldo tetap 10
        $this->assertEquals(10, $this->stockService->getCurrentStock($this->goodsProduct->id));
    }

    public function test_backdated_transaction_succeeds_when_chronological_balance_remains_positive(): void
    {
        // Transaksi 1: kemarin masuk 100
        $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 100,
            'transaction_at' => now()->subDays(2),
        ], $this->user);

        // Transaksi 3: hari ini keluar 30
        $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'internal_use',
            'direction' => 'out',
            'quantity' => 30,
            'transaction_at' => now(),
        ], $this->user);

        // Transaksi 2 (Backdated): kemarin siang masuk 50 (disisipkan di tengah)
        $backdated = $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        $this->assertEquals('posted', $backdated->status);
        // Saldo akhir: 100 + 50 - 30 = 120
        $this->assertEquals(120, $this->stockService->getCurrentStock($this->goodsProduct->id));
    }

    public function test_backdated_transaction_fails_when_it_causes_negative_balance_at_future_point(): void
    {
        // Transaksi 1: 3 hari lalu masuk 50
        $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => now()->subDays(3),
        ], $this->user);

        // Transaksi 2: kemarin keluar 40 (sisa saldo 10)
        $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'internal_use',
            'direction' => 'out',
            'quantity' => 40,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        // Transaksi backdated: 2 hari lalu coba keluarkan 20 (padahal di hari kemarin saldo cuma 10)
        // Jika 2 hari lalu keluar 20, maka sisa = 30. Lalu kemarin keluar 40 -> sisa -10 (minus!).
        $this->expectException(StockInsufficientException::class);

        $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'internal_use',
            'direction' => 'out',
            'quantity' => 20,
            'transaction_at' => now()->subDays(2),
        ], $this->user);
    }

    public function test_posted_mutation_is_immutable_against_core_attribute_updates(): void
    {
        $mutation = $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 30,
            'transaction_at' => now(),
        ], $this->user);

        $this->expectException(ImmutableMutationException::class);

        // Upaya mengubah kuantitas transaksi yang sudah posted harus ditolak
        $mutation->quantity = 999;
        $mutation->save();
    }

    public function test_posted_mutation_cannot_be_deleted(): void
    {
        $mutation = $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 30,
            'transaction_at' => now(),
        ], $this->user);

        $this->expectException(\App\Exceptions\CannotDeletePostedMutationException::class);

        // Upaya menghapus mutasi posted ditolak
        $mutation->delete();
    }

    public function test_service_type_product_cannot_have_stock_mutations(): void
    {
        $this->expectException(InvalidProductTypeException::class);

        $this->mutationService->postSingleMutation([
            'product_id' => $this->serviceProduct->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 10,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_posting_existing_draft_uses_product_from_draft_and_updates_status(): void
    {
        // Buat draft langsung di database
        $draft = StockMutation::create([
            'product_id' => $this->goodsProduct->id,
            'unit_id' => $this->goodsProduct->unit_id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 45,
            'status' => 'draft',
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);

        $this->assertEquals('draft', $draft->status);
        $this->assertEquals(0, $this->stockService->getCurrentStock($this->goodsProduct->id));

        // Post draft
        $posted = $this->mutationService->postSingleMutation([], $this->user, $draft->id);

        $this->assertEquals('posted', $posted->status);
        $this->assertEquals(45, $this->stockService->getCurrentStock($this->goodsProduct->id));
        $this->assertEquals($this->goodsProduct->id, $posted->product_id);
    }

    public function test_posting_draft_fails_if_status_is_not_draft(): void
    {
        $posted = $this->mutationService->postSingleMutation([
            'product_id' => $this->goodsProduct->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 10,
            'transaction_at' => now(),
        ], $this->user);

        $this->expectException(InvalidMutationStateException::class);

        // Coba memposting ulang transaksi yang sudah berstatus posted
        $this->mutationService->postSingleMutation([], $this->user, $posted->id);
    }
}

