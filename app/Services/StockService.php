<?php

namespace App\Services;

use App\Models\StockMutation;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;

class StockService
{
    /**
     * Mendapatkan saldo stok saat ini untuk produk tertentu.
     * Menggunakan pure transaction ledger yang hanya menghitung status 'posted' dan 'reversed'.
     * Draft dikecualikan mutlak.
     */
    public function getCurrentStock(int $productId): int
    {
        $balance = StockMutation::query()
            ->where('product_id', $productId)
            ->whereIn('status', ['posted', 'reversed'])
            ->selectRaw("
                COALESCE(
                    SUM(
                        CASE
                            WHEN direction = 'in'
                                THEN CAST(quantity AS SIGNED)
                            ELSE -CAST(quantity AS SIGNED)
                        END
                    ),
                    0
                ) as balance
            ")
            ->value('balance');

        return (int) $balance;
    }

    /**
     * Mendapatkan saldo buku produk pada titik waktu kronologis tertentu.
     * Digunakan oleh fitur opname / penyesuaian stok.
     *
     * @param int $productId
     * @param string|DateTimeInterface $timestamp
     * @param int|null $beforeId Tie-breaker jika ada transaksi di timestamp yang sama
     * @return int
     */
    public function getBookBalanceAt(int $productId, string|DateTimeInterface $timestamp, ?int $beforeId = null): int
    {
        $timeStr = ($timestamp instanceof DateTimeInterface)
            ? $timestamp->format('Y-m-d H:i:s')
            : (string) $timestamp;

        $query = StockMutation::query()
            ->where('product_id', $productId)
            ->whereIn('status', ['posted', 'reversed'])
            ->where(function ($q) use ($timeStr, $beforeId) {
                if ($beforeId !== null) {
                    $q->where('transaction_at', '<', $timeStr)
                        ->orWhere(function ($sub) use ($timeStr, $beforeId) {
                            $sub->where('transaction_at', '=', $timeStr)
                                ->where('id', '<', $beforeId);
                        });
                } else {
                    $q->where('transaction_at', '<=', $timeStr);
                }
            });

        $balance = $query->selectRaw("
            COALESCE(
                SUM(
                    CASE
                        WHEN direction = 'in'
                            THEN CAST(quantity AS SIGNED)
                        ELSE -CAST(quantity AS SIGNED)
                    END
                ),
                0
            ) as balance
        ")->value('balance');

        return (int) $balance;
    }

    /**
     * Mengambil seluruh mutasi kronologis untuk produk tertentu.
     * Hanya memasukkan status 'posted' dan 'reversed'.
     *
     * @return Collection<int, StockMutation>
     */
    public function getChronologicalTimeline(int $productId): Collection
    {
        return StockMutation::query()
            ->where('product_id', $productId)
            ->whereIn('status', ['posted', 'reversed'])
            ->orderBy('transaction_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * Menghitung running balance langkah demi langkah untuk setiap mutasi dalam timeline kronologis.
     * Menggunakan aritmetika integer murni tanpa konversi floating-point.
     *
     * @return array<int, array{mutation: StockMutation, running_balance: int}>
     */
    public function calculateRunningBalance(int $productId): array
    {
        $timeline = $this->getChronologicalTimeline($productId);
        $results = [];
        $running = 0;

        foreach ($timeline as $mutation) {
            if ($mutation->direction === 'in') {
                $running += $mutation->quantity;
            } else {
                $running -= $mutation->quantity;
            }

            $results[] = [
                'mutation' => $mutation,
                'running_balance' => $running,
            ];
        }

        return $results;
    }
}

