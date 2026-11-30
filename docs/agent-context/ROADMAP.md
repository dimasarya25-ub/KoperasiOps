# ROADMAP — Peta Jalan Pengembangan KoperasiOps

> **Status Dokumen:** Master Implementation Roadmap (Struktur Resmi 10 Fase)  
> **Terakhir Diperbarui:** 27 November 2026 (Phase 4 Selesai + UAT Aman; Phase 5 P5.0.3 Whole-Bon Billing Finalized — Menunggu Persetujuan TBD Tersisa)
> **Aturan Penguncian Scope:** Dilarang menambah modul di luar kesepakatan (seperti Simpan Pinjam) dan dilarang melompat ke fase berikutnya sebelum fase saat ini selesai, diuji, dan disetujui pengguna.

---

## 1. Ikhtisar Status 10 Fase Pengembangan

```
Phase 0: Discovery ─────────────────────────────► [COMPLETED / BASELINE DRAFT]
Phase 1: System Foundation ─────────────────────► [COMPLETED / VERIFIED]
Phase 2: Master Data ───────────────────────────► [COMPLETED / COMMITTED a49f2f7]
Phase 3: Inventory ─────────────────────────────► [COMPLETED / VERIFIED]
Phase 4: Sales & Bon ───────────────────────────► [COMPLETED / VERIFIED & UAT AMAN]
Phase 5: Billing ───────────────────────────────► [DISCOVERY & DESIGN IN PROGRESS (P5.0.3)]
Phase 6: Document Generator ────────────────────► [NOT STARTED]
Phase 7: Payment ───────────────────────────────► [NOT STARTED]
Phase 8: Draft & History ───────────────────────► [NOT STARTED]
Phase 9: Testing & QA ──────────────────────────► [NOT STARTED]
```

---

## 2. Rincian Fase Pengembangan

### Phase 0: Discovery (Klarifikasi & Pengumpulan Bukti)
- **Tujuan:** Mengumpulkan bukti proses manual, merumuskan kebutuhan produk dalam PRD, serta memetakan batasan sistem.
- **Status:** **COMPLETED / BASELINE DRAFT**

---

### Phase 1: System Foundation (STATUS: SELESAI / VERIFIED)
- **Tujuan:** Menyiapkan lingkungan runtime backend, basis data lokal MySQL, autentikasi bendahara, dan layout dasar aplikasi.
- **Hasil yang Dicapai:**
  - [x] Environment PHP 8.2.12 XAMPP & Laravel 12.70.2 stabil.
  - [x] Repositori terhubung ke GitHub `dimasarya25-ub/KoperasiOps`.
  - [x] Basis data MySQL `koperasi_ops` dengan migrasi dasar berstatus `Ran`.
  - [x] Autentikasi sesi bendahara tunggal (`AuthController`, proteksi route, logout).
  - [x] Layout responsif (`layouts/app.blade.php`, `layouts/guest.blade.php`, sidebar, navbar).
  - [x] Dashboard operasional awal dengan kartu metrik.
  - [x] Build asset frontend Tailwind CSS 4 via Vite selesai.
  - [x] Test suite terisolasi dari variabel `.env` lokal.
- **Exit Criteria:** Terpenuhi 100%.

---

### Phase 2: Master Data (STATUS: SELESAI / COMMITTED `a49f2f7`)
- **Tujuan:** Membangun pengelolaan data referensi dasar yang dibutuhkan untuk seluruh transaksi operasional koperasi.
- **Hasil yang Dicapai (Deliverables Terpenuhi):**
  - [x] Model, migrasi, request validasi, dan antarmuka CRUD Kategori Produk (`categories`).
  - [x] Model, migrasi, request validasi, dan antarmuka CRUD Satuan Barang (`units`, murni `name` dan `symbol`, tanpa kolom code).
  - [x] Model, migrasi, request validasi, dan antarmuka CRUD Cabang BNI (`branches`).
  - [x] Model, migrasi, request validasi, dan antarmuka CRUD Unit Kerja BNI (`work_units`, dual composite unique `branch_id + name` dan `branch_id + code`).
  - [x] Model, migrasi, request validasi, dan antarmuka CRUD Supplier Rekanan (`suppliers`).
  - [x] Model, migrasi, request validasi, dan antarmuka CRUD Katalog Produk & Layanan (`products`, barang fisik `goods` vs jasa non-stok `service`, penegakan `min_stock` backend, penundaan struktur harga).
  - [x] Aturan Deletion Guard berbasis `SoftDeletes` (memeriksa `withTrashed()` pada relasi anak).
  - [x] Alur Restore Workflow dan halaman data terhapus (`trash`) untuk seluruh modul.
  - [x] Navigasi sidebar terintegrasi dan kartu statistik dashboard aktif.
  - [x] Pengujian otomatis: 50 test (177 assertions) lulus 100% via `tests/runner.php`.
