<?php

namespace Tests\Feature\Inventory;

use App\Exceptions\AlreadyReversedException;
use App\Exceptions\CannotReverseReversalException;
use App\Exceptions\InvalidMutationStateException;
use App\Exceptions\StockInsufficientException;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMutation;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockMutationService;
use App\Services\StockService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockReversalTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Product $product;
    protected Supplier $supplier;
    protected StockService $stockService;
    protected StockMutationService $mutationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->supplier = Supplier::create(['name' => 'Supplier Reversal']);
        $category = Category::create(['name' => 'Kategori Reversal']);
        $unit = Unit::create(['name' => 'Dus', 'symbol' => 'dus']);

        $this->product = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Teh Celup',
            'type' => 'goods',
            'min_stock' => 5,
        ]);

        $this->stockService = app(StockService::class);
        $this->mutationService = app(StockMutationService::class);
    }

    public function test_reversal_creates_contra_entry_with_opposite_direction_and_posted_status(): void
    {
        // Transaksi asli: masuk 50
        $original = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'supplier_id' => $this->supplier->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        // Eksekusi reversal
        $contra = $this->mutationService->reverseTransaction(
            $original->id,
            'Salah input faktur ganda',
            $this->user
        );

        $this->assertEquals('posted', $contra->status);
        $this->assertEquals('reversal', $contra->mutation_type);
        $this->assertEquals('out', $contra->direction); // Kebalikan dari 'in'
        $this->assertEquals(50, $contra->quantity);
        $this->assertEquals($original->id, $contra->reversal_of_id);
        $this->assertStringContainsString('Salah input faktur ganda', $contra->reason);
        $this->assertEquals(0, $this->stockService->getCurrentStock($this->product->id));
    }

    public function test_original_transaction_status_becomes_reversed_after_contra_entry(): void
    {
        $original = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 30,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        $this->assertEquals('posted', $original->status);

        $this->mutationService->reverseTransaction(
            $original->id,
            'Pembatalan transaksi',
            $this->user
        );

        $original->refresh();
        $this->assertEquals('reversed', $original->status);
    }

    public function test_contra_entry_has_null_batch_uuid_and_is_decoupled_from_purchase_batch(): void
    {
        // Buat batch purchase
        $batch = $this->mutationService->postBatchPurchase([
            'supplier_id' => $this->supplier->id,
            'reference_number' => 'BATCH-REV-001',
            'transaction_at' => now()->subDay(),
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 40],
            ],
        ], $this->user);

        $original = $batch['mutations'][0];
        $this->assertNotNull($original->batch_uuid);

        // Reversal atas transaksi di dalam batch
        $contra = $this->mutationService->reverseTransaction(
            $original->id,
            'Barang dikembalikan ke supplier karena cacat',
            $this->user
        );

        // Contra-entry reversal WAJIB memiliki batch_uuid = null
        $this->assertNull($contra->batch_uuid);

        // Query pencarian batch_uuid hanya menghasilkan 1 baris (original), contra-entry tidak masuk
        $batchRows = StockMutation::where('batch_uuid', $batch['batch_uuid'])->get();
        $this->assertCount(1, $batchRows);
        $this->assertEquals($original->id, $batchRows[0]->id);
    }

    public function test_contra_entry_is_linked_exclusively_via_reversal_of_id(): void
    {
        $original = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 25,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        $contra = $this->mutationService->reverseTransaction($original->id, 'Koreksi faktur', $this->user);

        $this->assertEquals($original->id, $contra->reversalOf->id);
        $this->assertEquals($contra->id, $original->reversal->id);
    }

    public function test_reversed_original_transaction_is_still_included_in_ledger_balance(): void
    {
        // Transaksi 1: masuk 100
        $t1 = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 100,
            'transaction_at' => now()->subDays(3),
        ], $this->user);

        // Transaksi 2: masuk 50
        $t2 = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => now()->subDays(2),
        ], $this->user);

        // Reversal atas Transaksi 2
        $this->mutationService->reverseTransaction($t2->id, 'Reversal t2', $this->user);

        // Verifikasi bahwa t2 (status = reversed) TETAP ada di ledger dan dihitung (+100 + 50 - 50 = 100)
        // Jika t2 diabaikan dari query, maka saldo menjadi 100 - 50 = 50 (salah!).
        $this->assertEquals(100, $this->stockService->getCurrentStock($this->product->id));

        // Pastikan t2 statusnya 'reversed' di database
        $this->assertDatabaseHas('stock_mutations', [
            'id' => $t2->id,
            'status' => 'reversed',
        ]);
    }

    public function test_reversal_preserves_historical_balance_before_the_reversal_date(): void
    {
        $d1 = now()->subDays(3);
        $d2 = now()->subDays(2);
        $d3 = now(); // waktu reversal

        $t1 = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 100,
            'transaction_at' => $d1,
        ], $this->user);

        $t2 = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => $d2,
        ], $this->user);

        // Saldo saat d2: 150
        $this->assertEquals(150, $this->stockService->getBookBalanceAt($this->product->id, $d2));

        // Eksekusi reversal di waktu d3 (now)
        $this->mutationService->reverseTransaction($t2->id, 'Pembalikan di hari ini', $this->user);

        // Saldo historis di masa lampau (d2) TETAP 150! Tidak terhapus atau berubah di masa lalu.
        $this->assertEquals(150, $this->stockService->getBookBalanceAt($this->product->id, $d2));

        // Saldo saat ini (setelah reversal d3): 100
        $this->assertEquals(100, $this->stockService->getCurrentStock($this->product->id));
    }

    public function test_reversing_non_posted_transaction_is_rejected(): void
    {
        $draft = StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 10,
            'status' => 'draft',
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);

        $this->expectException(InvalidMutationStateException::class);

        $this->mutationService->reverseTransaction($draft->id, 'Coba reverse draft', $this->user);
    }

    public function test_reversing_a_reversal_contra_entry_is_blocked(): void
    {
        $orig = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 10,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        $contra = $this->mutationService->reverseTransaction($orig->id, 'Reversal pertama', $this->user);

        $this->expectException(CannotReverseReversalException::class);

        // Mencoba membalik contra-entry diblokir
        $this->mutationService->reverseTransaction($contra->id, 'Coba reverse contra entry', $this->user);
    }

    public function test_double_reversal_is_prevented_by_service_validation(): void
    {
        $orig = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 10,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        $this->mutationService->reverseTransaction($orig->id, 'Reversal pertama', $this->user);

        $this->expectException(InvalidMutationStateException::class);

        // Upaya kedua melempar exception karena status sudah 'reversed' (bukan 'posted')
        $this->mutationService->reverseTransaction($orig->id, 'Reversal kedua', $this->user);
    }

    public function test_database_unique_constraint_blocks_concurrent_duplicate_reversal(): void
    {
        $orig = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 10,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        // Reversal pertama berhasil
        $this->mutationService->reverseTransaction($orig->id, 'Reversal pertama', $this->user);

        // Simulasi race condition jika pengecekan aplikasi dilewati dan insert langsung terjadi
        $this->expectException(QueryException::class);

        StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'reversal',
            'direction' => 'out',
            'quantity' => 10,
            'status' => 'posted',
            'reversal_of_id' => $orig->id, // Duplikasi reversal_of_id di level DB!
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);
    }

    public function test_reversal_fails_if_it_causes_negative_stock_balance(): void
    {
        // Masuk 50
        $purchase = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => now()->subDays(2),
        ], $this->user);

        // Keluar 40 (sisa saldo 10)
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'internal_use',
            'direction' => 'out',
            'quantity' => 40,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        // Coba balik pembelian 50 (padahal sisa stok hanya 10, jika dibalik stok jadi -40)
        $this->expectException(StockInsufficientException::class);

        $this->mutationService->reverseTransaction($purchase->id, 'Coba balik pembelian saat barang sudah terpakai', $this->user);
    }
}
