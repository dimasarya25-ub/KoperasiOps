# NEXT_TASK — KoperasiOps

**Diperbarui:** 02 Desember 2026 (**Implementasi `TBD-07` Selesai** — Manual Document Numbering with Annual Uniqueness; Phase 6 `P6.1` & Audit UI/UX Selesai; Menunggu Evaluasi Pengguna)
**Status Phase 4 (Sales / Bon Unit Kerja BNI):** **SELESAI & ACCEPTED** (314 tests, 2.093 assertions PASS)
**Status Phase 5 (Billing / Invoicing MVP):** **COMPLETE & ACCEPTED oleh pengguna** (+ **enhancement pasca-penerimaan `TBD-07` selesai**; MySQL `koperasi_ops_tbd07_uat` migration + race 2 koneksi PASS)
**Status Phase 6 (Document Generator PDF):** **P6.1 Selesai (Menunggu Evaluasi Pengguna — belum otomatis `COMPLETE & ACCEPTED`)** via `barryvdh/laravel-dompdf` (`v3.1.2`); total regression suite **384 tests, 3.032 assertions PASS**.
**Status Audit Lintas Fase UI/UX:** **SELESAI (Read-Only)** — Inventaris 94 route, 52 Blade, 8 JS, 11 temuan (`F-01` s/d `F-11`), dan rencana **`UIX.1`–`UIX.6`** terdokumentasi di `docs/ui-ux-audit.md`.
**Langkah Berikutnya (STOP Setelah `TBD-07`):** **UAT `TBD-07` (pada DB khusus UAT) & Evaluasi P6.1 / Audit UI/UX (`UIX.1`–`UIX.6`)** serta konfirmasi keputusan terbuka tersisa (`TBD-08`, `TBD-11`, `TBD-P5-A`, `TBD-17`, `TBD-18`, `TBD-19`, `TBD-P6-A..D`).

---

## Keputusan Bisnis & Desain Fondasi yang Sudah Final (`DECIDED`)

- **`TBD-04` & `TBD-16` (Whole-Bon Billing — P5.0.3 `DECIDED`):** Satu Bon wajib ditagihkan secara **utuh** ke dalam satu invoice dan tidak boleh dipecah (baik per baris item maupun per kuantitas) ke beberapa invoice. Satu invoice boleh menggabungkan beberapa Bon & multi-unit kerja dari cabang yang sama.
- **`TBD-P5-B` (Alt 3B — Lock-on-Issue — P5.2.3 `DECIDED`):**
  - Draft tidak memiliki klaim aktif (`active_sale_item_id = NULL`).
  - Klaim dibuat atomik saat issuance (`active_sale_item_id = sale_item_id`).
  - Unique constraint `uq_invoice_items_active_sale_item` pada `active_sale_item_id` menjadi perlindungan DB-level anti-double billing.
  - Konflik issuance menyebabkan **rollback penuh**.
  - Klaim hanya dilepaskan melalui mekanisme cancellation yang nantinya disetujui (`TBD-11`).
- **Multi-Invoice per Cabang/Periode (P5.1 Schema):** Tidak dipasang unique constraint `(branch_id, period)` pada `invoices` sehingga satu cabang dapat memiliki lebih dari satu invoice pada periode yang sama (sesuai bukti Nota `125`, `127`, `129`).
- **Manual Document Numbering with Annual Uniqueness (`TBD-07` — `DECIDED` 02 Desember 2026):**
  - Format resmi: **`TLA/KSC/`** + 3 digit manual oleh Bendahara (`001`–`999`), contoh `TLA/KSC/001`, `TLA/KSC/002`, `TLA/KSC/005`, `TLA/KSC/008`.
  - Periode penomoran **Januari–Desember** berdasarkan tahun dokumen (`invoice_date` / `letter_date`).
  - **Nota Tagihan** dan **Surat Pengantar** berbagi satu kelompok penomoran tahunan; satu nomor hanya boleh dipakai sekali dalam satu tahun untuk seluruh jenis dokumen.
  - Nomor boleh melompat (tidak dipaksa berurutan), tidak boleh diubah atau digunakan kembali setelah diterbitkan, dan tahun berikutnya boleh mengulang mulai dari `001`.
  - **Konsekuensi Teknis:** Implementasi awal `P5.1` (`document_number_sequences` counter inkremental + `invoices_invoice_number_unique` global) akan disesuaikan secara additive melalui `document_number_registries` (`UNIQUE(document_year, sequence_number)`) + `invoices.document_year` (`UNIQUE(document_year, invoice_number)`) tanpa mengubah migrasi lama atau nomor historis (`docs/tbd-07-impact-analysis.md`).

