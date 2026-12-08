# CURRENT STATE — Kondisi Aktual Repository KoperasiOps

> **Tanggal Pembaruan:** 02 Desember 2026 (**Implementasi `TBD-07` Selesai** — Manual Document Numbering with Annual Uniqueness; Phase 6 `P6.1` & UI/UX Audit Selesai; Menunggu Evaluasi/UAT)
> **Klasifikasi:** Seluruh status dalam dokumen ini didasarkan pada verifikasi empiris langsung di lingkungan filesystem, CLI, MySQL `koperasi_ops` / DB terisolasi `koperasi_ops_tbd07_uat`, dan test runner `C:\Projects\Projek-akhir`.

---

## 1. Posisi Roadmap & Status Fase

| Dimensi | Status Aktual |
|---|---|
| **Fase Roadmap Resmi** | **Phase 5 Enhancement (`TBD-07` Selesai) + Phase 6 Document Generator PDF (`P6.1` Selesai — Menunggu Evaluasi) + Audit UI/UX (`UIX.0`)** |
| **Fase Sebelumnya** | **Phase 5 — Billing / Invoicing (`COMPLETE & ACCEPTED` oleh pengguna — P5.1–P5.5 + enhancement pasca-penerimaan `TBD-07` selesai)** |
| **Pekerjaan Terakhir Selesai** | **Implementasi `TBD-07` (`DECIDED` — Manual Document Numbering with Annual Uniqueness):** Menambahkan 2 migration additive (`create_document_number_registries_table` + `update_invoices_for_annual_document_numbering` dengan backfill historis 2026 `122–125, 127–129` tanpa `126`), model `DocumentNumberRegistry` & guard immutabilitas `Invoice`, `DuplicateDocumentNumberException`, refactor `DocumentNumberService::claimManualNumber()` (`TLA/KSC/001`–`999`, boleh melompat, reset tahunan Jan–Des, operasional 2027 mulai `001`), integrasi atomik `InvoiceIssuanceService`, validasi `IssueInvoiceRequest`, `InvoiceController::show()`, serta modal input 3-digit `show.blade.php` + `billing-ui.js`. Tetap menjaga `P6.1` PDF Nota Tagihan (`billing.invoices.pdf`) kompatibel tanpa ubah template. |
| **Milestone Berikutnya** | **UAT `TBD-07` & Evaluasi `P6.1` / Keputusan Terbuka (`TBD-08`, `TBD-11`, `TBD-P5-A`, `TBD-17`, `TBD-18`, `TBD-19`, `TBD-P6-A..D`) / Persetujuan `UIX.1`–`UIX.6`** |
| **Status Kesiapan Handover** | **VERIFIED (`384 TESTS, 3032 ASSERTIONS PASS` + MySQL Terisolasi `koperasi_ops_tbd07_uat` Migration & Race 2 Koneksi PASS + `koperasi_ops` Utuh) — MENUNGGU EVALUASI PENGGUNA** |

---

## 2. Status Fitur Aplikasi

