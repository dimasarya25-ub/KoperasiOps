<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $document_title }} — {{ $invoice_number }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 14mm 15mm 16mm 15mm;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            line-height: 1.35;
            color: #111827;
            margin: 0;
            padding: 0;
        }

        .doc-title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-decoration: underline;
            margin: 0 0 12px 0;
            text-transform: uppercase;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 9pt;
        }

        .meta-table td {
            vertical-align: top;
            padding: 2px 4px 2px 0;
        }

        .meta-label {
            width: 125px;
            font-weight: bold;
            white-space: nowrap;
        }

        .meta-colon {
            width: 12px;
            text-align: center;
        }

        .terbilang {
            margin-top: 2px;
            font-style: italic;
            font-weight: bold;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 6px;
            font-size: 8.2pt;
        }

        .items-table thead {
            display: table-header-group;
        }

        .items-table th,
        .items-table td {
            border: 1px solid #1f2937;
            padding: 4px 5px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .items-table th {
            background-color: #f3f4f6;
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            font-size: 8pt;
        }

        .items-table tr {
            page-break-inside: avoid;
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .num {
            text-align: right;
            white-space: nowrap;
        }

        .total-row td {
            font-weight: bold;
            background-color: #f9fafb;
            border-top: 2px solid #111827;
            padding-top: 5px;
            padding-bottom: 5px;
        }

        .total-sublabels {
            font-size: 7.4pt;
            color: #374151;
            font-weight: normal;
        }

        .notes-box {
            margin-top: 8px;
            font-size: 8pt;
            color: #374151;
        }

        .signature-wrap {
            width: 100%;
            margin-top: 16px;
            page-break-inside: avoid;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-box {
            width: 280px;
            text-align: center;
            font-size: 9pt;
            padding-right: 10px;
        }

        .signature-org {
            font-weight: bold;
            margin-top: 3px;
            text-transform: uppercase;
        }

        .signature-space {
            height: 54px;
        }

        .signature-hint {
            border-top: 1px dotted #9ca3af;
            width: 190px;
            margin: 0 auto;
            padding-top: 2px;
            font-size: 7.5pt;
            color: #6b7280;
        }

        .internal-notice {
            margin-top: 10px;
            font-size: 7.2pt;
            color: #4b5563;
            border-top: 1px dashed #d1d5db;
            padding-top: 4px;
        }
    </style>
</head>

<body>
    <h1 class="doc-title">{{ $document_title }}</h1>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Nomor</td>
            <td class="meta-colon">:</td>
            <td><strong>{{ $invoice_number }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Tanggal</td>
            <td class="meta-colon">:</td>
            <td>{{ $invoice_date_formatted }}</td>
        </tr>
        <tr>
            <td class="meta-label">Jumlah Tagihan</td>
            <td class="meta-colon">:</td>
            <td>
                <strong>{{ $total_selling_formatted }}</strong>
                <div class="terbilang">({{ $amount_in_words }})</div>
            </td>
        </tr>
        <tr>
            <td class="meta-label">Cabang BNI</td>
            <td class="meta-colon">:</td>
            <td>
                {{ $branch_name }}@if($branch_code) ({{ $branch_code }})@endif
            </td>
        </tr>
        <tr>
            <td class="meta-label">Keterangan</td>
            <td class="meta-colon">:</td>
            <td>
                Tagihan pemakaian barang/jasa {{ $branch_name }}
                @if($period_label)
                    periode {{ $period_label }}
                @endif
                @if($subject)
                    &mdash; {{ $subject }}
                @endif
                sesuai rincian Bon terlampir:
            </td>
        </tr>
    </table>

    <table class="items-table">
        <colgroup>
            <col style="width: 4%;">
            <col style="width: 22%;">
            <col style="width: 7%;">
            <col style="width: 7%;">
            <col style="width: 10%;">
            <col style="width: 11%;">
            <col style="width: 10%;">
            <col style="width: 11%;">
            <col style="width: 9%;">
            <col style="width: 9%;">
        </colgroup>
        <thead>
            <tr>
                <th rowspan="2">No</th>
                <th rowspan="2">Jenis Barang</th>
                <th rowspan="2">Banyak Barang</th>
                <th rowspan="2">Satuan</th>
                <th colspan="2">Harga BNI</th>
                <th colspan="2">Harga Koperasi</th>
                <th>Fee KOP</th>
                <th>Keterangan</th>
            </tr>
            <tr>
                <th>Satuan</th>
                <th>Jumlah</th>
                <th>Satuan</th>
                <th>Jumlah</th>
                <th>Jumlah</th>
                <th>Unit Kerja</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $row)
                <tr>
                    <td class="text-center">{{ $row['no'] }}</td>
                    <td class="text-left">{{ $row['item_name'] }}</td>
                    <td class="num">{{ $row['quantity_formatted'] }}</td>
                    <td class="text-center">{{ $row['unit_name'] }}</td>
                    <td class="num">{{ $row['selling_price_formatted'] }}</td>
                    <td class="num">{{ $row['subtotal_selling_formatted'] }}</td>
                    <td class="num">{{ $row['cooperative_price_formatted'] }}</td>
                    <td class="num">{{ $row['subtotal_cooperative_formatted'] }}</td>
                    <td class="num">{{ $row['subtotal_fee_formatted'] }}</td>
                    <td class="text-left">{{ $row['work_unit_name'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center">Tidak ada rincian item.</td>
                </tr>
            @endforelse

            <tr class="total-row">
                <td colspan="4" class="text-center">TOTAL</td>
                <td>&nbsp;</td>
                <td class="num">
                    <div class="total-sublabels">TOTAL BNI</div>
                    {{ $total_selling_number_formatted }}
                </td>
                <td>&nbsp;</td>
                <td class="num">
                    <div class="total-sublabels">TOTAL KOPERASI</div>
                    {{ $total_cooperative_formatted }}
                </td>
                <td class="num">
                    <div class="total-sublabels">TOTAL FEE KOP</div>
                    {{ $total_fee_formatted }}
                </td>
                <td>&nbsp;</td>
            </tr>
        </tbody>
    </table>

    @if($notes)
        <div class="notes-box">
            <strong>Catatan:</strong> {{ $notes }}
        </div>
    @endif

    <div class="signature-wrap">
        <table class="signature-table">
            <tr>
                <td>&nbsp;</td>
                <td class="signature-box">
                    <div>Tulungagung, {{ $invoice_date_formatted }}</div>
                    <div class="signature-org">{{ $cooperative_name }}</div>
                    <div class="signature-space"></div>
                    <div class="signature-hint">Tanda Tangan &amp; Cap Stempel</div>
                </td>
            </tr>
        </table>
    </div>
</body>

</html>