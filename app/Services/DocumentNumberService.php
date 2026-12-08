<?php

namespace App\Services;

use App\Exceptions\ActiveTransactionRequiredException;
use App\Exceptions\DuplicateDocumentNumberException;
use App\Exceptions\InvalidDocumentSequenceException;
use App\Models\DocumentNumberRegistry;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Pengelola registrasi nomor dokumen penagihan koperasi (`TBD-07 DECIDED`).
 *
 * Ketentuan resmi:
 * - Prefix resmi: `TLA/KSC/` + 3 digit manual (`001`–`999`), boleh melompat.
 * - Periode penomoran: Januari–Desember per tahun kalender (`document_year`).
 * - Nota Tagihan (`invoice`) dan Surat Pengantar (`cover_letter`) berbagi
 *   satu registry keunikan tahunan (`document_number_registries`).
 * - Nomor yang sudah diterbitkan bersifat permanen dan tidak boleh dipakai ulang.
 */
class DocumentNumberService
{
    public const OFFICIAL_PREFIX = 'TLA/KSC/';
    public const MIN_SEQUENCE = 1;
    public const MAX_SEQUENCE = 999;

    /**
     * Jenis dokumen yang berbagi kelompok penomoran tahunan resmi.
     *
     * @var array<int, string>
     */
    public const SUPPORTED_DOCUMENT_TYPES = ['invoice', 'cover_letter'];

    /**
     * Pola format tampilan legacy untuk `generateNextNumber()` yang kini terdeprekasi.
     */
    private const LEGACY_FORMAT_PREFIXES = [
        'invoice'      => 'Tla./KSC/',
        'cover_letter' => 'TLA/KSC/',
    ];

    /**
     * Memvalidasi input 3 digit nomor manual (`001`–`999`) secara ketat tanpa menghapus leading zero.
     *
     * @throws InvalidDocumentSequenceException
     */
    public function validateManualSequenceInput(mixed $sequenceInput): string
    {
        if (!is_string($sequenceInput)) {
            throw new InvalidDocumentSequenceException(
                'Nomor urut dokumen harus berupa teks tepat 3 digit angka (001–999).'
            );
        }

        if (preg_match('/^\d{3}$/', $sequenceInput) !== 1) {
            throw new InvalidDocumentSequenceException(
                'Format nomor dokumen tidak valid. Masukkan tepat 3 digit angka (001–999), contoh: 005.'
            );
        }

        $numericValue = (int) $sequenceInput;
        if ($numericValue < self::MIN_SEQUENCE || $numericValue > self::MAX_SEQUENCE) {
            throw new InvalidDocumentSequenceException(
                'Nomor urut dokumen harus berada di antara 001 sampai 999.'
            );
        }

        return $sequenceInput;
    }

    /**
     * Mengambil tahun dokumen (Januari–Desember) secara otoritatif dari tanggal dokumen.
     *
     * @throws InvalidDocumentSequenceException
     */
    public function resolveDocumentYear(CarbonInterface|string|null $documentDate): int
    {
        if ($documentDate instanceof CarbonInterface) {
            $year = (int) $documentDate->format('Y');
            $this->assertSupportedYear($year);

            return $year;
        }

        if (!is_string($documentDate) || preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($documentDate)) !== 1) {
            throw new InvalidDocumentSequenceException(
                'Tanggal dokumen tidak valid sehingga tahun penomoran tidak dapat ditentukan.'
            );
        }