- **Exit Criteria:** Terpenuhi 100%.

---

### Phase 3: Inventory (STATUS: COMPLETED & VERIFIED 100%)
- **Tujuan:** Membangun pencatatan mutasi fisik barang persediaan dengan prinsip pure immutable ledger, saldo dinamis, locking concurrency, dan proteksi integritas.
- **Milestones:**
  - [x] **Milestone 3.1: Database Migration & Eloquent Models:** Tabel `stock_mutations` aktif di MySQL XAMPP, model `StockMutation`, relasi `Product`, `Unit`, `Supplier`, `User`, 9 test skema lulus 100%.
  - [x] **Milestone 3.2: Domain Service & Ledger Business Logic:** `StockService` (dynamic balance, timeline), `StockMutationService` (single, batch, adjustment delta, reversal contra-entry, initial stock uniqueness), Deletion Guards Product & Supplier, Immutability Satuan Dasar Produk, total 115 test suite lulus 100%.
  - [x] **Milestone 3.3: FormRequests & HTTP Controllers:** 7 Controllers (`StockOverviewController`, `InitialStockController`, `StockInController`, `StockOutController`, `StockAdjustmentController`, `StockReversalController`, `StockHistoryController`), 6 FormRequests terisolasi dengan validasi goods, distinct batch, active product/supplier, reason wajib, 14 rute terproteksi auth, 8 view stubs, dan total 143 test suite lulus 100%.
  - [x] **Milestone 3.4A: Inventory UI Foundation (Overview, Initial Stock, Stock In):** Halaman Stock Overview (`overview.blade.php`), Initial Stock Form (`initial-stock/create.blade.php`), Stock In Form (`in/create.blade.php` Single & Batch Purchase), integrasi Tailwind CSS 4 & sidebar, 147 test lulus 100%.
  - [x] **Milestone 3.4B: Dedicated Flows Lanjutan (Stock Out, Adjustment, History & Reversal):** Form Stock Out (`out/create.blade.php` Internal Use & Donasi), Form Stock Adjustment (`adjustment/create.blade.php` Opname Fisik dengan Live Preview Delta via AJAX/JSON), Riwayat Mutasi (`history/index.blade.php`), Detail Mutasi & Modal Reversal Contra-Entry (`history/show.blade.php`), dan Kartu Stok Kronologis Pure Ledger Running Balance (`history/card.blade.php`), 152 test lulus 100%.
  - [x] **Milestone 3.5: Integration Acceptance & Documentation Checkpoint:** Audit integrasi end-to-end 10 alur persediaan, pengujian 5 skenario (A - E) komprehensif, verifikasi urutan kronologis deterministik, alias method adjustStock(), total 157 test suite lulus 100%.
- **Status:** **COMPLETED & READY FOR PHASE 4 AUTHORIZATION**

---

### Phase 4: Sales & Bon (Bon Pemakaian & Penjualan Unit)
- **Tujuan:** Mengelola pencatatan transaksi barang/jasa per unit kerja BNI dengan snapshot harga dan integrasi stok otomatis.
- **Milestones Rencana:**
  - [x] **Discovery & Technical Design Specification (v4.4-FINAL):** Dokumen kebutuhan domain, ERD, skema tabel `sale_number_sequences`, `sales` & `sale_items`, state machine, dynamic BCMath bounds, outermost transaction boundary, hirarki locking pembatalan multi-item, mitigasi risiko selesai.
  - [x] **Milestone 4.1:** Database Migration & Eloquent Models (`sale_number_sequences`, `sales`, `sale_items`, relasi & indexes, `SaleSchemaTest.php` 14 tests PASS).
  - [x] **Milestone 4.2 (M4.2.1–M4.2.10):** Domain Service, Stock Integration, Closure Audit, Hardening & Timezone Option B (`SaleFinancialCalculator`, `SaleNumberService`, `SaleDraftService`, `SalePostingService`, `SaleCancellationService`, `ParsesStrictSaleDates`, `tests/runner.php` exit code reliability, `APP_TIMEZONE=Asia/Jakarta` & `DB_TIMEZONE=+07:00`, 260 tests PASS).
  - [x] **Milestone 4.3 (M4.3.1–M4.3.3):** FormRequests, HTTP Controllers, Routes & JSON Lookup Endpoints (7 FormRequests, 6 Controllers, rute `sales.*` terproteksi `auth`, `SaleLookupController::workUnits`, transisi `SaleController::index()`, 286 tests PASS).
  - [x] **Milestone 4.4:** UI Implementation (293 -> 306 tests PASS):
    - [x] **M4.4.1 UI Foundation — Listing & Detail:** `sales/index.blade.php`, `sales/show.blade.php`, `components/sales/*`, aktivasi sidebar navigasi & mobile drawer, filter & pagination (293 tests PASS).
    - [x] **M4.4.2 Bon Draft Creation, Editing & Dynamic Item Management:** `sales.create`/`sales.edit`, `create.blade.php`, `edit.blade.php`, `BigInt` preview `decimal-calculator.js`, `work-unit-lookup.js`, `draft-create.js`, `draft-edit.js` (299 tests PASS).
    - [x] **M4.4.3 Bon Lifecycle UI — Posting, Cancellation & Draft Deletion:** Modal konfirmasi & anti double-submit pada `show.blade.php` + `lifecycle-actions.js` untuk `sales.post`, `sales.cancel`, dan `sales.destroy` (306 tests PASS).
  - [x] **Milestone 4.5 + Hotfix `ONLY_FULL_GROUP_BY`:** Integration Acceptance (`SaleIntegrationAcceptanceTest.php` 7 skenario / 163 assertions), perbaikan query `$statusCounts` pada `SaleController::index()` agar kompatibel dengan MySQL `ONLY_FULL_GROUP_BY`, verifikasi langsung ke MySQL `koperasi_ops` (HTML & JSON 200), total **314 tests, 2.093 assertions PASS**, serta UAT dinyatakan aman oleh pengguna.
