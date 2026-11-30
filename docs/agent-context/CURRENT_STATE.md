# CURRENT STATE — Kondisi Aktual Repository KoperasiOps

> **Tanggal Pembaruan:** 27 November 2026 (Phase 4 Selesai & UAT Aman; Phase 5 P5.0.3 Whole-Bon Billing Finalized — Menunggu Persetujuan TBD Tersisa)
> **Klasifikasi:** Seluruh status dalam dokumen ini didasarkan pada verifikasi empiris langsung di lingkungan filesystem, CLI, dan runtime mesin lokal `C:\Projects\Projek-akhir`.

---

## 1. Posisi Roadmap & Status Fase

| Dimensi | Status Aktual |
|---|---|
| **Fase Roadmap Resmi** | **Phase 5 — Billing / Invoicing (`DISCOVERY & DESIGN IN PROGRESS` — P5.0.3 Whole-Bon Billing Finalized, Menunggu Persetujuan TBD Tersisa)** |
| **Fase Sebelumnya** | **Phase 4 — Sales & Bon Unit Kerja BNI (COMPLETED & VERIFIED — M4.1–M4.5 + Hotfix `ONLY_FULL_GROUP_BY`, UAT Dinyatakan Aman oleh Pengguna)** |
| **Pekerjaan Terakhir Selesai** | **P5.0.3 — Finalize Whole-Bon Billing Rule:** Menetapkan keputusan final `TBD-04` & `TBD-16` **Whole-Bon Billing** (`DECIDED` — satu Bon wajib ditagihkan utuh dalam satu invoice; multi-Bon & multi-unit kerja satu cabang tetap diizinkan), mengaudit constraint DB & menambahkan `invoice_items.sale_id` (`FK -> sales.id`), memperbarui dampak service tanpa mengubah skema/enum `'partially_billed'` Phase 4, serta membiarkan `TBD-07`, `TBD-08`, `TBD-11`, `TBD-P5-A`, `TBD-P5-B` (`Alt 3B` masih `[RECOMMENDATION]`) tetap terbuka pada [phase5-billing-discovery.md](file:///C:/Projects/Projek-akhir/docs/phase5-billing-discovery.md) dan [phase5-billing-technical-design.md](file:///C:/Projects/Projek-akhir/docs/phase5-billing-technical-design.md). |
| **Milestone Berikutnya** | **Persetujuan `TBD` Tersisa (`TBD-07`, `TBD-08`, `TBD-11`, `TBD-P5-A`, `TBD-P5-B`) oleh Pengguna** sebelum membuka **P5.1 (Additive Migrations & Eloquent Models)**. |
| **Status Kesiapan Handover** | **P5.0.3 DESIGN UPDATED — DILARANG CODING/MIGRATION SEBELUM TBD TERSISA DISETUJUI** |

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
| **Penyusunan Tagihan & Invoicing** | **DISCOVERY & DESIGN IN PROGRESS (P5.0.3)** | [phase5-billing-discovery.md](file:///C:/Projects/Projek-akhir/docs/phase5-billing-discovery.md) dan [phase5-billing-technical-design.md](file:///C:/Projects/Projek-akhir/docs/phase5-billing-technical-design.md) telah mengunci aturan **Whole-Bon Billing (`TBD-04`/`16` DECIDED)** di atas MVP (`Alt 3B` Lock-on-Issue usulan `TBD-P5-B`); menunggu persetujuan TBD tersisa sebelum P5.1 |
| **Generator Dokumen PDF** | Belum Dikerjakan | Menjadi ruang lingkup Phase 6 |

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
- **Testing Database:** In-memory SQLite (`:memory:`) terisolasi untuk suite pengujian otomatis PHPUnit.

### 3.4 Frontend & Asset Bundler
- **Tailwind CSS 4:** Terpasang dan aktif via `@tailwindcss/vite`.
- **Vite Build Output:**
  - `public/build/assets/app-Bn3sIm_V.css` (90.63 kB)
  - `public/build/assets/app-DSZNS_tO.js` (96.04 kB)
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

Time: 00:27.792, Memory: 62.00 MB
OK (314 tests, 2093 assertions)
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

### Catatan Khusus Pengujian & Timezone:
- **Runner Terverifikasi:** `php tests/runner.php` mengembalikan exit code `0` saat PASS dan non-zero (`1`) pada controlled failure.
- **Konfigurasi Timezone Aktual (M4.2.10):** `config/app.php` menetapkan `APP_TIMEZONE='Asia/Jakarta'`, `config/database.php` menetapkan `DB_TIMEZONE='+07:00'` (`mysql` & `mariadb`), runtime PHP `Asia/Jakarta`, MySQL `@@session.time_zone = '+07:00'`, dan penyimpanan operasional `DATETIME` menggunakan wall-clock WIB (`Asia/Jakarta`).

---

## 5. Ringkasan Status Handover

**Phase 4 (Sales / Bon Unit Kerja BNI)** telah selesai dan diverifikasi penuh (**314 tests, 2093 assertions PASS**, Vite build **PASS**, `git diff --check` **0 errors**, **13 rute `sales.*` terproteksi `auth`**, kompatibilitas MySQL `ONLY_FULL_GROUP_BY` HTML & JSON `200`, serta UAT dinyatakan aman oleh pengguna).

Saat ini **Phase 5 — Billing / Invoicing** berada pada tahap **Discovery & Design In Progress (`P5.0.3`)**:
- [phase5-billing-discovery.md](file:///C:/Projects/Projek-akhir/docs/phase5-billing-discovery.md) dan [phase5-billing-technical-design.md](file:///C:/Projects/Projek-akhir/docs/phase5-billing-technical-design.md) telah menetapkan **Whole-Bon Billing (`TBD-04` & `TBD-16` DECIDED)** di atas MVP (`Alt 3B` usulan `TBD-P5-B`, `invoice_items.sale_id`, pelestarian enum Phase 4 `'partially_billed'` tanpa diproduksi di alur normal MVP, serta audit constraint DB).
- Tidak ada kode produksi atau migration Phase 5 yang dibuat. Implementasi **P5.1** menunggu keputusan pengguna atas `TBD-07`, `TBD-08`, `TBD-11`, `TBD-P5-A`, dan `TBD-P5-B`.