| Modul / Fitur | Status | Keterangan |
|---|---|---|
| **Autentikasi Bendahara** | **SELESAI (Tested)** | `AuthController`, route guest/auth, session login & logout aktif |
| **Proteksi Dashboard** | **SELESAI (Tested)** | Route `/dashboard` terkunci oleh middleware `auth` |
| **Layouts Aplikasi & Guest** | **SELESAI** | `layouts/app.blade.php`, `layouts/guest.blade.php`, sidebar aktif & navbar |
| **Dashboard Operasional** | **SELESAI** | Metrik statistik Master Data aktif dan parameter fondasi sistem |
| **Master Data: Kategori Produk** | **SELESAI (Tested)** | CRUD lengkap, Deletion Guard withTrashed, Trash & Restore |
| **Master Data: Satuan / Unit** | **SELESAI (Tested)** | CRUD lengkap, simbol satuan, Deletion Guard withTrashed, Trash & Restore |
| **Master Data: Cabang BNI** | **SELESAI (Tested)** | CRUD lengkap, Deletion Guard withTrashed, Trash & Restore |
| **Master Data: Unit Kerja BNI** | **SELESAI (Tested)** | CRUD lengkap, Dual Composite Unique (`branch_id + name` & `branch_id + code`), Trash & Restore |
| **Master Data: Supplier Rekanan** | **SELESAI (Tested)** | CRUD lengkap distributor pengadaan barang, Deletion Guard mutasi stok, Trash & Restore |
| **Master Data: Produk & Layanan** | **SELESAI (Tested)** | Katalog `goods` & `service`, Deletion Guard mutasi stok, Base Unit Immutability, Trash & Restore |
| **Persediaan: Skema & Model (M3.1)** | **SELESAI (Tested)** | Tabel `stock_mutations` aktif di MySQL, model `StockMutation`, relasi terpasang |
| **Persediaan: Service & Ledger Logic (M3.2)** | **SELESAI (Tested)** | `StockService` & `StockMutationService` aktif, pure ledger dynamic balance, strict locking |
| **Persediaan: Controllers & FormRequests (M3.3)** | **SELESAI (Accepted & Tested)** | 7 Controllers, 6 FormRequests, 14 rute terproteksi auth, integrasi domain service, validasi produk aktif eksplisit |
| **Persediaan: UI Foundation (M3.4A)** | **SELESAI (Tested)** | Stock Overview, Initial Stock Form, Stock In Single & Batch Purchase, Tailwind CSS 4, Sidebar navigation aktif |
| **Persediaan: Dedicated Flows Lanjutan (M3.4B)** | **SELESAI (Tested)** | Stock Out Form, Stock Adjustment Form (Opname Fisik), Stock History, Detail Mutasi, Modal Reversal, Kartu Stok |
| **Persediaan: Integration Acceptance (M3.5)** | **SELESAI (Tested)** | End-to-end integration audit, 5 skenario acceptance (A - E), alias method `adjustStock()`, zero regression |
| **Bon Pemakaian: Database & Models (M4.1)** | **SELESAI (Tested)** | Tabel `sale_number_sequences`, `sales`, `sale_items`, models `Sale`, `SaleItem`, `SaleNumberSequence` (`scopeUnbilled()` memfilter `posted + unbilled`), relasi branch/work_unit/user |
| **Bon Pemakaian: Services & Integrasi Stok (M4.2.1–4.2.10)** | **SELESAI (Tested & Hardened)** | `SaleFinancialCalculator`, `SaleNumberService`, `SaleDraftService`, `SalePostingService`, `SaleCancellationService`, `ParsesStrictSaleDates`, 7 domain exceptions, audit M4.2.6, hardening M4.2.7, & Timezone Option B (`M4.2.10`) selesai |
| **Bon Pemakaian: Controllers & Requests (M4.3–M4.4.2)** | **SELESAI (Tested)** | 7 FormRequests (`M4.3.1`), 6 Controllers (`M4.3.2` + `SaleLookupController` & `SaleController::index()`), 13 rute `sales.*` (`M4.3.3` + `sales.create`/`sales.edit` di `M4.4.2`) terproteksi `auth` di `routes/web.php` |
| **Bon Pemakaian: UI & Integration Acceptance (M4.4–M4.5 + Hotfix)** | **SELESAI (Verified & UAT Aman)** | **M4.4–M4.5:** UI listing/detail/create/edit/lifecycle + 7 skenario `SaleIntegrationAcceptanceTest`. **Hotfix:** `SaleController::index()` `$statusCounts` kompatibel MySQL `ONLY_FULL_GROUP_BY`, HTML & JSON `200`, UAT dinyatakan aman oleh pengguna |
| **Penyusunan Tagihan & Invoicing** | **SELESAI & ACCEPTED (P5.1–P5.5 + `TBD-07`)** | **Phase 5 Billing MVP COMPLETE & ACCEPTED oleh pengguna** (+ **enhancement pasca-penerimaan `TBD-07` Selesai**): `document_number_registries`, `invoices.document_year` (`uq_invoices_year_number`), `DocumentNumberService::claimManualNumber()` (`TLA/KSC/001`–`999` manual, boleh melompat, reset tahunan Jan–Des, operasional 2027 mulai `001`), Whole-Bon Billing (`TBD-04/16`), & Alt 3B Lock-on-Issue (`TBD-P5-B`); `TBD-08`, `TBD-11`, `TBD-P5-A` tetap terbuka. |
| **Generator Dokumen PDF** | **IN PROGRESS (`P6.1` Selesai — Menunggu Evaluasi)** | **P6.1 Selesai (belum dinyatakan COMPLETE & ACCEPTED sebelum evaluasi pengguna):** Satu template standar internal PDF Nota Tagihan A4 Landscape (`barryvdh/laravel-dompdf` `v3.1.2`), rute `billing.invoices.pdf` (`auth`), khusus `issued`, membaca `invoice_number` tersimpan tanpa menyentuh registry. Surat Pengantar (`TLA/KSC/001`–`999` kelak via registry bersama), varian eksternal, arsip PDF, dan Kartu Persediaan ditunda (`Future Scope`). |