## Keputusan yang Masih Terbuka (`TBD` / `[RECOMMENDATION]`)

1. **Kebijakan Invoice Cancellation & Re-Billing (`TBD-11`):** `[RECOMMENDATION]` Void invoice `issued` (`unpaid`) dengan alasan wajib, histori utuh, serta pemulihan seluruh Bon terkait ke `'unbilled'` (pelepasan `active_sale_item_id = NULL`), sambil **tetap mengunci** nomor dokumen pada registry (`TBD-07 DECIDED`).
2. **Fee KOP pada Layanan Jasa & Nullable `cooperative_price` (`TBD-08`):** Perlakuan `cooperative_price = NULL` tanpa koersi ke `0.00` dan formula Fee KOP jasa pada Nota Tagihan.
3. **Multiple Invoices per Cabang/Periode (`TBD-P5-A`):** Konfirmasi formal atas struktur schema tanpa unique constraint `branch + period`.
4. **Konfigurasi Privat & Format Dokumen Phase 6 (`TBD-17`, `TBD-18`, `TBD-19`, `TBD-P6-A..D`):** Nomor rekening, pejabat penandatangan, varian internal vs eksternal BNI, Surat Pengantar PDF (`P6.2+`), dan Kartu Persediaan PDF (`TBD-01`).

---

## Rencana Implementasi Ramping MVP

