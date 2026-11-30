# NEXT_TASK — KoperasiOps

**Diperbarui:** 27 November 2026 (Pasca P5.0.3 — Finalize Whole-Bon Billing Rule)
**Status Phase 4 (Sales / Bon Unit Kerja BNI):** **SELESAI** (314 tests, 2.093 assertions PASS; UAT dinyatakan aman oleh pengguna)
**Status Phase 5 (Billing / Invoicing):** **DISCOVERY & DESIGN IN PROGRESS (`P5.0.3` Whole-Bon Finalized — Menunggu Persetujuan TBD Tersisa)**
**Milestone Berikutnya:** **P5.1 — Billing Additive Migrations & Eloquent Models** *(Belum dimulai — dilarang coding atau membuat migration sebelum TBD tersisa & rekomendasi Alt 3B dikonfirmasi pengguna)*

---

## Keputusan Bisnis yang Sudah Final (`DECIDED`)

- **`TBD-04` & `TBD-16` (Whole-Bon Billing — P5.0.3):** Satu Bon wajib ditagihkan secara **utuh** ke dalam satu invoice dan tidak boleh dipecah (baik per baris item maupun per kuantitas) ke beberapa invoice. Satu invoice boleh menggabungkan beberapa Bon & multi-unit kerja dari cabang yang sama.

## Keputusan yang Masih Terbuka (`TBD` / `[RECOMMENDATION]`) Sebelum Membuka P5.1

1. **Format Penomoran Invoice & Counter Awal (`TBD-07`):** Format nomor baku (`INV-YYYYMM-XXXX` vs `Tla./ KSC / XXXX`), periode reset (`YYYYMM` / `YYYY` / `ALL`), serta counter awal pada `invoice_number_sequences`.
2. **Mekanisme Anti-Double Billing (`TBD-P5-B`):** `[RECOMMENDATION]` **Alt 3B (*Lock-on-Issue*)** vs Alt 3A — belum `DECIDED` sampai dikonfirmasi pengguna.
3. **Multiple Invoices per Cabang & Periode (`TBD-P5-A`):** `[RECOMMENDATION]` Mengizinkan >1 invoice per cabang pada bulan yang sama tanpa unique constraint `branch + period`.
4. **Kebijakan Invoice Cancellation & Re-Billing (`TBD-11`):** `[RECOMMENDATION]` Void invoice `issued` (`unpaid`) dengan alasan wajib, histori utuh, serta pemulihan seluruh Bon terkait ke `'unbilled'`.
5. **Fee KOP pada Layanan Jasa & Nullable `cooperative_price` (`TBD-08`):** Perlakuan `cooperative_price = NULL` tanpa koersi ke `0.00` serta tampilan Fee KOP jasa pada Nota Tagihan.

---

## Rencana Implementasi Ramping MVP Setelah Keputusan Dikonfirmasi

- **P5.1:** Additive migrations (`invoice_number_sequences`, `invoices`, `invoice_items` + `sale_id`) dan Eloquent Models (+ `InvoiceSchemaTest`).
- **P5.2:** `InvoiceCandidateQueryService` (basis Bon utuh), `InvoiceFinancialCalculator`, `InvoiceDraftService` (`addSales`/`removeSale` utuh), `InvoiceIssuanceService` (whole-Bon completeness + Alt 3B), `SaleBillingStatusProjector`, `InvoiceCancellationService` (restorasi Bon utuh), dan `InvoiceNumberService`.
- **P5.3:** FormRequests, Controllers, dan Routes `/billing/*`.
- **P5.4:** UI kandidat (per Bon utuh), invoice draft, listing, detail, HTML preview sederhana, issue dan void.
- **P5.5:** Integration acceptance, verifikasi MySQL `ONLY_FULL_GROUP_BY`, security audit, dan UAT.
