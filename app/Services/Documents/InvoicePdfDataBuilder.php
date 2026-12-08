<?php

namespace App\Services\Documents;

use App\Exceptions\InvalidInvoiceStateException;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Carbon\Carbon;

/**
 * Pembentuk data read-only PDF Nota Tagihan dari snapshot Invoice dan InvoiceItem Phase 5.
 *
 * Ketentuan ketat P6.1:
 * - Hanya beroperasi pada invoice berstatus 'issued' (menolak 'draft' dan 'cancelled')
 * - Menggunakan snapshot tersimpan pada `invoices` dan `invoice_items` tanpa mengambil ulang
 *   data Bon sumber atau menghitung ulang rumus finansial
 * - Melestarikan NULL sebagai '—' (tidak mengubah NULL menjadi 0)
 * - Mempertahankan identitas unit kerja (`work_unit_name_snapshot`) pada setiap baris item
 * - Tidak mengubah status, nomor, sequence, maupun data database apa pun
 */
class InvoicePdfDataBuilder
{
    /**
     * @var array<int, string>
     */
    private const INDONESIAN_MONTHS = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function __construct(
        protected IndonesianTerbilangFormatter $formatter
    ) {}

    /**
     * @return array<string, mixed>
     *
     * @throws InvalidInvoiceStateException
     */
    public function build(Invoice $invoice): array
    {
        if ($invoice->status !== 'issued') {
            $label = $invoice->invoice_number ?: "Invoice #{$invoice->id}";
            throw new InvalidInvoiceStateException(
                "PDF Nota Tagihan hanya dapat dibuat untuk invoice berstatus 'issued'. {$label} berstatus '{$invoice->status}'."
            );
        }

        if (!$invoice->invoice_number) {
            throw new InvalidInvoiceStateException(
                "Invoice #{$invoice->id} tidak memiliki nomor nota tersimpan sehingga PDF tidak dapat dibuat."
            );
        }

        $invoice->loadMissing([
            'branch',
            'items' => fn ($q) => $q->orderBy('id', 'asc'),
            'items.workUnit',
        ]);

        $rawTotalSelling = $this->rawDecimal($invoice, 'total_selling_amount', required: true);
        $rawTotalCooperative = $this->rawDecimal($invoice, 'total_cooperative_amount', required: false);
        $rawTotalFee = $this->rawDecimal($invoice, 'total_fee_amount', required: false);

        $rows = [];
        $sequence = 1;

        foreach ($invoice->items as $item) {
            /** @var InvoiceItem $item */
            $rawSelling = $this->rawDecimal($item, 'selling_price', required: true);
            $rawSubSelling = $this->rawDecimal($item, 'subtotal_selling_price', required: true);
            $rawCoop = $this->rawDecimal($item, 'cooperative_price', required: false);
            $rawSubCoop = $this->rawDecimal($item, 'subtotal_cooperative_price', required: false);
            $rawSubFee = $this->rawDecimal($item, 'subtotal_fee', required: false);

            $rows[] = [
                'no'                         => $sequence++,
                'item_name'                  => (string) $item->item_name_snapshot,
                'item_type'                  => (string) $item->item_type,
                'quantity_formatted'         => number_format((int) $item->quantity, 0, ',', '.'),
                'unit_name'                  => (string) $item->unit_name_snapshot,
                'selling_price_formatted'    => $this->formatter->formatRupiah($rawSelling, withPrefix: false),
                'subtotal_selling_formatted' => $this->formatter->formatRupiah($rawSubSelling, withPrefix: false),
                'cooperative_price_formatted'    => $this->formatter->formatRupiah($rawCoop, withPrefix: false, nullLabel: '—'),
                'subtotal_cooperative_formatted' => $this->formatter->formatRupiah($rawSubCoop, withPrefix: false, nullLabel: '—'),
                'subtotal_fee_formatted'     => $this->formatter->formatRupiah($rawSubFee, withPrefix: false, nullLabel: '—'),
                'work_unit_name'             => $this->resolveWorkUnitLabel($item),
                'sale_number'                => (string) $item->sale_number_snapshot,
            ];
        }

        $branchName = (string) ($invoice->branch_name_snapshot ?: ($invoice->branch?->name ?? '—'));
        $branchCode = $invoice->branch_code_snapshot ? trim((string) $invoice->branch_code_snapshot) : null;

        return [
            'invoice'                          => $invoice,
            'document_title'                   => 'NOTA TAGIHAN',
            'cooperative_name'                 => 'KOPERASI PEGAWAI SWADHARMA BNI',
            'invoice_number'                   => (string) $invoice->invoice_number,
            'invoice_date_formatted'           => $this->formatIndonesianDate($invoice->invoice_date),
            'branch_name'                      => $branchName,
            'branch_code'                      => $branchCode,
            'period_label'                     => $this->formatPeriodLabel($invoice->period_start, $invoice->period_end),
            'subject'                          => $invoice->subject ? trim((string) $invoice->subject) : null,
            'notes'                            => $invoice->notes ? trim((string) $invoice->notes) : null,
            'total_selling_formatted'          => $this->formatter->formatRupiah($rawTotalSelling, withPrefix: true),
            'total_selling_number_formatted'   => $this->formatter->formatRupiah($rawTotalSelling, withPrefix: false),
            'total_cooperative_formatted'      => $this->formatter->formatRupiah($rawTotalCooperative, withPrefix: false, nullLabel: '—'),
            'total_fee_formatted'              => $this->formatter->formatRupiah($rawTotalFee, withPrefix: false, nullLabel: '—'),
            'amount_in_words'                  => $this->formatter->format((string) $rawTotalSelling),
            'items'                            => $rows,
            'filename'                         => $this->buildSafeFilename((string) $invoice->invoice_number),
        ];
    }