---

## 3. Hasil Audit Lingkungan & Dependensi Aktual

### 3.1 PHP Runtime & CLI
- **PHP 8.2.12 (CLI Default XAMPP):**
  - Lokasi: `C:\xampp\php\php.exe`
  - Status: Runtime resmi yang disepakati untuk pengembangan KoperasiOps.

### 3.2 Framework Laravel
- **Versi Aktual:** `Laravel Framework 12.70.2` (stabil dan dipertahankan).
- **APP_KEY:** Aktif dan terkonfigurasi.

### 3.3 Basis Data
- **Engine:** MySQL XAMPP (port 3306), database `koperasi_ops`.
- **Status Migrasi MySQL:**
  - `0001_01_01_000000_create_users_table` (Batch 1 - Ran)
  - `0001_01_01_000001_create_cache_table` (Batch 1 - Ran)
  - `0001_01_01_000002_create_jobs_table` (Batch 1 - Ran)
  - `2026_11_17_000001_create_categories_table` (Batch 2 - Ran)
  - `2026_11_17_000002_create_units_table` (Batch 2 - Ran)
  - `2026_11_17_000003_create_branches_table` (Batch 2 - Ran)
  - `2026_11_17_000004_create_work_units_table` (Batch 2 - Ran)
  - `2026_11_17_000005_create_suppliers_table` (Batch 2 - Ran)
  - `2026_11_17_000006_create_products_table` (Batch 2 - Ran)
  - `2026_11_19_000001_create_stock_mutations_table` (Batch 3 - Ran)
  - `2026_11_21_000001_create_sale_number_sequences_table` (Batch 4 - Ran)
  - `2026_11_21_000002_create_sales_table` (Batch 4 - Ran)
  - `2026_11_21_000003_create_sale_items_table` (Batch 4 - Ran)
  - `2026_11_30_000001_create_document_number_sequences_table` (Batch 5 - Ran di `koperasi_ops`)
  - `2026_11_30_000002_create_invoices_table` (Batch 5 - Ran di `koperasi_ops`)
  - `2026_11_30_000003_create_invoice_items_table` (Batch 5 - Ran di `koperasi_ops`)
  - `2026_12_02_000001_create_document_number_registries_table` (Additive `TBD-07` — Teruji di DB terisolasi `koperasi_ops_tbd07_uat`; belum dieksekusi di DB operasional `koperasi_ops`)
  - `2026_12_02_000002_update_invoices_for_annual_document_numbering` (Additive `TBD-07` — Teruji di DB terisolasi `koperasi_ops_tbd07_uat`; belum dieksekusi di DB operasional `koperasi_ops`)
