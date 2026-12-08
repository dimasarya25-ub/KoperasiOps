<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('invoices', 'document_year')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->unsignedSmallInteger('document_year')
                    ->nullable()
                    ->after('invoice_number');
            });
        }

        // 1. Backfill non-destruktif untuk invoice historis bernomor yang sudah ada di database
        $numberedInvoices = DB::table('invoices')
            ->whereNotNull('invoice_number')
            ->orderBy('id', 'asc')
            ->get(['id', 'invoice_number', 'invoice_date', 'issued_by', 'issued_at', 'created_at']);

        $now = now();

        foreach ($numberedInvoices as $invoice) {
            $documentYear = $this->extractStrictYear($invoice->invoice_date, (int) $invoice->id);
            $sequenceNumber = $this->extractHistoricalSequenceNumber((string) $invoice->invoice_number, (int) $invoice->id);

            DB::table('invoices')
                ->where('id', $invoice->id)
                ->update(['document_year' => $documentYear]);

            $existingRegistry = DB::table('document_number_registries')
                ->where('document_year', $documentYear)
                ->where('sequence_number', $sequenceNumber)
                ->first();

            if ($existingRegistry !== null) {
                if ((int) ($existingRegistry->invoice_id ?? 0) !== (int) $invoice->id) {
                    throw new RuntimeException(
                        "Potensi duplikasi nomor historis terdeteksi pada tahun {$documentYear} untuk nomor urut {$sequenceNumber} (Invoice #{$invoice->id}). Backfill dihentikan."
                    );
                }
                continue;
            }

            DB::table('document_number_registries')->insert([
                'document_year'    => $documentYear,
                'sequence_number'  => $sequenceNumber,
                'formatted_number' => (string) $invoice->invoice_number,
                'document_type'    => 'invoice',
                'invoice_id'       => $invoice->id,
                'reference_label'  => "Backfill invoice historis #{$invoice->id} ({$invoice->invoice_number})",
                'source_type'      => 'historical_invoice_backfill',
                'issued_by'        => $invoice->issued_by,
                'issued_at'        => $invoice->issued_at ?? $invoice->created_at ?? $now,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }

        // 2. Ganti unique constraint global invoice_number menjadi unique gabungan (document_year, invoice_number)
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('invoices_invoice_number_unique');
            $table->index('invoice_number', 'idx_invoices_invoice_number');
            $table->index('document_year', 'idx_invoices_document_year');
            $table->unique(['document_year', 'invoice_number'], 'uq_invoices_year_number');
        });

        // 3. Backfill arsip referensi stakeholder tahun 2026 terverifikasi (tanpa 126 yang belum terverifikasi)
        $verifiedReferences2026 = [
            ['sequence_number' => 122, 'document_type' => 'invoice',      'formatted_number' => 'TLA/KSC/122', 'reference_label' => 'Referensi Arsip Nota Tagihan 122 — KCP Ngunut (28 Oct 2026)'],
            ['sequence_number' => 123, 'document_type' => 'invoice',      'formatted_number' => 'TLA/KSC/123', 'reference_label' => 'Referensi Arsip Nota Tagihan 123 — KCP Bandung Tulungagung'],
            ['sequence_number' => 124, 'document_type' => 'invoice',      'formatted_number' => 'TLA/KSC/124', 'reference_label' => 'Referensi Arsip Nota Tagihan 124 — KCP Trenggalek'],
            ['sequence_number' => 125, 'document_type' => 'invoice',      'formatted_number' => 'TLA/KSC/125', 'reference_label' => 'Referensi Arsip Nota Tagihan 125 — KCU Tulungagung (COP/COL, 28 Oct 2026)'],
            ['sequence_number' => 127, 'document_type' => 'invoice',      'formatted_number' => 'TLA/KSC/127', 'reference_label' => 'Referensi Arsip Nota Tagihan 127 — KCU Tulungagung Multi-Unit (28 Oct 2026)'],
            ['sequence_number' => 128, 'document_type' => 'cover_letter', 'formatted_number' => 'TLA/KSC/128', 'reference_label' => 'Referensi Arsip Surat Pengantar 128 — KCU Tulungagung Fotocopy (29 Oct 2026)'],
            ['sequence_number' => 129, 'document_type' => 'invoice',      'formatted_number' => 'TLA/KSC/129', 'reference_label' => 'Referensi Arsip Nota Tagihan 129 — KCU Tulungagung Air Minum (29 Oct 2026)'],
        ];

        foreach ($verifiedReferences2026 as $ref) {
            $exists = DB::table('document_number_registries')
                ->where('document_year', 2026)
                ->where('sequence_number', $ref['sequence_number'])
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('document_number_registries')->insert([
                'document_year'    => 2026,
                'sequence_number'  => $ref['sequence_number'],
                'formatted_number' => $ref['formatted_number'],
                'document_type'    => $ref['document_type'],
                'invoice_id'       => null,
                'reference_label'  => $ref['reference_label'],
                'source_type'      => 'stakeholder_reference_archive',
                'issued_by'        => null,
                'issued_at'        => null,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('document_number_registries')
            ->whereIn('source_type', ['historical_invoice_backfill', 'stakeholder_reference_archive'])
            ->delete();

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('uq_invoices_year_number');
            $table->dropIndex('idx_invoices_document_year');
            $table->dropIndex('idx_invoices_invoice_number');
            $table->unique('invoice_number', 'invoices_invoice_number_unique');
        });

        if (Schema::hasColumn('invoices', 'document_year')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('document_year');
            });
        }
    }

    private function extractStrictYear(mixed $invoiceDate, int $invoiceId): int
    {
        if (!is_string($invoiceDate) || preg_match('/^(\d{4})-\d{2}-\d{2}$/', trim($invoiceDate), $matches) !== 1) {
            throw new RuntimeException(
                "Tahun dokumen untuk invoice historis #{$invoiceId} tidak dapat dipastikan dari invoice_date. Migrasi dihentikan tanpa menebak."
            );
        }

        $parsed = Carbon::createFromFormat('!Y-m-d', trim($invoiceDate), 'Asia/Jakarta');
        if (!$parsed || $parsed->format('Y-m-d') !== trim($invoiceDate)) {
            throw new RuntimeException(
                "Tanggal invoice_date '{$invoiceDate}' pada invoice historis #{$invoiceId} tidak valid."
            );
        }

        return (int) $matches[1];
    }

    private function extractHistoricalSequenceNumber(string $invoiceNumber, int $invoiceId): int
    {
        $trimmed = trim($invoiceNumber);
        if (preg_match('/^(?:Tla\.|TLA)\s*\/\s*KSC\s*\/\s*(\d+)$/i', $trimmed, $matches) !== 1) {
            throw new RuntimeException(
                "Format nomor invoice historis '{$invoiceNumber}' pada invoice #{$invoiceId} tidak dikenali. Migrasi dihentikan tanpa menebak."
            );
        }

        $number = (int) $matches[1];
        if ($number < 1 || $number > 65535) {
            throw new RuntimeException(
                "Nomor urut '{$matches[1]}' pada invoice historis #{$invoiceId} berada di luar rentang yang didukung."
            );
        }

        return $number;
    }
};

