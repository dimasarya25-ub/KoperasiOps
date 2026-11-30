<?php

namespace App\Services;

use App\Exceptions\ActiveTransactionRequiredException;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Generator nomor Bon internal yang atomik per transaction_type dan period (YYYYMM).
 *
 * Service ini wajib dipanggil di dalam transaksi database yang sudah aktif
 * (dimiliki oleh caller seperti SalePostingService) tanpa membuka transaksi
 * atau retry loop bersarang dan tanpa memanggil commit/rollback manual.
 */
class SaleNumberService
{
    /**
     * Pemetaan prefix resmi per nilai enum transaction_type pada tabel sale_number_sequences.
     */
    private const TYPE_PREFIXES = [
        'bon'    => 'BON',
        'direct' => 'SLS',
    ];

    /**
     * Menerbitkan nomor transaksi berikutnya secara atomik dan monotonically increasing.
     *
     * @throws ActiveTransactionRequiredException
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function generateNextNumber(string $transactionType, DateTimeInterface|string $transactionDate): string
    {
        if (DB::transactionLevel() < 1) {
            throw new ActiveTransactionRequiredException(
                'SaleNumberService::generateNextNumber() harus dipanggil di dalam transaksi database yang aktif.'
            );
        }

        if (!array_key_exists($transactionType, self::TYPE_PREFIXES)) {
            throw new InvalidArgumentException(
                "Tipe transaksi '{$transactionType}' tidak valid untuk generator nomor penjualan."
            );
        }

        $period = $this->resolvePeriod($transactionDate);
        $prefix = self::TYPE_PREFIXES[$transactionType];
        $now = now();

        // 1. Kunci baris sequence secara pesimistik terlebih dahulu agar baris yang sudah ada
        // langsung memperoleh X-lock tanpa S->X lock upgrade deadlock dari INSERT IGNORE.
        $sequence = DB::table('sale_number_sequences')
            ->where('transaction_type', $transactionType)
            ->where('period', $period)
            ->lockForUpdate()
            ->first();

        // 2. Jika baris periode belum ada, inisialisasi atomik idempotent lalu kunci barisnya
        if ($sequence === null) {
            DB::table('sale_number_sequences')->insertOrIgnore([
                'transaction_type' => $transactionType,
                'period'           => $period,
                'current_sequence' => 0,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            $sequence = DB::table('sale_number_sequences')
                ->where('transaction_type', $transactionType)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();
        }

        if ($sequence === null) {
            throw new RuntimeException(
                "Baris sequence tidak ditemukan setelah inisialisasi untuk tipe '{$transactionType}' periode '{$period}'."
            );
        }

        // 3. Baca dan naikkan counter sequence
        $nextNumber = (int) $sequence->current_sequence + 1;

        DB::table('sale_number_sequences')
            ->where('id', $sequence->id)
            ->update([
                'current_sequence' => $nextNumber,
                'updated_at'       => $now,
            ]);

        // 4. Bentuk format resmi: PREFIX-YYYYMM-XXXX
        return sprintf('%s-%s-%04d', $prefix, $period, $nextNumber);
    }

    /**
     * Menurunkan periode YYYYMM dari tanggal transaksi Bon (bukan waktu server saat ini).
     *
     * @throws InvalidArgumentException
     */
    private function resolvePeriod(DateTimeInterface|string $transactionDate): string
    {
        if ($transactionDate instanceof DateTimeInterface) {
            return Carbon::instance($transactionDate)->format('Ym');
        }

        $trimmed = trim($transactionDate);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Tanggal transaksi tidak boleh kosong.');
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T].*)?$/', $trimmed, $matches) === 1) {
            if (!checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
                throw new InvalidArgumentException("Tanggal transaksi '{$transactionDate}' tidak valid.");
            }
        }

        try {
            return Carbon::parse($trimmed)->format('Ym');
        } catch (Throwable $e) {
            throw new InvalidArgumentException("Format tanggal transaksi '{$transactionDate}' tidak valid.", 0, $e);
        }
    }
}