- **Testing Database:** In-memory SQLite (`:memory:`) untuk PHPUnit + DB MySQL terisolasi `koperasi_ops_tbd07_uat` untuk acceptance & race condition (`koperasi_ops` tetap tidak berubah: `16` migrations, `1` draft invoice, `0` numbered invoice).

### 3.4 Frontend & Asset Bundler
- **Tailwind CSS 4:** Terpasang dan aktif via `@tailwindcss/vite`.
- **Vite Build Output:**
  - `public/build/assets/app-DRK047Dd.css` (91.80 kB)
  - `public/build/assets/app-CBUxUzKZ.js` (102.56 kB)
  - `public/build/manifest.json` (0.33 kB)

### 3.5 Status Git & GitHub
- **Status Lokal:** Git repository aktif pada branch `main`.
- **Remote GitHub:** Terhubung ke `https://github.com/dimasarya25-ub/KoperasiOps.git`.
- **Kepatuhan:** Tidak ada commit atau push ke remote tanpa izin tertulis pengguna.

---

## 4. Hasil Pengujian Otomatis (Test Suite)

Pengujian dijalankan melalui test runner mandiri `tests/runner.php` (sudah meneruskan exit code PHPUnit 11 ke shell):

```text
PHPUnit 11.5.57 by Sebastian Bergmann and contributors.
Runtime: PHP 8.2.12

OK (384 tests, 3032 assertions)
```

### Rincian Modul Pengujian Utama:
- **Unit & Auth & Master Data:** `AuthTest`, `ExampleTest`, `CategoryTest`, `UnitTest`, `BranchTest`, `WorkUnitTest`, `SupplierTest`, `ProductTest`.
- **Inventory Phase 3:** 107 tests (517 assertions) di `tests/Feature/Inventory/` (`StockMutationSchemaTest`, `StockPostingTest`, `StockMasterGuardTest`, `StockConsistencyTest`, `StockInitialStockTest`, `StockBatchTest`, `StockAdjustmentTest`, `StockReversalTest`, `StockProductEligibilityTest`, `InventoryHttpTest`, `StockViewRenderTest`, `StockIntegrationAcceptanceTest`).
- **Sales & Bon Phase 4 (M4.1–M4.5 + Hotfix `ONLY_FULL_GROUP_BY`):**
  - `tests/Unit/SaleFinancialCalculatorTest.php` (29 tests, 48 assertions)
  - `tests/Unit/SaleNumberServiceContractTest.php` (1 test, 2 assertions)
  - `tests/Feature/Sales/SaleSchemaTest.php` (15 tests — termasuk uji `Sale::scopeUnbilled()`)
  - `tests/Feature/Sales/SaleNumberServiceTest.php` (10 tests)
  - `tests/Feature/Sales/SaleDraftServiceTest.php` (14 tests — termasuk strict datetime, `direct` draft guard, dan invalid `items`)
  - `tests/Feature/Sales/SalePostingServiceTest.php` (21 tests — termasuk strict datetime-local & rejection format ambigu)
  - `tests/Feature/Sales/SaleCancellationServiceTest.php` (13 tests)
  - `tests/Feature/Sales/SaleFormRequestTest.php` (7 tests, 210 assertions)
  - `tests/Feature/Sales/SaleControllerTest.php` (9 tests, 97 assertions)
  - `tests/Feature/Sales/SalesRoutesTest.php` (4 tests, 143 assertions)
  - `tests/Feature/Sales/WorkUnitLookupTest.php` (6 tests, 28 assertions)
  - `tests/Feature/Sales/SaleViewRenderTest.php` (8 tests, 110 assertions — termasuk verifikasi summary status & `items_count`)
  - `tests/Feature/Sales/SaleDraftUiTest.php` (6 tests, 80 assertions)
  - `tests/Feature/Sales/SaleLifecycleUiTest.php` (7 tests, 97 assertions)
  - `tests/Feature/Sales/SaleIntegrationAcceptanceTest.php` (7 tests, 163 assertions — end-to-end Master Data -> Inventory -> Sales -> Reversal -> Isolation)
  - Total `tests/Feature/Sales`: **127 tests, 1349 assertions PASS 100%** (+ 6 skenario unit JS `decimal-calculator.js` PASS via Node).