- **Status:** **COMPLETED & VERIFIED (UAT Aman oleh Pengguna)**

---

### Phase 5: Billing (Penyusunan Tagihan Bulanan)
- **Tujuan:** Mengompilasi **Bon secara utuh** (`bon`, `posted`, `unbilled` — `TBD-04/16 DECIDED`) menjadi nota tagihan resmi per cabang penerima dan periode tanpa pemecahan Bon maupun duplikasi penagihan (fokus MVP inti tanpa fitur akuntansi/PDF/pembayaran).
- **Milestones Rencana:**
  - [x] **P5.0–P5.0.3: Billing Discovery, Technical Design, MVP Prioritization & Whole-Bon Billing** (`docs/phase5-billing-discovery.md` & `docs/phase5-billing-technical-design.md` memprioritaskan MVP + mengunci aturan **Whole-Bon Billing** `TBD-04`/`TBD-16`; usulan **Alt 3B Lock-on-Issue** dan `TBD-07`/`08`/`11`/`P5-A`/`P5-B` masih **Menunggu Persetujuan Sebelum P5.1**)
  - [ ] **P5.1:** Additive Migrations & Eloquent Models (`invoice_number_sequences`, `invoices`, `invoice_items` + `sale_id` FK).
  - [ ] **P5.2:** Core Domain Services (`CandidateQuery`, `FinancialCalculator`, `Draft`, `Issue` Whole-Bon + Alt 3B, `BillingStatusProjector`, `Void` minimal Whole-Bon).
  - [ ] **P5.3:** FormRequests, Controllers (`InvoiceSaleController` dll.), dan Routes `/billing/*`.
  - [ ] **P5.4:** Billing UI MVP (Kandidat Bon utuh, Draft, Listing, Detail, HTML Preview, Issue & Void).
  - [ ] **P5.5:** Integration Acceptance, MySQL `ONLY_FULL_GROUP_BY` Verification, Security Audit, & UAT.
- **Status:** **DISCOVERY & DESIGN IN PROGRESS (`P5.0.3` Whole-Bon Finalized — Menunggu Persetujuan TBD Tersisa)**

---

### Phase 6: Document Generator (Penerbitan Dokumen Resmi PDF)
- **Tujuan:** Menghasilkan dokumen cetak resmi dalam format PDF dengan tata letak presisi sesuai bukti dokumen stakeholder.
- **Status:** **NOT STARTED**

---

### Phase 7: Payment (Pencatatan Pembayaran & Pelunasan)
- **Tujuan:** Mencatat penerimaan pelunasan tagihan dari BNI, nomor referensi/nota kredit, dan rekonsiliasi status tagihan.
- **Status:** **NOT STARTED**

---

### Phase 8: Draft & History (Penyimpanan Progres & Histori)
- **Tujuan:** Memberikan rasa aman bagi bendahara dengan mekanisme autosave draft formulir serta riwayat penelusuran audit.
- **Status:** **NOT STARTED**

---

### Phase 9: Testing & QA (Pengujian Menyeluruh & Verifikasi Akhir)
- **Tujuan:** Pengujian end-to-end menyeluruh seluruh alur bisnis dari input barang masuk sampai ekspor PDF dan rekonsiliasi pembayaran.
- **Status:** **NOT STARTED**