    public function buildSafeFilename(string $invoiceNumber): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim($invoiceNumber)) ?? 'invoice';
        $sanitized = trim(preg_replace('/-+/', '-', $sanitized) ?? 'invoice', '-.');

        return 'Nota-Tagihan-' . ($sanitized !== '' ? $sanitized : 'invoice') . '.pdf';
    }

    private function resolveWorkUnitLabel(InvoiceItem $item): string
    {
        $snapshot = $item->work_unit_name_snapshot ? trim((string) $item->work_unit_name_snapshot) : '';
        if ($snapshot !== '') {
            return $snapshot;
        }

        $relation = $item->workUnit?->name ? trim((string) $item->workUnit->name) : '';

        return $relation !== '' ? $relation : '—';
    }

    private function rawDecimal(Invoice|InvoiceItem $model, string $attribute, bool $required): ?string
    {
        $raw = $model->getRawOriginal($attribute);
        if ($raw === null) {
            $raw = $model->getAttribute($attribute);
        }

        if ($raw === null || trim((string) $raw) === '') {
            return $required ? '0.00' : null;
        }

        return (string) $raw;
    }

    private function formatIndonesianDate(?Carbon $date): string
    {
        if ($date === null) {
            return '—';
        }

        $month = self::INDONESIAN_MONTHS[(int) $date->format('n')] ?? $date->format('m');

        return sprintf('%d %s %s', (int) $date->format('j'), $month, $date->format('Y'));
    }

    private function formatPeriodLabel(?Carbon $start, ?Carbon $end): ?string
    {
        if ($start === null && $end === null) {
            return null;
        }

        if ($start !== null && $end !== null) {
            if ($start->isSameMonth($end) && $start->day === 1 && $end->isSameDay($start->copy()->endOfMonth())) {
                $month = self::INDONESIAN_MONTHS[(int) $start->format('n')] ?? $start->format('m');

                return "{$month} {$start->format('Y')}";
            }

            return $this->formatIndonesianDate($start) . ' s/d ' . $this->formatIndonesianDate($end);
        }

        return $this->formatIndonesianDate($start ?? $end);
    }
}