- **Billing Phase 5 (P5.1–P5.5):**
  - `tests/Unit/InvoiceFinancialCalculatorTest.php` (5 tests, 18 assertions) & `tests/Unit/DocumentNumberServiceContractTest.php` (1 test, 2 assertions) — **6 tests, 20 assertions PASS**
  - `tests/Feature/Billing/` (`InvoiceSchemaTest`, `InvoiceCandidateQueryServiceTest`, `InvoiceDraftServiceTest`, `DocumentNumberServiceTest`, `InvoiceIssuanceServiceTest`, `BillingRoutesTest`, `BillingFormRequestTest`, `BillingHttpControllerTest`, `BillingUiTest`, `BillingIntegrationAcceptanceTest`) — **45 tests, 640 assertions PASS**
  - Total pengujian otomatis Billing: **51 tests, 660 assertions PASS 100%** + verifikasi MySQL `koperasi_ops` langsung (`ONLY_FULL_GROUP_BY` aktif, rollback & nullable snapshot terjaga, serta uji race 2 koneksi independen paralel `ISSUED` vs `CLAIMED_REJECTED`).

### Catatan Khusus Pengujian & Timezone:
- **Runner Terverifikasi:** `php tests/runner.php` mengembalikan exit code `0` saat PASS dan non-zero (`1`) pada controlled failure.
- **Konfigurasi Timezone Aktual (M4.2.10):** `config/app.php` menetapkan `APP_TIMEZONE='Asia/Jakarta'`, `config/database.php` menetapkan `DB_TIMEZONE='+07:00'` (`mysql` & `mariadb`), runtime PHP `Asia/Jakarta`, MySQL `@@session.time_zone = '+07:00'`, dan penyimpanan operasional `DATETIME` menggunakan wall-clock WIB (`Asia/Jakarta`).

---

## 5. Ringkasan Status Handover

**Phase 4 (Sales / Bon Unit Kerja BNI)** telah selesai dan diverifikasi penuh (**314 tests, 2093 assertions PASS**, Vite build **PASS**, `git diff --check` **0 errors**, **13 rute `sales.*` terproteksi `auth`**, kompatibilitas MySQL `ONLY_FULL_GROUP_BY` HTML & JSON `200`, serta UAT dinyatakan aman oleh pengguna).

**Phase 5 — Billing / Invoicing MVP (`P5.1–P5.5`)** berstatus **COMPLETE & ACCEPTED oleh pengguna** (**51 tests, 660 assertions PASS**, verifikasi langsung MySQL `koperasi_ops`, dan UAT dinyatakan oke oleh pengguna). Fitur **Hapus Permanen Produk & Layanan** pada Master Data juga selesai (**`ProductTest` 12 tests, 62 assertions PASS**; total full suite **369 tests, 2.786 assertions PASS**).

Saat ini **Phase 6 — Document Generator PDF** telah menyelesaikan **P6.0 (Discovery & Design)** serta **P6.1 (Core Implementation: 1 template standar PDF Nota Tagihan internal A4 Landscape berbasis `barryvdh/laravel-dompdf`)** tanpa menambah migration baru dan tanpa mengubah kontrak Phase 5:
- **Future Scope yang Tetap Ditunda (`P6.2+`):** Surat Pengantar PDF nomor `128`, sequence nomor baru, variasi nota internal vs eksternal, template Air Minum terpisah, Kartu Persediaan PDF, arsip/versioning dokumen permanen, pengiriman ke BNI, konfigurasi rekening (`TBD-17`) & pejabat (`TBD-18`), serta seluruh `TBD` (`TBD-01`, `TBD-07`, `TBD-08`, `TBD-11`, `TBD-P5-A`, `TBD-19`, `TBD-P6-A..D`). **Eksekusi berhenti setelah P6.1 menunggu evaluasi pengguna.**