        $trimmed = trim($documentDate);
        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $trimmed, 'Asia/Jakarta');
        } catch (Throwable) {
            $parsed = false;
        }

        if (!$parsed || $parsed->format('Y-m-d') !== $trimmed) {
            throw new InvalidDocumentSequenceException(
                "Tanggal dokumen '{$trimmed}' tidak valid untuk penentuan tahun penomoran."
            );
        }

        $year = (int) $parsed->format('Y');
        $this->assertSupportedYear($year);

        return $year;
    }

    public function formatManualNumber(string $threeDigitSequence): string
    {
        $normalized = $this->validateManualSequenceInput($threeDigitSequence);

        return self::OFFICIAL_PREFIX . $normalized;
    }

    /**
     * Mendaftarkan nomor dokumen manual secara atomik ke `document_number_registries`
     * di dalam transaksi DB aktif, menjamin keunikan per tahun lintas Nota & Surat.
     *
     * @throws ActiveTransactionRequiredException
     * @throws InvalidDocumentSequenceException
     * @throws DuplicateDocumentNumberException
     * @throws InvalidArgumentException
     */
    public function claimManualNumber(
        string $documentType,
        int $documentYear,
        mixed $sequenceInput,
        ?int $invoiceId = null,
        ?User $user = null,
        ?CarbonInterface $issuedAt = null,
        ?string $referenceLabel = null,
        string $sourceType = 'application_invoice'
    ): DocumentNumberRegistry {
        if (DB::transactionLevel() < 1) {
            throw new ActiveTransactionRequiredException(
                'DocumentNumberService::claimManualNumber() harus dipanggil di dalam transaksi database yang aktif.'
            );
        }

        if (!in_array($documentType, self::SUPPORTED_DOCUMENT_TYPES, true)) {
            throw new InvalidArgumentException(
                "Tipe dokumen '{$documentType}' tidak didukung oleh DocumentNumberService."
            );
        }

        $this->assertSupportedYear($documentYear);

        $threeDigitCode = $this->validateManualSequenceInput($sequenceInput);
        $sequenceNumber = (int) $threeDigitCode;
        $formattedNumber = self::OFFICIAL_PREFIX . $threeDigitCode;

        // Pra-pemeriksaan di dalam transaksi untuk pesan konflik kontekstual
        $existing = DocumentNumberRegistry::query()
            ->where('document_year', $documentYear)
            ->where('sequence_number', $sequenceNumber)
            ->first();

        if ($existing !== null) {
            throw new DuplicateDocumentNumberException(
                "Nomor {$formattedNumber} sudah digunakan pada tahun {$documentYear}. Silakan masukkan nomor lain."
            );
        }

        try {
            return DocumentNumberRegistry::create([
                'document_year'    => $documentYear,
                'sequence_number'  => $sequenceNumber,
                'formatted_number' => $formattedNumber,
                'document_type'    => $documentType,
                'invoice_id'       => $invoiceId,
                'reference_label'  => $referenceLabel,
                'source_type'      => $sourceType,
                'issued_by'        => $user?->id,
                'issued_at'        => $issuedAt ?? now(),
            ]);
        } catch (QueryException $e) {
            if ($this->isRegistryDuplicateConstraint($e)) {
                throw new DuplicateDocumentNumberException(
                    "Nomor {$formattedNumber} sudah digunakan pada tahun {$documentYear}. Silakan masukkan nomor lain.",
                    0,
                    $e
                );
            }

            throw $e;
        }
    }

    /**
     * Daftar ringkasan nomor yang sudah terdaftar pada tahun tertentu (urut menaik)
     * sebagai informasi bantu UI tanpa memaksa urutan berikutnya.
     *
     * @return array<int, array{sequence_number: int, code: string, formatted_number: string, document_type: string}>
     */
    public function getUsedNumbersSummaryForYear(int $documentYear): array
    {
        $this->assertSupportedYear($documentYear);

        return DocumentNumberRegistry::query()
            ->where('document_year', $documentYear)
            ->orderBy('sequence_number', 'asc')
            ->get(['sequence_number', 'formatted_number', 'document_type'])
            ->map(function (DocumentNumberRegistry $row): array {
                return [
                    'sequence_number'  => (int) $row->sequence_number,
                    'code'             => str_pad((string) $row->sequence_number, 3, '0', STR_PAD_LEFT),
                    'formatted_number' => (string) $row->formatted_number,
                    'document_type'    => (string) $row->document_type,
                ];
            })
            ->all();
    }

    /**
     * @deprecated Digantikan oleh `claimManualNumber()` sesuai keputusan `TBD-07 DECIDED` (02 Des 2026).
     * Dipertahankan khusus untuk kompatibilitas kode/histori `document_number_sequences`; tidak dipakai pada penerbitan invoice baru.
     *
     * @throws ActiveTransactionRequiredException
     * @throws InvalidDocumentSequenceException
     * @throws InvalidArgumentException
     */
    public function generateNextNumber(
        string $documentType = 'invoice',
        ?string $sequenceKey = null,
        ?string $period = null
    ): string {
        if (DB::transactionLevel() < 1) {
            throw new ActiveTransactionRequiredException(
                'DocumentNumberService::generateNextNumber() harus dipanggil di dalam transaksi database yang aktif.'
            );
        }

        if (!array_key_exists($documentType, self::LEGACY_FORMAT_PREFIXES)) {
            throw new InvalidArgumentException(
                "Tipe dokumen '{$documentType}' tidak didukung oleh DocumentNumberService."
            );
        }

        $normalizedKey = $this->normalizeOptionalFilter($sequenceKey, 'sequence_key');
        $normalizedPeriod = $this->normalizeOptionalFilter($period, 'sequence_period');

        $query = DB::table('document_number_sequences');

        if ($normalizedKey !== null) {
            $query->where('sequence_key', $normalizedKey);
        }

        if ($normalizedPeriod !== null) {
            $query->where('period', $normalizedPeriod);
        }

        $rows = $query->orderBy('id', 'asc')->lockForUpdate()->get();

        if ($rows->isEmpty()) {
            throw new InvalidDocumentSequenceException(
                'Konfigurasi shared sequence nomor dokumen belum tersedia pada document_number_sequences.'
            );
        }

        if ($rows->count() > 1) {
            throw new InvalidDocumentSequenceException(
                'Konfigurasi shared sequence nomor dokumen ambigu (lebih dari satu baris aktif).'
            );
        }

        $sequence = $rows->first();
        $current = (int) $sequence->current_sequence;

        if ($current < 0) {
            throw new InvalidDocumentSequenceException(
                "Nilai counter sequence [{$sequence->id}] tidak valid ({$current})."
            );
        }

        $nextNumber = $current + 1;
        $formatted = self::LEGACY_FORMAT_PREFIXES[$documentType] . $nextNumber;

        if (strlen($formatted) > 50) {
            throw new InvalidDocumentSequenceException(
                'Nomor dokumen hasil format melebihi kapasitas maksimal kolom invoice_number (50 karakter).'
            );
        }

        DB::table('document_number_sequences')
            ->where('id', $sequence->id)
            ->update([
                'current_sequence' => $nextNumber,
                'updated_at'       => now(),
            ]);

        return $formatted;
    }

    private function assertSupportedYear(int $year): void
    {
        if ($year < 2000 || $year > 2100) {
            throw new InvalidDocumentSequenceException(
                "Tahun dokumen '{$year}' berada di luar rentang tahun kalender yang didukung (2000–2100)."
            );
        }
    }

    private function isRegistryDuplicateConstraint(QueryException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'uq_doc_reg_year_seq')
            || str_contains($message, 'uq_doc_reg_year_formatted')
            || str_contains($message, 'uq_doc_reg_type_invoice')
            || str_contains($message, 'document_number_registries.document_year');
    }

    private function normalizeOptionalFilter(?string $value, string $fieldName): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            throw new InvalidDocumentSequenceException("Parameter {$fieldName} tidak boleh berupa string kosong.");
        }

        return $trimmed;
    }
}
