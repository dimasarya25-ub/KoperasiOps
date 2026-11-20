<?php

namespace App\Services;

use App\Exceptions\AlreadyReversedException;
use App\Exceptions\CannotReverseReversalException;
use App\Exceptions\DuplicateInitialStockException;
use App\Exceptions\DuplicateProductInBatchException;
use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidMutationDirectionException;
use App\Exceptions\InvalidMutationStateException;
use App\Exceptions\InvalidProductTypeException;
use App\Exceptions\StockInsufficientException;
use App\Models\Product;
use App\Models\StockMutation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class StockMutationService
{
    /**
     * Whitelist pemetaan arah mutasi yang sah per mutation_type.
     */
    private const ALLOWED_DIRECTIONS = [
        'purchase'      => ['in'],
        'sale'          => ['out'],
        'adjustment'    => ['in', 'out'],
        'internal_use'  => ['out'],
        'donation'      => ['out'],
        'initial_stock' => ['in'],
        'reversal'      => ['in', 'out'],
    ];

    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Memvalidasi kepatuhan arah (direction) terhadap tipe mutasi (mutation_type).
     *
     * @throws InvalidMutationDirectionException
     */
    public function validateDirectionConsistency(string $mutationType, string $direction): void
    {
        $allowed = self::ALLOWED_DIRECTIONS[$mutationType] ?? [];

        if (!in_array($direction, $allowed, true)) {
            throw new InvalidMutationDirectionException(
                "Tipe mutasi '{$mutationType}' tidak kompatibel dengan arah '{$direction}'. " .
                "Arah yang diizinkan: " . implode(', ', $allowed) . "."
            );
        }
    }

    /**
     * Memvalidasi bahwa produk belum pernah memiliki initial_stock dalam siklus hidupnya.
     * Status draft, posted, maupun reversed tetap dihitung sebagai pernah ada.
     *
     * @throws DuplicateInitialStockException
     */
    public function validateInitialStockUniqueness(Product $product, ?int $exceptId = null): void
    {
        $query = StockMutation::query()
            ->where('product_id', $product->id)
            ->where('mutation_type', 'initial_stock')
            ->whereIn('status', ['draft', 'posted', 'reversed']);

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        if ($query->exists()) {
            throw new DuplicateInitialStockException(
                "Produk [{$product->code}] {$product->name} sudah pernah memiliki saldo awal (initial_stock). " .
                "Gunakan modul Penyesuaian Stok (Adjustment) untuk melakukan koreksi."
            );
        }
    }

    /**
     * Memvalidasi bahwa produk memenuhi syarat untuk transaksi persediaan:
     * bertipe goods, berstatus aktif, dan belum dihapus (soft-deleted).
     *
     * @throws InvalidProductTypeException|InactiveProductException
     */
    public function validateProductEligibility(Product $product): void
    {
        if ($product->trashed()) {
            throw new InactiveProductException("Produk [{$product->code}] {$product->name} telah dihapus.");
        }

        if ($product->type !== 'goods') {
            throw new InvalidProductTypeException("Produk bertipe service tidak dapat memiliki mutasi stok.");
        }

        if (!$product->is_active) {
            throw new InactiveProductException("Produk [{$product->code}] {$product->name} berstatus tidak aktif.");
        }
    }

    /**
     * Memposting mutasi tunggal (Stock In, Stock Out, atau posting draft yang ada).
     *
     * @param array $payload
     * @param User $user
     * @param int|null $draftId
     * @return StockMutation
     * @throws StockInsufficientException|InvalidProductTypeException|InvalidMutationStateException
     */
    public function postSingleMutation(array $payload, User $user, ?int $draftId = null): StockMutation
    {
        return DB::transaction(function () use ($payload, $user, $draftId) {
            if ($draftId !== null) {
                // Kunci draft terlebih dahulu
                $mutation = StockMutation::lockForUpdate()->findOrFail($draftId);

                if ($mutation->status !== 'draft') {
                    throw new InvalidMutationStateException("Hanya draft yang dapat diposting.");
                }

                // Membaca identitas produk dari draft di database, bukan mempercayai request
                $product = Product::withTrashed()->lockForUpdate()->findOrFail($mutation->product_id);

                $this->validateProductEligibility($product);

                $this->validateDirectionConsistency($mutation->mutation_type, $mutation->direction);

                if ($mutation->quantity <= 0) {
                    throw new InvalidArgumentException("Kuantitas mutasi harus lebih besar dari nol.");
                }

                if ($mutation->mutation_type === 'initial_stock') {
                    $this->validateInitialStockUniqueness($product, $mutation->id);
                }
            } else {
                $productId = $payload['product_id'] ?? null;
                if (!$productId) {
                    throw new InvalidArgumentException("product_id wajib diisi.");
                }

                $product = Product::withTrashed()->lockForUpdate()->findOrFail($productId);

                $this->validateProductEligibility($product);

                $quantity = (int) ($payload['quantity'] ?? 0);
                if ($quantity <= 0) {
                    throw new InvalidArgumentException("Kuantitas mutasi harus lebih besar dari nol.");
                }

                $mutationType = $payload['mutation_type'] ?? '';
                $direction = $payload['direction'] ?? '';
                $this->validateDirectionConsistency($mutationType, $direction);

                if ($mutationType === 'initial_stock') {
                    $this->validateInitialStockUniqueness($product);
                }

                // Buat kandidat sebagai draft
                $mutation = StockMutation::create([
                    'product_id'       => $product->id,
                    'unit_id'          => $product->unit_id,
                    'supplier_id'      => $payload['supplier_id'] ?? null,
                    'mutation_type'    => $mutationType,
                    'direction'        => $direction,
                    'quantity'         => $quantity,
                    'status'           => 'draft',
                    'reference_number' => $payload['reference_number'] ?? null,
                    'batch_uuid'       => null,
                    'reason'           => $payload['reason'] ?? null,
                    'notes'            => $payload['notes'] ?? null,
                    'transaction_at'   => $payload['transaction_at'],
                    'created_by'       => $user->id,
                ]);
            }

            // Validasi simulasi timeline kronologis
            $this->validateTimelineRunningBalance($product->id, $mutation->id);

            // Finalisasi posting
            $mutation->status    = 'posted';
            $mutation->posted_at = now();
            $mutation->posted_by = $user->id;
            $mutation->save();

            return $mutation;
        }, 3);
    }

    /**
     * Memposting faktur pembelian multi-produk secara atomik (Batch Purchase).
     *
     * @param array $batchPayload
     * @param User $user
     * @return array{batch_uuid: string, count: int, mutations: array<StockMutation>}
     * @throws DuplicateProductInBatchException|InvalidProductTypeException|StockInsufficientException
     */
    public function postBatchPurchase(array $batchPayload, User $user): array
    {
        $items = $batchPayload['items'] ?? [];
        if (empty($items)) {
            throw new InvalidArgumentException("Daftar barang pada batch pembelian tidak boleh kosong.");
        }

        // Validasi produk duplikat dalam batch sebelum transaksi
        $productIds = array_column($items, 'product_id');
        if (count($productIds) !== count(array_unique($productIds))) {
            throw new DuplicateProductInBatchException(
                "Setiap produk hanya boleh dicantumkan satu kali per dokumen pembelian. " .
                "Gabungkan kuantitas untuk produk yang sama."
            );
        }

        foreach ($items as $item) {
            $qty = (int) ($item['quantity'] ?? 0);
            if ($qty <= 0) {
                throw new InvalidArgumentException("Kuantitas barang pada batch harus lebih besar dari nol.");
            }
        }

        return DB::transaction(function () use ($batchPayload, $items, $productIds, $user) {
            // Kunci seluruh produk secara konsisten dengan urutan product_id ASC (Mencegah Deadlock)
            $sortedIds = $productIds;
            sort($sortedIds);

            $products = Product::withTrashed()
                ->whereIn('id', $sortedIds)
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($sortedIds as $pid) {
                if (!isset($products[$pid])) {
                    throw new InvalidArgumentException("Produk #{$pid} tidak ditemukan.");
                }
                $this->validateProductEligibility($products[$pid]);
            }

            $batchUuid = (string) Str::uuid();
            $createdMutations = [];

            // Buat baris draft untuk setiap produk
            foreach ($items as $item) {
                $prod = $products[$item['product_id']];
                $m = StockMutation::create([
                    'product_id'       => $prod->id,
                    'unit_id'          => $prod->unit_id,
                    'supplier_id'      => $batchPayload['supplier_id'] ?? null,
                    'mutation_type'    => 'purchase',
                    'direction'        => 'in',
                    'quantity'         => (int) $item['quantity'],
                    'status'           => 'draft',
                    'reference_number' => $batchPayload['reference_number'] ?? null,
                    'batch_uuid'       => $batchUuid,
                    'reason'           => $batchPayload['reason'] ?? null,
                    'notes'            => $item['notes'] ?? ($batchPayload['notes'] ?? null),
                    'transaction_at'   => $batchPayload['transaction_at'],
                    'created_by'       => $user->id,
                ]);
                $createdMutations[] = $m;
            }

            // Validasi timeline per produk (Atomic all-or-nothing)
            foreach ($createdMutations as $candidate) {
                $this->validateTimelineRunningBalance($candidate->product_id, $candidate->id);
            }

            // Finalisasi update batch ke status posted
            $now = now();
            foreach ($createdMutations as $m) {
                $m->status    = 'posted';
                $m->posted_at = $now;
                $m->posted_by = $user->id;
                $m->save();
            }

            return [
                'batch_uuid' => $batchUuid,
                'count'      => count($createdMutations),
                'mutations'  => $createdMutations,
            ];
        }, 3);
    }

    /**
     * Memposting penyesuaian stok opname fisik.
     *
     * @param array $payload
     * @param User $user
     * @return array{adjusted: bool, message?: string, delta: int, mutation?: StockMutation}
     * @throws InvalidProductTypeException|StockInsufficientException
     */
    public function postStockAdjustment(array $payload, User $user): array
    {
        $productId = $payload['product_id'] ?? null;
        if (!$productId) {
            throw new InvalidArgumentException("product_id wajib diisi.");
        }

        $physicalQty = (int) ($payload['physical_quantity'] ?? -1);
        if ($physicalQty < 0) {
            throw new InvalidArgumentException("Kuantitas fisik opname tidak boleh negatif.");
        }

        $reason = trim((string) ($payload['reason'] ?? ''));
        if ($reason === '') {
            throw new InvalidArgumentException("Alasan penyesuaian stok (reason) wajib diisi.");
        }

        $opnameAt = $payload['opname_at'] ?? null;
        if (!$opnameAt) {
            throw new InvalidArgumentException("Waktu opname fisik (opname_at) wajib diisi.");
        }

        return DB::transaction(function () use ($productId, $physicalQty, $reason, $opnameAt, $payload, $user) {
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($productId);

            $this->validateProductEligibility($product);

            // Hitung saldo buku pada titik waktu opname
            $bookBalance = $this->stockService->getBookBalanceAt($product->id, $opnameAt);

            // Hitung delta
            $adjustmentDelta = $physicalQty - $bookBalance;

            // Jika fisik == buku -> No-Op
            if ($adjustmentDelta === 0) {
                return [
                    'adjusted' => false,
                    'message'  => "Stok fisik ({$physicalQty}) sesuai dengan saldo buku. Tidak ada penyesuaian yang dibuat.",
                    'delta'    => 0,
                ];
            }

            $direction = ($adjustmentDelta > 0) ? 'in' : 'out';
            $quantity  = abs($adjustmentDelta);

            // Buat draft mutasi penyesuaian
            $mutation = StockMutation::create([
                'product_id'       => $product->id,
                'unit_id'          => $product->unit_id,
                'supplier_id'      => null,
                'mutation_type'    => 'adjustment',
                'direction'        => $direction,
                'quantity'         => $quantity,
                'status'           => 'draft',
                'reference_number' => null,
                'batch_uuid'       => null,
                'reason'           => $reason,
                'notes'            => $payload['notes'] ?? null,
                'transaction_at'   => $opnameAt,
                'created_by'       => $user->id,
            ]);

            // Validasi bahwa delta penyesuaian tidak menyebabkan saldo negatif di timeline sesudahnya
            $this->validateTimelineRunningBalance($product->id, $mutation->id);

            // Finalisasi posting
            $mutation->status    = 'posted';
            $mutation->posted_at = now();
            $mutation->posted_by = $user->id;
            $mutation->save();

            return [
                'adjusted' => true,
                'delta'    => $adjustmentDelta,
                'mutation' => $mutation,
            ];
        }, 3);
    }

    /**
     * Alias untuk postStockAdjustment demi fleksibilitas pemanggilan domain service.
     *
     * @param array $payload
     * @param User $user
     * @return array{adjusted: bool, message?: string, delta: int, mutation?: StockMutation}
     */
    public function adjustStock(array $payload, User $user): array
    {
        return $this->postStockAdjustment($payload, $user);
    }

    /**
     * Membalik transaksi yang sudah diposting dengan contra-entry.
     *
     * @param int $originalId
     * @param string $reason
     * @param User $user
     * @return StockMutation Contra-entry yang dibuat
     * @throws InvalidMutationStateException|CannotReverseReversalException|AlreadyReversedException|StockInsufficientException
     */
    public function reverseTransaction(int $originalId, string $reason, User $user): StockMutation
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException("Alasan reversal (reason) wajib diisi.");
        }

        return DB::transaction(function () use ($originalId, $trimmedReason, $user) {
            // Strict Lock Order: Level 1 Product -> Level 2 Original Mutation
            $rawOriginal = StockMutation::findOrFail($originalId);
            $product     = Product::lockForUpdate()->findOrFail($rawOriginal->product_id);
            $original    = StockMutation::lockForUpdate()->findOrFail($originalId);

            if ($original->status !== 'posted') {
                throw new InvalidMutationStateException("Hanya transaksi berstatus 'posted' yang dapat dibalik.");
            }

            if ($original->mutation_type === 'reversal') {
                throw new CannotReverseReversalException("Transaksi pembalik (reversal) tidak dapat dibalik kembali.");
            }

            if (StockMutation::where('reversal_of_id', $original->id)->exists()) {
                throw new AlreadyReversedException("Transaksi #{$original->id} sudah pernah dibalik sebelumnya.");
            }

            $contraDirection = ($original->direction === 'in') ? 'out' : 'in';

            // Contra-entry wajib batch_uuid = null
            $contraEntry = StockMutation::create([
                'product_id'       => $original->product_id,
                'unit_id'          => $original->unit_id,
                'supplier_id'      => $original->supplier_id,
                'mutation_type'    => 'reversal',
                'direction'        => $contraDirection,
                'quantity'         => $original->quantity,
                'status'           => 'draft',
                'reference_number' => $original->reference_number,
                'batch_uuid'       => null,
                'reason'           => "Reversal Transaksi #{$original->id}: {$trimmedReason}",
                'notes'            => $original->notes,
                'transaction_at'   => now(),
                'reversal_of_id'   => $original->id,
                'created_by'       => $user->id,
            ]);

            // Validasi timeline dengan contraEntry
            $this->validateTimelineRunningBalance($product->id, $contraEntry->id);

            // Simpan contra-entry sebagai posted
            $contraEntry->status    = 'posted';
            $contraEntry->posted_at = now();
            $contraEntry->posted_by = $user->id;
            $contraEntry->save();

            // Tandai transaksi asli sebagai reversed
            $original->status = 'reversed';
            $original->save();

            return $contraEntry;
        }, 3);
    }

    /**
     * Memvalidasi bahwa seluruh urutan kronologis timeline tidak pernah mengalami saldo negatif.
     * Mengikutsertakan seluruh transaksi 'posted', 'reversed', dan kandidat yang sedang diproses.
     *
     * @throws StockInsufficientException
     */
    protected function validateTimelineRunningBalance(int $productId, int $candidateId): void
    {
        $timeline = StockMutation::query()
            ->where('product_id', $productId)
            ->where(function ($q) use ($candidateId) {
                $q->whereIn('status', ['posted', 'reversed'])
                  ->orWhere('id', $candidateId);
            })
            ->orderBy('transaction_at', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get(['id', 'direction', 'quantity', 'transaction_at']);

        $running = 0;
        foreach ($timeline as $item) {
            $running = ($item->direction === 'in')
                ? ($running + $item->quantity)
                : ($running - $item->quantity);

            if ($running < 0) {
                $dateStr = ($item->transaction_at instanceof \DateTimeInterface)
                    ? $item->transaction_at->format('Y-m-d H:i:s')
                    : (string) $item->transaction_at;

                throw new StockInsufficientException(
                    "Saldo persediaan tidak mencukupi pada kronologi transaksi tanggal: {$dateStr} (saldo berjalan: {$running})."
                );
            }
        }
    }
}