- [x] **P5.1 & P5.1.1:** Additive migrations (`document_number_sequences`, `invoices`, `invoice_items` dengan `sale_id` FK & `active_sale_item_id` nullable unique), Eloquent Models, dan verifikasi langsung MySQL.
- [x] **P5.2.1:** `InvoiceCandidateQueryService` (basis Bon utuh, `ONLY_FULL_GROUP_BY`-safe), `InvoiceFinancialCalculator` (BCMath & null-safe), dan `InvoiceDraftService` (tanpa kunci `SaleItem`, Whole-Bon, tanpa mutasi Bon sumber).
- [x] **P5.2.2 & P5.2.3:** `DocumentNumberService`, `SaleBillingStatusProjector`, `InvoiceIssuanceService` (Lock-on-Issue `TBD-P5-B` DECIDED + Whole-Bon + rollback penuh), dan MySQL acceptance termasuk uji race 2 koneksi independen.
- [x] **P5.3:** 7 FormRequests (termasuk larangan `sequence_key`/`sequence_period`), 4 Controllers (`InvoiceCandidateController`, `InvoiceController`, `InvoiceSaleController`, `InvoiceIssuanceController`), dan 12 rute `billing.*` terproteksi `auth`.
- [x] **P5.4:** Billing UI MVP minimalis (Blade, Tailwind CSS 4, Vanilla JS): Kandidat Tagihan, Daftar Invoice (`draft`/`issued`/`cancelled`), Buat/Edit Draft (Whole-Bon attach/detach, preservasi snapshot & `NULL` sebagai `—`), Detail Invoice & HTML Preview internal, serta notice blokir sequence `TBD-07`.
- [x] **P5.5:** End-to-End Integration Acceptance (`BillingIntegrationAcceptanceTest`), MySQL `koperasi_ops` acceptance (`ONLY_FULL_GROUP_BY`, rollback, nullable snapshot, race 2 koneksi), Security Audit, dan **UAT Phase 5 dinyatakan ACCEPTED oleh pengguna**.
- [x] **Master Data Maintenance:** Implementasi fitur **Hapus Permanen Produk & Layanan** (`/master/products/trash`) dengan guard `stockMutations` + `saleItems` (`ProductTest` 12 tests, 62 assertions PASS).
- [x] **P6.0 (Discovery & Technical Design PDF):** Audit dokumentasi vs implementasi, inspeksi 7 bukti foto Nota/Surat & 3 PDF Kartu Stok, evaluasi mesin PDF (`DomPDF` vs `Browsershot` vs `Snappy`, catatan `ext-gd` non-aktif pada `php -m`), serta penyelarasan dokumen kanonikal `docs/phase6-document-generator-discovery.md` & `docs/phase6-document-generator-technical-design.md`.
- [x] **P6.1 (PDF Nota Tagihan Standar — Core Implementation):** Instalasi `barryvdh/laravel-dompdf` (`v3.1.2`, tanpa aset raster/`ext-gd`), implementasi `IndonesianTerbilangFormatter`, `InvoicePdfDataBuilder`, `InvoicePdfController`, rute `billing.invoices.pdf` (`auth`), template A4 Landscape `pdf.blade.php`, tombol cetak/unduh khusus `issued` pada `show.blade.php`, serta pengujian `IndonesianTerbilangFormatterTest` & `InvoicePdfTest`.
- [x] **UIX.0 (Cross-Phase UI/UX & Operational Polish Audit — Read-Only):** Inventaris 94 route, 52 file Blade, dan 8 JS; evaluasi 5 aspek UX + audit inkonsistensi penanda tahapan; matriks temuan (`F-01` s/d `F-11`) & standar desain konsisten dalam `docs/ui-ux-audit.md` (tanpa menyentuh kode/DB).
- [x] **Decision Update `TBD-07` (Design & Impact Analysis — Read-Only):** Penetapan status `TBD-07` menjadi `DECIDED` (format manual `TLA/KSC/001`–`999`, registry tahunan bersama Jan–Des lintas Nota & Surat Pengantar, reset `001` per tahun); penyusunan [tbd-07-impact-analysis.md](file:///C:/Projects/Projek-akhir/docs/tbd-07-impact-analysis.md) & sinkronisasi seluruh dokumen Phase 5–6 (tanpa mengubah kode/DB).
- [x] **Implementasi `TBD-07` (Manual Document Numbering with Annual Uniqueness — 02 Desember 2026):** Migration additive `document_number_registries` + `invoices.document_year` (`uq_invoices_year_number`) + backfill 2026 (`122–125, 127–129` tanpa `126`), model `DocumentNumberRegistry` & guard `Invoice`, `DuplicateDocumentNumberException`, `DocumentNumberService::claimManualNumber()` (`TLA/KSC/001`–`999`, boleh melompat, operasional 2027 mulai `001`), integrasi atomik `InvoiceIssuanceService`, validasi `IssueInvoiceRequest`, `InvoiceController::show()`, modal manual `show.blade.php` + `billing-ui.js`, Vite build PASS, SQLite **`384 tests / 3.032 assertions PASS`**, serta MySQL terisolasi `koperasi_ops_tbd07_uat` (migration + reset 2026/2027/2028 + race 2 koneksi paralel) PASS tanpa mengubah `koperasi_ops`.
- [ ] **`UIX.1`–`UIX.6` (Operational UI/UX Polish — Menunggu Persetujuan Pengguna):**
  - `UIX.1`: Shared layout, penghapusan badge `Tahap X` dari navigasi operasional, kelengkapan sidebar, `print:hidden`, modal konfirmasi & empty state global, halaman error kustom.
  - `UIX.2`: Pembaruan Dashboard riil lintas modul & penyeragaman Master Data.
  - `UIX.3`: Perbaikan raw LaTeX opname, guard prasyarat & pembersihan jargon Persediaan.
  - `UIX.4`: Lokalisasi badge & prasyarat penerbitan di Bon & Penjualan.
  - `UIX.5`: Penyelarasan Billing & Preview + guard `TBD-07` / item kosong.
  - `UIX.6`: Audit terminologi akhir, responsif/cetak QA, & regression verification penuh.
- [ ] **Future Scope Ditunda (`P6.2+` — Menunggu Evaluasi P6.1 & Keputusan `TBD`):** Surat Pengantar PDF (`128`), sequence nomor baru, variasi nota internal vs eksternal, template Air Minum berbeda, Kartu Persediaan PDF (`TBD-P6-C`), arsip/versioning dokumen permanen, pengiriman ke BNI, konfigurasi rekening (`TBD-17`) & pejabat (`TBD-18`), serta Payment Phase 7. *(Seluruh `TBD` tetap terbuka).*
