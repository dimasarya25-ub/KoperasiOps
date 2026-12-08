# SESSION HISTORY — Rekam Jejak Percakapan & Pekerjaan KoperasiOps

> **Status Dokumen:** Chronological Work & Audit Log (Diperbarui Pasca Implementasi `TBD-07`)
> **Terakhir Diperbarui:** 02 Desember 2026
> **Catatan:** Sesi terdahulu direkonstruksi dari jejak artefak direktori, metadata file di `docs/`, dan prompt ringkasan pengguna. Sesi saat ini diverifikasi langsung dari log transkrip aktif.

---

## 1. Kronologi Riwayat Sesi Pekerjaan

### Sesi 1 — Discovery & Pengumpulan Bukti Stakeholder (Awal November 2026)
- **Aktivitas:** Brainstorming kebutuhan digitalisasi operasional Koperasi Karyawan BNI. Pengumpulan bukti kartu persediaan, nota tagihan BNI, dan surat tagihan fotocopy di `docs/references/`.

---

### Sesi 2 — Penyusunan PRD Baseline (6 – 11 November 2026)
- **Aktivitas:** Perumusan dokumen PRD komprehensif (`docs/PRD_KoperasiOps (1).md`) dan penetapan acuan pengerjaan bertahap per fase.

---

### Sesi 3 — Persiapan Lingkungan & Upstream Sync (11 – 13 November 2026)
- **Aktivitas:** Pemindahan project dari OneDrive ke `C:\Projects\Projek-akhir` dan instalasi PHP 8.4 via WinGet.

---

### Sesi 4 & 5 — Audit Lingkungan, Context Engineering & Koreksi (15 November 2026)
- **Aktivitas:** Pembangunan 10 dokumen Context Engineering standar di `docs/agent-context/`, investigasi ketiadaan folder Git, investigasi ilmiah kegagalan bootstrap PHPUnit di lingkungan sandbox, penyelarasan roadmap 10 fase resmi, dan audit status keputusan teknis (PROPOSED vs DECIDED).

---

### Sesi 6 — Penetapan Keputusan Teknologi & Implementasi Tahap 1 (15 November 2026 - Malam)
- **Keputusan Teknologi Terbaru dari Pengguna:**
  1. Runtime: PHP 8.2.12 (XAMPP).
  2. Framework: Pertahankan Laravel 12.70.2 (batalkan migrasi ke Laravel 13).
  3. Basis Data: MySQL XAMPP (`koperasi_ops`).
  4. Frontend: Blade & Tailwind CSS 4; Livewire ditunda.
  5. Repositori: Terhubung ke GitHub `https://github.com/dimasarya25-ub/KoperasiOps.git`.
- **Implementasi yang Diselesaikan (Tahap 1 — System Foundation):**
  1. **Frontend:** Eksekusi `npm install` (88 paket) dan kompilasi asset Tailwind CSS 4 via Vite (`public/build/`).
  2. **Autentikasi Bendahara:** Pembuatan `AuthController` (login, logout, session regeneration, rate limiting).
  3. **Proteksi Akses:** Rute `/dashboard` dilindungi middleware `auth`, tamu dialihkan ke `/login`.
  4. **Seeder:** Pembuatan `BendaharaSeeder` dan integrasi ke `DatabaseSeeder` tanpa kredensial hardcode.
  5. **Antarmuka:** Pembuatan `layouts/guest.blade.php`, `layouts/app.blade.php` (sidebar & navbar), `auth/login.blade.php`, dan `dashboard.blade.php`.
  6. **Pengujian Otomatis:** Pembuatan `tests/Feature/AuthTest.php` dan `tests/runner.php`. 10 test (29 assertions) lulus 100%.
  7. **Dokumentasi:** Sinkronisasi status di seluruh dokumen `docs/agent-context/`.

---

### Sesi 7 — Implementasi & Final Acceptance Review Tahap 2: Master Data (17 November 2026)
- **Aktivitas:**
  1. Implementasi 6 modul Master Data: Kategori, Satuan, Cabang BNI, Unit Kerja BNI, Supplier Rekanan, Produk & Layanan.
  2. Penerapan Deletion Guard dengan SoftDeletes, alur Restore, isolasi `min_stock` untuk produk bertipe `service`.
  3. Pengujian menyeluruh: 50 test case (177 assertions) lulus 100% via `tests/runner.php`.
  4. Final acceptance review dan commit lokal oleh pengguna (`a49f2f7 feat: implement master data module`).

---

### Sesi 8 — Desain & Implementasi Phase 3: Milestone 3.1 Database Foundation (19 November 2026)
- **Aktivitas:**
  1. **Final Design Specification Phase 3:** Penyusunan dokumen arsitektur komprehensif versi 3.2-FINAL-PATCH mencakup pure ledger (penghapusan `running_balance`), `quantity unsignedInteger`, `unit_id` FK auto-populate, flat ledger `batch_uuid`, algoritma adjustment delta fisik, strict locking order, proteksi draft initial stock, dan isolasi UI Stock Overview.
  2. **Migration:** Pembuatan `database/migrations/2026_11_19_000001_create_stock_mutations_table.php` dan eksekusi pada MySQL XAMPP (`Ran` - Batch 3).
  3. **Eloquent Model:** Pembuatan `app/Models/StockMutation.php` dengan casts, scopes, dan relasi lengkap (`product`, `unit`, `supplier`, `creator`, `poster`, `reversalOf`, `reversal`).
  4. **Relasi Model Terkait:** Penambahan `stockMutations()` pada `Product`, `Unit`, `Supplier`, serta `createdStockMutations()` dan `postedStockMutations()` pada `User`.
  5. **Pengujian Skema:** Pembuatan `tests/Feature/Inventory/StockMutationSchemaTest.php` (9 tests, 49 assertions). Seluruh 59 test lulus 100% via `tests/runner.php`.
  6. **Dokumentasi:** Sinkronisasi status di seluruh dokumen `docs/agent-context/`.

---

### Sesi 9 — Implementasi Phase 3: Milestone 3.2 Domain Service & Ledger Business Logic (19 November 2026)
- **Aktivitas:**
  1. **Exception Hierarchy:** Pembuatan 14 exception class domain-specific di `app/Exceptions/` untuk menangani seluruh kondisi batas bisnis.
  2. **StockService:** Implementasi `getCurrentStock()`, `getBookBalanceAt()`, `getChronologicalTimeline()`, dan `calculateRunningBalance()` berbasis pure ledger integer arithmetic (`status IN ('posted', 'reversed')`).
  3. **StockMutationService:** Implementasi `validateDirectionConsistency()`, `validateInitialStockUniqueness()`, `postSingleMutation()` (dengan draft re-read product identity & timeline validation), `postBatchPurchase()` (dengan distinct product_id validation & `product_id ASC` locking), `postStockAdjustment()` (berbasis delta fisik - buku), dan `reverseTransaction()` (strict lock order, contra-entry opposite direction, `batch_uuid = null`, `reversal_of_id`).
  4. **Master Data & Mutation Guards:**
     - `Product` dan `Supplier` dilindungi dari soft delete jika memiliki mutasi persediaan (model event deleting & controller check).
     - Satuan dasar produk (`products.unit_id`) dikunci permanen segera setelah ada mutasi (model event updating & FormRequest validator).
     - Draft `initial_stock` dilarang dihapus (model event deleting).
     - Transaksi `posted` kebal terhadap modifikasi dan penghapusan.
  5. **Pengujian Komprehensif:** Pembuatan 7 file pengujian domain (`StockPostingTest`, `StockMasterGuardTest`, `StockConsistencyTest`, `StockBatchTest`, `StockAdjustmentTest`, `StockReversalTest`, `StockInitialStockTest`) dengan 56 skenario pengujian baru.
  6. **Hasil Pengujian:** 115 tests, 378 assertions lulus 100% via `php tests/runner.php`.
  7. **Dokumentasi:** Sinkronisasi status di seluruh dokumen `docs/agent-context/`.

---

### Sesi 10 — Implementasi & Acceptance Review Phase 3: Milestone 3.3 FormRequests & HTTP Controllers (19 November 2026)
- **Aktivitas:**
  1. **HTTP Controllers Persediaan:** Pembuatan 7 Controller terisolasi di `app/Http/Controllers/Inventory/` (`StockOverviewController`, `InitialStockController`, `StockInController`, `StockOutController`, `StockAdjustmentController`, `StockReversalController`, `StockHistoryController`). Seluruh alur mutasi didelegasikan secara ketat ke `StockMutationService` dan kalkulasi saldo ke `StockService`.
  2. **FormRequests Terisolasi:** Pembuatan 6 FormRequest di `app/Http/Requests/Inventory/` (`InitialStockRequest`, `StockInRequest`, `BatchPurchaseRequest`, `StockOutRequest`, `StockAdjustmentRequest`, `StockReversalRequest`) dengan validasi `quantity min:1`, produk fisik bertipe goods aktif, supplier aktif, distinct product ID pada batch, penolakan tipe service, dan alasan wajib.
  3. **Rute Web Terdaftar:** Pendaftaran 14 rute terproteksi middleware `auth` dan terstandarisasi dengan name `inventory.*`.
  4. **View Stubs:** Pembuatan 8 file kerangka minimum Blade di `resources/views/inventory/` untuk kebutuhan render HTTP testing.
  5. **Pengujian HTTP & Product Eligibility:** Pembuatan `tests/Feature/Inventory/InventoryHttpTest.php` (19 test cases) dan `tests/Feature/Inventory/StockProductEligibilityTest.php` (9 test cases).
  6. **Hasil Pengujian Aktual:** Total 143 tests, 511 assertions lulus 100% via `php tests/runner.php` (zero failure, zero error, zero regression).
  7. **System Analyst Acceptance & Housekeeping:** Milestone 3.3 dinyatakan ACCEPTED. Housekeeping validasi eksplisit produk aktif (goods, is_active, not soft-deleted) di seluruh layer selesai.

---

### Sesi 11 — Implementasi Phase 3: Milestone 3.4A Inventory UI Foundation (20 November 2026)
- **Aktivitas:**
  1. **Stock Overview (`resources/views/inventory/overview.blade.php`):** Desain visual lengkap dengan 4 metric cards (Total Barang Fisik, Stok Aman, Stok Menipis, Stok Habis), warning banner untuk saldo negatif bila ada, toolbar filter kategori dan status stok, tabel stok kronologis dengan badge warna, dan tautan aksi cepat ke Saldo Awal, Stock In, Stock Out, Opname Fisik, dan Riwayat Mutasi.
  2. **Initial Stock Form (`resources/views/inventory/initial-stock/create.blade.php`):** Formulir khusus inisialisasi saldo awal, dropdown produk dinamis yang hanya menampilkan produk goods aktif tanpa riwayat saldo awal, auto-display satuan dasar via dataset, alert aturan bisnis pure ledger, modal konfirmasi sebelum submit, dan proteksi double-submission.
  3. **Stock In Form (`resources/views/inventory/in/create.blade.php`):** Formulir pengadaan barang masuk dengan tab switch antara "Pembelian Tunggal" (Single) dan "Faktur Multi-Barang (Batch Purchase)", auto-populate satuan dasar produk, live calculation ringkasan batch, validasi pencegahan duplikasi produk dalam satu faktur di sisi client, re-hidrasi form dari `old('items')`, dan proteksi double-submission.
  4. **Sidebar Navigation (`resources/views/layouts/app.blade.php`):** Mengaktifkan menu "Persediaan" pada sidebar dan navbar dengan status Tahap 3 serta sub-menu konteks aktif.
  5. **Pengujian Tampilan (`tests/Feature/Inventory/StockViewRenderTest.php`):** Pembuatan 4 skenario test feature baru untuk pengujian render visual halaman, filter, pencarian, dan pemisahan produk initial stock.
  6. **Hasil Pengujian Aktual:** Total 147 tests, 541 assertions lulus 100% via `php tests/runner.php` (zero failure, zero error, zero regression).
  7. **Kompilasi Asset:** `npm run build` sukses dalam 1.69s (Tailwind CSS 4 & Vite).

---

### Sesi 12 — Implementasi & Verifikasi Phase 3: Milestone 3.4B Dedicated Flows Lanjutan (20 November 2026)
- **Aktivitas:**
  1. **Stock Out Form (`resources/views/inventory/out/create.blade.php`):** Formulir pengeluaran non-penjualan mendukung tipe `internal_use` dan `donation`, dropdown produk fisik goods aktif, auto-display satuan dasar dan kode produk, validasi alasan wajib, konfirmasi modal sebelum submit, serta proteksi double-submission.
  2. **Stock Adjustment Form (`resources/views/inventory/adjustment/create.blade.php`):** Formulir opname fisik gudang dengan integrasi live preview delta melalui AJAX/JSON ke backend (`StockAdjustmentController::create` dengan header `wantsJson()`). Menghitung $\Delta = \text{Fisik} - \text{Buku}$ secara deterministik, menampilkan arah IN/OUT/NO-OP beserta penjelasan konteks akuntansi, dan proteksi submit delta nol atau saldo negatif.
  3. **Riwayat Mutasi Persediaan (`resources/views/inventory/history/index.blade.php`):** Toolbar filter pencarian terintegrasi (produk, jenis mutasi, status transaksi `posted`/`reversed`/`draft`, dan rentang tanggal), badge audit color-coded, pagination link, serta empty state informatif.
  4. **Detail Mutasi & Modal Reversal Contra-Entry (`resources/views/inventory/history/show.blade.php`):** Kartu audit trail komprehensif (waktu transaksi, created_by, posted_by, batch_uuid, reference_number, supplier, reason, notes). Modal konfirmasi reversal hanya dapat diakses pada transaksi sah `posted` yang bukan reversal. Menampilkan banner contra-entry trail dan mencegah reversal-of-reversal.
  5. **Kartu Stok Kronologis Pure Ledger Running Balance (`resources/views/inventory/history/card.blade.php`):** Tampilan kartu persediaan per produk terurut `transaction_at ASC, id ASC`. Menampilkan KPI Saldo Akhir Saat Ini, Total Masuk (IN), Total Keluar (OUT), Jumlah Entri Ledger, alert status ambang batas `min_stock`, penjelasan integritas pure ledger, dan tabel kronologis saldo berjalan langkah-demi-langkah.
  6. **Pengujian Feature Views:** Menambahkan 5 skenario test feature komprehensif pada `tests/Feature/Inventory/StockViewRenderTest.php` mencakup render Stock Out, AJAX preview adjustment, Stock History Index, Show Detail & Reversal Modal, serta Stock Card running balance.
  7. **Hasil Pengujian Aktual:** Total 152 tests, 594 assertions lulus 100% via `php tests/runner.php` (0 failures, 0 errors, zero regression).
  8. **Kompilasi Asset Produksi:** `npm run build` sukses dalam 25.03s (`app-DII7c4fO.css` 84.54 kB, `app-Bwn9szyo.js` 59.22 kB).
  9. **Kepatuhan Git:** `git diff --check` lulus tanpa whitespace errors. Tidak ada `git add`, `git commit`, atau `git push`.

---

### Sesi 13 — Integration Acceptance & Documentation Checkpoint Phase 3: Milestone 3.5 (20 November 2026)
- **Aktivitas:**
  1. **Audit Integrasi 10 Alur Persediaan:** Audit menyeluruh terhadap Initial Stock, Stock In Single, Stock In Batch, Stock Out, Stock Adjustment, History Index, Transaction Detail, Reversal Modal, Stock Card, dan Stock Overview.
  2. **Audit Konsistensi Method Opname:** Meneliti implementasi `postStockAdjustment()` pada domain service dan controller. Menambahkan method alias resmi `adjustStock()` pada `StockMutationService` untuk memastikan kompatibilitas arsitektur penuh tanpa duplikasi logika bisnis.
  3. **Pembuatan Test Suite Integrasi (`tests/Feature/Inventory/StockIntegrationAcceptanceTest.php`):**
     - **Skenario A:** Alur siklus normal produk (Initial Stock $\rightarrow$ Purchase $\rightarrow$ Internal Use $\rightarrow$ Opname Fisik $\rightarrow$ Overview & Stock Card).
     - **Skenario B:** Batch purchase atomicity, konsistensi UUID/referensi, penolakan produk duplikat, dan rollback all-or-nothing bila terdapat produk service.
     - **Skenario C:** Stock adjustment delta (positif IN, negatif OUT, nol NO-OP), sinkronisasi preview AJAX vs submit, serta penolakan opname historis yang berakibat defisit minus di masa depan.
     - **Skenario D:** Reversal matrix (pembelian, pengeluaran, opname), arah contra-entry berlawanan, status transition ke reversed, penolakan reversal-of-reversal, penolakan double reversal, dan rollback atomik jika reversal memicu saldo minus.
     - **Skenario E:** Ledger chronology deterministic ordering (`transaction_at ASC, id ASC`), verifikasi running balance langkah-demi-langkah, dan kesetaraan mutlak saldo Stock Overview dan Kartu Stok.
  4. **Hasil Pengujian Aktual:** Total 157 tests, 694 assertions lulus 100% via `php tests/runner.php` (0 failures, 0 errors, zero regression).
  5. **Verifikasi Asset & Migrasi MySQL:** `npm run build` sukses (2.70s), `php artisan migrate:status` mengonfirmasi seluruh 10 migrasi (termasuk Batch 3 `stock_mutations`) berstatus `Ran`.
  6. **Kepatuhan Git Mutlak:** `git diff --check` lulus 0 errors. Tidak ada commit/push.

---

### Sesi 14 — Discovery, Micro-Revisions, dan Implementasi Milestone 4.1: Database Foundation & Eloquent Models (20–21 November 2026)
- **Aktivitas:**
  1. **Finalisasi Discovery & Technical Design (v4.4-FINAL):** Perumusan arsitektur Phase 4 (Sales & Bon Unit Kerja BNI), mitigasi risiko aritmatika desimal via Dynamic BCMath Bounds, penegasan batas transaksi terluar pada `SalePostingService`, hirarki penguncian pembatalan multi-item (`Product ASC -> StockMutation ASC`), sequence generator collision-safe per tipe dan periode, serta kebijakan 3 timestamp presisi.
  2. **Eksekusi 3 Migration Phase 4 di MySQL `koperasi_ops`:**
     - `2026_11_21_000001_create_sale_number_sequences_table`: tabel sequence dengan unique composite key `(transaction_type, period)`.
     - `2026_11_21_000002_create_sales_table`: tabel header transaksi penjualan/bon, kolom nullable saat draft (`sale_number`, `branch_id`, `work_unit_id`, `pic_name`, `transaction_at`, `billing_status`), tanpa kolom `batch_uuid` sesuai instruksi khusus, foreign keys `restrictOnDelete`.
     - `2026_11_21_000003_create_sale_items_table`: detail item penjualan, snapshot `unit_name_snapshot`, anti-duplikasi produk `uq_sale_items_sale_product`, `stock_mutation_id unique nullable`, tipe nominal `DECIMAL(15,2)`, foreign keys `restrictOnDelete`.
  3. **Pembuatan Eloquent Models:**
     - `App\Models\SaleNumberSequence`
     - `App\Models\Sale` (casts desimal, scopes `bon`, `direct`, `draft`, `posted`, `cancelled`, `unbilled`, relasi ke `Branch`, `WorkUnit`, `User`, `SaleItem`, deletion guard perlindungan status non-draft).
     - `App\Models\SaleItem` (casts desimal, relasi ke `Sale`, `Product`, `Unit`, `StockMutation`, accessor `bni_unit_price`, deletion guard).
     - Penambahan relasi `sales(): HasMany` pada model `Branch` dan `WorkUnit`.
  4. **Pembuatan Test Suite Skema (`tests/Feature/Sales/SaleSchemaTest.php`):**
     - 14 automated tests menguji seluruh 12 poin ketentuan (eksistensi tabel, kelengkapan kolom, keunikan nomor bon & sequence, keunikan produk per bon, keunikan mutasi stok, FK restrictOnDelete, integritas nullable draft, kepatuhan desimal presisi, relasi model dua arah, default nilai header draft, dan perlindungan penghapusan posted/cancelled).
  5. **Hasil Pengujian Aktual:** Total **171 tests, 806 assertions PASS 100%** via `php tests/runner.php` (zero regression).
  6. **Kepatuhan Git Mutlak:** `git diff --check` 0 errors. Tidak ada operasi commit/push.

---

### Sesi 15 — Implementasi Milestone 4.2.1 s.d. 4.2.7: Domain Services, Audit & Hardening Phase 4 (21–25 November 2026)
- **Aktivitas:**
  1. **M4.2.1 `SaleFinancialCalculator`:** Implementasi aritmetika BCMath skala 2, batas overflow `DECIMAL(15,2)` (`9999999999999.99`), penolakan `float`, penolakan `cooperative_price = null`, dan penolakan fee negatif (`NegativeFeeNotAllowedException` sesuai TBD-13).
  2. **M4.2.2 `SaleNumberService`:** Implementasi generator `BON-YYYYMM-XXXX` atomik per `(transaction_type, period)` dengan `lockForUpdate()` sebelum fallback `insertOrIgnore()` dan wajib transaksi aktif (`ActiveTransactionRequiredException`). Teruji konkurensi nyata MySQL/InnoDB (20 worker paralel, 0 duplikasi, 0 error).
  3. **M4.2.3 `SaleDraftService`:** Implementasi manajemen siklus draft (`createDraft`, `updateDraft`, `addItem`, `updateItem`, `removeItem`, `deleteDraft`) dengan penghapusan children sebelum parent dan proteksi status non-draft.
  4. **M4.2.4 `SalePostingService`:** Implementasi outermost `DB::transaction(..., 3)`, validasi kondisional Bon (Branch aktif, WorkUnit aktif milik Branch, `pic_name`), TBD-15 `transaction_at`, lock `Product ASC`, snapshot final, alokasi `sale_number`, dan integrasi `StockMutationService::postSingleMutation()`. Teruji konkurensi nyata MySQL/InnoDB (oversell race & opposite-order multi-item).
  5. **M4.2.5 `SaleCancellationService`:** Implementasi `CannotCancelBilledSaleException`, Billing Guard (`unbilled`), lock hierarchy `Sale -> SaleItem -> Product ASC -> StockMutation ASC`, dan reversal atomik via `StockMutationService::reverseTransaction()`. Teruji konkurensi nyata MySQL/InnoDB (double-cancel race, opposite-order cancel, dan mixed cancel+post).
  6. **M4.2.6 Closure Audit:** Audit read-only lintas-service, transaction boundaries, lock hierarchy, dan kontrak Billing Phase 5 (0 CRITICAL, 1 HIGH, 2 MEDIUM, 4 LOW, 2 INFORMATIONAL).
  7. **M4.2.7 Hardening & Test Runner Reliability:** Penutupan temuan `H-01`, `M-01`, `M-02`, `L-01`, `L-03`, dan `I-02` melalui `ParsesStrictSaleDates`, perbaikan `Sale::scopeUnbilled()` (`posted + unbilled`), guard `'direct'` di `assertDraftStatus()`, validasi tipe `items` di `createDraft()`, serta propagasi exit code pada `tests/runner.php`.
  8. **M4.2.8–M4.2.9 Timezone Preflight Audit & MySQL Semantics Verification:** Audit read-only alur waktu Inventory Phase 3 & Sales Phase 4, verifikasi `INFORMATION_SCHEMA` (`DATE`/`DATETIME`/`TIMESTAMP`), verifikasi `MySqlConnector`, dan round-trip probe pada temporary table MySQL. Memilih Option B (`Asia/Jakarta`) dan memverifikasi tabel transaksi memiliki `0` baris.
  9. **M4.2.10 Timezone Configuration Implementation (Option B):** Penetapan `APP_TIMEZONE=Asia/Jakarta` pada `config/app.php` & `.env`/`.env.example` serta `DB_TIMEZONE=+07:00` pada `config/database.php` (`mysql` & `mariadb`). Terverifikasi `date_default_timezone_get() = Asia/Jakarta`, `@@session.time_zone = +07:00` (bertahan lintas `DB::reconnect()`), round-trip `DATETIME`/`TIMESTAMP` konsisten, serta `ISSUE-09` ditutup (`RESOLVED`).
  10. **Hasil Pengujian Aktual:** Total **260 tests, 1150 assertions PASS 100%** (`tests/Feature/Sales`: 73 tests, 406 assertions; `tests/Feature/Inventory`: 107 tests, 517 assertions), `git diff --check` lulus 0 errors.

---

### Sesi 16 — Implementasi Milestone 4.3.1 s.d. 4.3.3: FormRequests, HTTP Controllers, Routes & Lookup Endpoints (25 November 2026)
- **Aktivitas:**
  1. **M4.3.1 Sales FormRequests:** Implementasi `BaseSaleRequest`, `StoreSaleDraftRequest`, `UpdateSaleDraftRequest`, `StoreSaleItemRequest`, `UpdateSaleItemRequest`, `PostSaleRequest`, dan `CancelSaleRequest` dengan validasi strict `Asia/Jakarta` dates, anti-duplikasi produk, batas `DECIMAL(15,2)`, blokir Direct Sales, dan blokir field sensitif lifecycle/kalkulasi. (`SaleFormRequestTest`: 7 tests, 210 assertions PASS).
  2. **M4.3.2 Sales HTTP Controllers & Exception Mapping:** Implementasi `BaseSalesController`, `SaleController`, `SaleItemController`, `SalePostingController`, dan `SaleCancellationController` yang mendelegasikan seluruh mutasi ke Domain Services M4.2 via `servicePayload()`/`cancellationReason()` serta memetakan domain exception (`404`, `409`, `422`, `500` tanpa masking). (`SaleControllerTest`: 9 tests, 97 assertions PASS).
  3. **M4.3.3 Sales Routes & JSON Lookup Endpoints:**
     - Pendaftaran 11 rute `sales.*` terproteksi middleware `web` + `auth` pada `routes/web.php` (termasuk `GET /sales/lookups/work-units` sebelum `{sale}` dengan constraint `whereNumber`).
     - Implementasi `SaleController::index()` (JSON read-only untuk `expectsJson()`, fallback HTML redirect ke `route('dashboard')` dengan `session()->reflash()` hingga M4.4 UI siap).
     - Implementasi `SaleLookupController::workUnits()` mengembalikan `{ data: [{ id, name }] }` hanya untuk Cabang aktif dan Unit Kerja aktif.
     - Pembuatan `SalesRoutesTest` (4 tests, 139 assertions) dan `WorkUnitLookupTest` (6 tests, 28 assertions).
  4. **Hasil Pengujian Aktual:** Total **286 tests, 1624 assertions PASS 100%** (`tests/Feature/Sales`: 99 tests, 880 assertions; `tests/Feature/Inventory`: 107 tests, 517 assertions), `php artisan route:list --path=sales` menampilkan 11 rute, `git diff --check` exit `0`.

---

### Sesi 17 — Implementasi Milestone 4.4.1: Sales UI Foundation — Bon Listing & Detail (25 November 2026)
- **Aktivitas:**
  1. **Design Discovery & UI Inspection:** Membaca `.agents/skills/design-taste-frontend/SKILL.md` dan mengadaptasi prinsip relevan (kesatuan sistem visual, equal edges, `tabular-nums`, hierarki tipografi, status badge jelas tanpa warna ungu/violet dekoratif) agar sesuai karakter aplikasi administrasi operasional koperasi (`layouts/app.blade.php`).
  2. **Komponen Reusable & Layout:** Pembuatan `resources/views/components/sales/status-badge.blade.php`, `currency.blade.php` (pure string formatting tanpa float rounding), `empty-state.blade.php`, serta aktivasi link `Bon & Penjualan` dan tombol mobile sidebar drawer pada `resources/views/layouts/app.blade.php`.
  3. **Read-Only Controller Queries:** Pembaruan `SaleController::index()` (filter aman via `Validator`, `Sale::bon()`, eager loading, status count faktual, sorting `transaction_date DESC, id DESC`, `paginate(15)->withQueryString()`, tetap mendukung JSON) dan `SaleController::show()` (`Sale::bon()`, items urut `id`).
  4. **Blade Pages & Testing:** Pembuatan `resources/views/sales/index.blade.php` dan `resources/views/sales/show.blade.php`, penambahan `tests/Feature/Sales/SaleViewRenderTest.php` (7 tests, 90 assertions) & pembaruan `SalesRoutesTest`.
  5. **Browser Visual QA Check:** Percobaan via `browser` subagent terblokir karena remote debugging Chrome (`DevToolsActivePort`) belum aktif di host; dicatat jujur tanpa klaim UAT browser.
  6. **Hasil Pengujian Aktual:** `npm run build` PASS (`app-BVub9yaB.css`), total **293 tests, 1715 assertions PASS 100%** (`tests/Feature/Sales`: 106 tests, 971 assertions; `tests/Feature/Inventory`: 107 tests, 517 assertions), `git diff --check` exit `0`.

---

### Sesi 18 — Implementasi Milestone 4.4.2: Bon Draft Creation, Editing & Dynamic Item Management (25 November 2026)
- **Aktivitas:**
  1. **Routes & Controller Read-Only Extensions:** Pendaftaran `sales.create` (`GET /sales/create`) dan `sales.edit` (`GET /sales/{sale}/edit` khusus `bon` + `draft`, redirect ke `sales.show` + error bagi `posted`/`cancelled` atau `409` JSON) serta implementasi `SaleController::create()` dan `SaleController::edit()`.
  2. **Decimal-Safe `BigInt` & Modular Vanilla JS:** Pembuatan `resources/js/sales/decimal-calculator.js` (`BigInt` minor units tanpa floating-point `Number`, deteksi overflow `9999999999999.99` & fee negatif), `work-unit-lookup.js` (Fetch API `GET /sales/lookups/work-units?branch_id=...` dengan `AbortController` & reset unit saat cabang berubah), `draft-create.js`, dan `draft-edit.js` (operasi HTTP terpisah header/item via Fetch API dengan sync server totals).
  3. **Blade Views & CTA Links:** Pembuatan `resources/views/sales/create.blade.php` & `edit.blade.php`, tombol `Buat Bon Baru` di `sales/index.blade.php` & sidebar `layouts/app.blade.php`, serta tombol `Edit Draft` khusus draft pada `sales/show.blade.php`.
  4. **Browser Check:** Percobaan `browser` subagent ke preview server lokal `http://127.0.0.1:8098` terblokir karena Chrome remote debugging (`DevToolsActivePort`) masih tidak aktif di host; preview server dimatikan dan database preview dibersihkan tanpa menyentuh konfigurasi Apache global maupun MySQL `koperasi_ops`.
  5. **Hasil Pengujian Aktual:** Node JS BigInt calculator unit test (6 skenario) PASS, `npm run build` PASS (`app-ZjQfwJQ3.css`, `app-3bIn1HLG.js`), `php artisan route:list --path=sales` menampilkan 13 rute, total **299 tests, 1813 assertions PASS 100%** (`tests/Feature/Sales`: 112 tests, 1069 assertions; `tests/Feature/Inventory`: 107 tests, 517 assertions), `git diff --check` exit `0`.

---

### Sesi 19 — Implementasi Milestone 4.4.3: Bon Lifecycle UI (Posting, Cancellation & Draft Deletion) (27 November 2026)
- **Aktivitas:**
  1. **Lifecycle Actions JS & Modals:** Pembuatan `resources/js/sales/lifecycle-actions.js` dan pembaruan `resources/js/app.js` serta `resources/views/sales/show.blade.php` untuk tiga tindakan siklus hidup Bon:
     - **Posting Bon (`sales.post`):** Modal pada status `draft` memuat ringkasan Cabang/Unit/PIC/Tanggal/Daftar Item, penjelasan pengurangan stok fisik & penguncian `POSTED`, input eksplisit `transaction_at` (`datetime-local` WIB tanpa auto-fill `now()`/tengah malam), proteksi double-submit, dan auto-reopen modal beserta error validasi/domain (`StockInsufficientException`, dll.).
     - **Pembatalan Bon (`sales.cancel`):** Modal pada status `posted` memuat peringatan pembatalan penuh seluruh transaksi (tanpa partial cancellation) dan syarat seluruh item `unbilled`, textarea wajib `cancellation_reason`, dialog konfirmasi, dan anti double-submit.
     - **Penghapusan Draft (`sales.destroy`):** Modal konfirmasi penghapusan permanen khusus status `draft` menuju `sales.index` (tidak dirender pada `posted`/`cancelled`).
  2. **Testing & Build:** Pembuatan `tests/Feature/Sales/SaleLifecycleUiTest.php` (`7 tests, 97 assertions PASS`), full suite **306 tests, 1910 assertions PASS**, `npm run build` PASS (`app-Bn3sIm_V.css`, `app-DSZNS_tO.js`), `php artisan route:list --path=sales` menampilkan 13 rute, `git diff --check` exit `0`.
  3. **Browser Check:** Readiness probe via `browser` subagent (`chrome_devtools` MCP) tetap gagal terhubung karena `DevToolsActivePort` Chrome belum tersedia pada host (`ENOENT`), dicatat jujur beserta panduan manual UAT desktop (`1440px`) & mobile (`390px`).

---

## 2. Ringkasan Perintah Penting yang Dijalankan

| Perintah | Hasil | Keterangan |
|---|---|---|
| `npm install` | Success (88 packages) | Instalasi dependensi Tailwind CSS 4 & Vite |
| `npm run build` | Success (3.45s) | Kompilasi asset CSS (`app-Bn3sIm_V.css`) & JS (`app-DSZNS_tO.js`) |
| `php artisan migrate` | Success (Batch 4 Ran) | Migrasi 3 tabel Phase 4 ke basis data MySQL `koperasi_ops` |
| `php artisan route:list --path=sales` | 13 routes registered | Seluruh rute `sales.*` terproteksi `auth` |
| `php tests/runner.php` | `OK (306 tests, 1910 assertions)` | Eksekusi full test suite Phase 1–4.4.3 dengan propagasi exit code |

---

## 3. Kesepakatan yang Tidak Boleh Dilanggar

1. **Lokasi Kerja:** Tetap di `C:\Projects\Projek-akhir`.
2. **Kerahasiaan:** Dilarang mengekspos isi `.env` atau kredensial rahasia.
3. **Versi Dependensi:** Jangan mengubah versi Laravel 12.70.2 dan PHP 8.2.12 tanpa persetujuan.
4. **Git Remote:** Dilarang melakukan `git push` tanpa izin pengguna.
5. **Git Policy:** Dilarang menjalankan `git add`, `git commit`, atau `git push`.
6. **Kesesuaian Scope:** Dilarang membuat fitur di luar fase dan milestone yang sedang dikerjakan.

---

## Milestone 4.5 — Phase 4 Integration Acceptance & Final Audit (27 November 2026)

### Ringkasan Eksekusi
- Melakukan audit integrasi lintas fase (**Phase 2 Master Data -> Phase 3 Inventory -> Phase 4 Sales/Bon**) mencakup schema, models, domain services (`SaleDraftService`, `SalePostingService`, `SaleCancellationService`, `SaleFinancialCalculator`, `SaleNumberService`), FormRequests, Controllers, Routes, Blade UI, serta Vanilla JS modules.
- Melakukan audit keamanan & konsistensi: verifikasi `Route::middleware('auth')` untuk seluruh 13 route `sales.*`, isolasi kepemilikan item lintas Bon (404), FormRequest whitelist (`safe()->only(...)`), proteksi lifecycle model (`Sale::deleting`, `SaleItem::deleting`, `StockMutation::updating/deleting`), BCMath & `BigInt` decimal integrity, serta ketiadaan `$request->all()` pada Controller maupun `DB::commit()` / `parseFloat` / `(float)` pada jalur Sales.
- Menambahkan end-to-end integration acceptance test suite `tests/Feature/Sales/SaleIntegrationAcceptanceTest.php` yang mencakup 7 skenario penerimaan penuh (happy path barang & pengurangan stok via HTTP, happy path jasa tanpa mutasi stok, insufficient stock atomic rollback tanpa kenaikan sequence nomor Bon, pembatalan campuran barang+jasa dengan contra-entry reversal, billing lock anti-cancellation 409/error, isolasi lintas Bon + auth guard + proteksi hapus draft vs posted, serta immutabilitas snapshot historis vs sinkronisasi/validasi perubahan Master Data).

### Verifikasi Teknis
- `php tests/runner.php tests/Feature/Sales/SaleIntegrationAcceptanceTest.php`: **OK (7 tests, 163 assertions)** (exit code `0`).
- `php tests/runner.php`: **OK (313 tests, 2073 assertions)** (exit code `0`).
- `npm run build` (`vite v7.3.8`): **PASS** (`manifest.json` 0.33 kB, `app-Bn3sIm_V.css` 90.63 kB, `app-DSZNS_tO.js` 96.04 kB, exit code `0`).
- `php artisan route:list --path=sales`: **13 routes** terdaftar di bawah middleware `auth` (exit code `0`).
- `git diff --check`: **0 errors** (exit code `0`).
- Catatan Browser UAT: Chrome DevTools MCP masih terblokir pada host (`DevToolsActivePort` missing / `ENOENT`). UAT visual interaktif desktop (`1440px`) dan mobile (`390px`) dicatat sebagai **Pending Manual Browser UAT** menggunakan `php artisan serve --host=127.0.0.1 --port=8000`.
- Catatan Teknis Minor (Observasi):
  - SQLite `:memory:` mengembalikan kolom `NUMERIC`/`DECIMAL` sebagai integer/float pada `getRawOriginal()` dan mengalami presisi `REAL` 64-bit; seluruh tampilan Sales Blade menggunakan `getRawOriginal(...)` pada production MySQL agar presisi `DECIMAL(15,2)` tetap utuh.
  - Header tanggal pembaruan pada `BUSINESS_RULES.md`, `TECHNICAL_DECISIONS.md`, dan `OPEN_ISSUES.md` masih mencantumkan tanggal/milestone lama secara informasional meskipun isi butirnya sudah mencakup Phase 4 (`ISSUE-07` & `ISSUE-08` tetap `OPEN`, `ISSUE-09` tetap `RESOLVED`).

---

## Hotfix MySQL `ONLY_FULL_GROUP_BY` & Phase 5 P5.0 Discovery & Technical Design (27 November 2026)

### 1. Hotfix `SaleController::index()` & Verifikasi UAT Phase 4
- **Perbaikan:** Menghilangkan kolom warisan (`sales.*` dan subquery `items_count`) serta ordering pada query agregasi `$statusCounts` di `app/Http/Controllers/Sales/SaleController.php` menggunakan `->reorder()->select('sales.status')->selectRaw('COUNT(*) as aggregate')->groupBy('sales.status')` agar kompatibel penuh dengan MySQL `ONLY_FULL_GROUP_BY` tanpa melemahkan mode strict database.
- **Pengujian & Verifikasi:** Menambahkan test ringkasan status & `items_count` pada `tests/Feature/Sales/SaleViewRenderTest.php` (`8 tests, 110 assertions PASS`), full test suite **314 tests, 2.093 assertions PASS**, serta verifikasi query langsung terhadap database MySQL `koperasi_ops` aktual dengan hasil HTML & JSON HTTP `200`.
- **Konfirmasi Pengguna:** Phase 4 — Sales & Bon dinyatakan selesai dan UAT aman oleh pengguna.

### 2. Milestone P5.0 — Phase 5 Billing / Invoicing Discovery & Technical Design
- **Aktivitas (Tanpa Coding / Tanpa Migration):**
  - Membaca dan mengaudit sinkronisasi antara `docs/PRD_KoperasiOps (1).md`, dokumen Phase 4, bukti referensi stakeholder, dan source code aktual Phase 4 (`Sale`, `SaleItem`, `SaleFinancialCalculator`, `SalePostingService`, `SaleCancellationService`, migrations, routes).
  - Mengidentifikasi perbedaan kontrak aktual: `sales`/`sale_items` vs `bons`/`bon_items` pada PRD lama, ketiadaan `is_billable` & `sales.batch_uuid`, jebakan `Sale::scopeUnbilled()` terhadap `partially_billed`/`direct`, serta stack aktif Blade + Tailwind 4 + Vanilla JS (`TEC-04`).
  - Menyusun `docs/phase5-billing-discovery.md` (analisis kandidat `('bon','posted','unbilled')`, anti-double billing lifecycle matrix, multi-unit relational navigation `invoice_items -> sale_items -> sales -> work_units`, partial billing per item vs split-quantity, pembatalan & re-billing, BCMath, numbering `TBD-07`, TBD registry lengkap, dependensi Phase 6/7).
  - Menyusun `docs/phase5-billing-technical-design.md` (ERD Mermaid, skema `invoice_number_sequences`/`invoices`/`invoice_items`, strategi `active_sale_item_id` nullable `UNIQUE`, lock order `Invoice -> InvoiceItem -> Sale(ASC) -> SaleItem(ASC) -> InvoiceNumberSequence` agar tidak deadlock inversion dengan `SaleCancellationService`, status transition matrix, rencana service/controller/test/migrasi aman, serta daftar persetujuan sebelum `P5.1`).
- **Status:** Menunggu review dan persetujuan pengguna sebelum memasuki **P5.1**.

---

## Milestone P5.0.1 — Billing Technical Design Refinement (27 November 2026)

### Penyempurnaan Desain (Design-Only, Tanpa Coding / Migration)
- **Status Klasifikasi Tegas:** Memisahkan dengan ketat `VERIFIED`, `DECIDED`, `ASSUMPTION`, **`RECOMMENDATION`** (Alt 3A, partial billing item-utuh tanpa split-quantity, single-branch multi-unit, multiple invoices per branch/bulan tanpa unique `branch+period`, void invoice unpaid dengan histori utuh), dan **`TBD`** (`TBD-07`, `TBD-04/TBD-16`, `TBD-P5-B`, `TBD-P5-A`, `TBD-11`, `TBD-08`) tanpa menutup satu pun `TBD`.
- **Perilaku Stale Cancelled Bon pada Draft Reservation:** Memastikan draft tidak pernah otomatis `issued`, `issueInvoice()` selalu memvalidasi ulang status `Sale` (`posted`), menolak item dari Bon `cancelled` (`StaleInvoiceCandidateException`), dan menyediakan hapus per-item maupun hapus massal item batal pada UI draft.
- **Alur `InvoiceCancellationService` & Anti-Lock-Inversion:** Mengunci `Invoice -> InvoiceItem (id ASC) -> Sale (id ASC) -> SaleItem (id ASC)` searah dengan Phase 4, memvalidasi ulang status sumber, hanya mengembalikan item yang memenuhi kondisi valid ke `'unbilled'`, dan menghitung ulang `sales.billing_status`.
- **Evaluasi `cooperative_price` Nullable:** Memverifikasi schema `sale_items` (`DECIMAL(15,2) NULL`) vs `SaleFinancialCalculator`; melarang konversi `null` menjadi `'0.00'` di `invoice_items` maupun `invoices.total_cooperative_amount`, serta tidak mengarang aturan Fee KOP untuk layanan jasa (`TBD-08`).
- **Kepastian `payment_status` & `TBD-07`:** Menegaskan `payment_status` bernilai `NULL` saat draft/cancelled dan `'unpaid'` saat issued (khusus kesiapan Phase 7), serta sequence nomor invoice terpisah yang dialokasikan hanya saat issuance dengan format & counter awal tetap `TBD-07`.

---

## Milestone P5.0.2 — Billing MVP Scope Reduction & Prioritization (27 November 2026)

### Penyesuaian Strategis Scope MVP (Design-Only, Tanpa Coding / Migration)
- **Prioritas Pengguna:** Memfokuskan Phase 5 strictly pada inti penagihan MVP (kandidat Bon `posted`/`unbilled`, draft single-branch multi-unit, kalkulasi snapshot BCMath/null-safe, atomic `issue` + sinkronisasi `sales.billing_status`, anti-double billing, listing/detail/HTML preview, dan void minimal `unpaid`) serta menunda seluruh fitur pendukung ke Phase 6, Phase 7, atau backlog.
- **Penyederhanaan Arsitektur Anti-Double Billing (`Alt 3A -> Alt 3B Lock-on-Issue`):** Merekomendasikan **Alt 3B** sebagai default MVP: draft invoice tidak mengunci `SaleItem` (`active_sale_item_id = NULL`), sedangkan saat `issueInvoice()` sistem mengunci deterministik `Invoice -> InvoiceItem -> Sale ASC -> SaleItem ASC`, memvalidasi ulang status, lalu mengklaim `active_sale_item_id = sale_item_id` (`UNIQUE`). Konflik two-draft overlap dan item Bon `cancelled` ditolak dengan pesan jelas serta pembersihan item stale dari draft.
- **Partial Billing & Consequence of `partially_billed`:** Menegaskan satu baris `sale_items` ditagihkan utuh (tanpa split quantity), sementara pemilihan subset baris dalam 1 Bon memproyeksikan `sales.billing_status = 'partially_billed'` (yang memblokir pembatalan Bon di Phase 4) dan tetap berstatus `TBD-04/TBD-16`.
- **Backlog & Pembagian Milestone Ramping:** Menandai PDF/DOCX (Phase 6), Pembayaran & bukti (Phase 7), credit note kompleks, analitik lanjutan, akuntansi penuh, multi-role/approval, import Excel, otomatisasi penagihan, dan split-quantity sebagai backlog/out-of-scope Phase 5; menyusun roadmap implementasi ramping **P5.1 – P5.5**.

---

## Milestone P5.0.3 — Finalize Whole-Bon Billing Rule (27 November 2026)

### Penetapan Aturan Whole-Bon Billing (Design-Only, Tanpa Coding / Migration)
- **Keputusan Bisnis Final (`TBD-04` & `TBD-16` -> `DECIDED`):** Satu Bon wajib ditagihkan secara **utuh** dalam satu invoice dan tidak boleh dipecah ke beberapa invoice. Satu invoice boleh menggabungkan beberapa Bon dan multi-unit kerja dari cabang yang sama.
- **Dampak Teknis yang Didokumentasikan:**
  - `InvoiceCandidateQueryService`: menyajikan & memilih kandidat berbasis **Bon utuh** (`sales.transaction_type = 'bon'`, `sales.status = 'posted'`, `sales.billing_status = 'unbilled'`, seluruh `sale_items` `'unbilled'`).
  - `InvoiceDraftService`: menambah/menghapus kandidat per `sale_id` utuh (`addSales` / `removeSale`), memastikan seluruh `sale_items` dari setiap Bon terpilih masuk bersama.
  - `InvoiceIssuanceService`: memvalidasi kelengkapan 100% `sale_items` per Bon di bawah lock `Sale (ASC) -> SaleItem (ASC)`, memproyeksikan `sales.billing_status = 'billed'` secara konsisten tanpa menghasilkan `partially_billed` dalam alur normal MVP (tetap mempertahankan enum Phase 4).
  - `InvoiceCancellationService`: memverifikasi & memulihkan keseluruhan item Bon terkait secara konsisten menjadi `'unbilled'`.
  - **Audit Constraint Database:** Menganalisis bahwa `uq_invoice_items_active_sale_item` menjaga keunikan per `sale_item_id`, sementara jaminan satu Bon utuh tidak terpecah antar-invoice dipegang oleh lock pesimistik `Sale (id ASC)` + validasi kelengkapan di service + kolom `sale_id` pada `invoice_items` (menjaga tetap 3 tabel tanpa bloat tabel ke-4).
- **TBD yang Tetap Terbuka:** `TBD-07`, `TBD-08`, `TBD-11`, `TBD-P5-A`, serta `TBD-P5-B` (`Alt 3B` tetap berstatus `[RECOMMENDATION]` hingga disetujui eksplisit).

---

## Milestone P5.1 & P5.1.1 — Billing Additive Migrations, Eloquent Models & MySQL Verification (30 November – 01 Desember 2026)

### Ringkasan Eksekusi
- **Additive Migrations (Batch `[5]` MySQL `koperasi_ops`):**
  1. `2026_11_30_000001_create_document_number_sequences_table.php` — satu sequence bersama (`sequence_key`, `period`, `current_sequence` default `0`, `UNIQUE(sequence_key, period)`) untuk pola referensi nota `Tla./KSC/{nomor}` dan surat pengantar `TLA/KSC/{nomor}` (bukti `122–125`, `128`, `129`), tanpa menebak atau mengisi counter awal ke `130`.
  2. `2026_11_30_000002_create_invoices_table.php` — `invoice_number` nullable unique, `branch_id` (`FK -> branches.id RESTRICT`), `payment_status` nullable, `total_cooperative_amount` nullable tanpa default `0.00`, `DECIMAL(15,2)`, tanpa unique constraint `(branch_id, period)`.
  3. `2026_11_30_000003_create_invoice_items_table.php` — `invoice_id` (`RESTRICT`), `sale_id` (`FK -> sales.id RESTRICT`), `sale_item_id` (`FK -> sale_items.id RESTRICT`), `active_sale_item_id` nullable unique (`uq_invoice_items_active_sale_item`), `UNIQUE(invoice_id, sale_item_id)`, `cooperative_price`/`subtotal_cooperative_price` nullable tanpa koersi `0.00`, serta index cabang/unit/relasi sumber.
- **Eloquent Models & Relasi:** Membuat `DocumentNumberSequence`, `Invoice`, dan `InvoiceItem` beserta relasi invers pada `Branch`, `WorkUnit`, `Sale`, `SaleItem`, dan `User` tanpa logika bisnis issuance/cancellation/payment maupun perubahan destruktif terhadap Phase 4.
- **Verifikasi MySQL Langsung & Audit `active_sale_item_id` (P5.1.1):**
  - Verifikasi langsung `SHOW CREATE TABLE` dan `information_schema` (`COLUMNS` & `REFERENTIAL_CONSTRAINTS`) di MySQL `koperasi_ops`: seluruh FK, unique constraints, kolom nullable, presisi `decimal(15,2)`, dan index terpasang sesuai desain.
  - Teraudit bahwa `invoice_items.active_sale_item_id` bertipe `bigint(20) unsigned DEFAULT NULL` dengan `UNIQUE KEY uq_invoice_items_active_sale_item` dan **tidak** memiliki FK langsung ke `sale_items.id` (FK referensial dijaga oleh `sale_item_id -> sale_items.id ON DELETE RESTRICT`); untuk P5.2, nilai `active_sale_item_id` wajib dikunci identik `= sale_item_id` (atau `NULL`) oleh domain service/model guard tanpa mengubah migration P5.1 yang sudah berjalan.
- **Pengujian Otomatis:** `InvoiceSchemaTest` (**13 tests, 116 assertions PASS**) dan full suite `php tests/runner.php` (**327 tests, 2.209 assertions PASS**).
- **Tahap Berikutnya:** **P5.2 — Core Billing Domain Services** (setelah konfirmasi keputusan operasional terbuka, dengan aturan **Whole-Bon Billing** tetap dipertahankan).

---

## Milestone P5.2.1, P5.2.2 & P5.2.3 — Core Candidate, Draft, Issuance Services & Lock-on-Issue Finalization (01 Desember 2026)

### Ringkasan Eksekusi
- **P5.2.1 (Candidate & Draft Services):** Mengimplementasikan `InvoiceCandidateQueryService` (predikat strict `'bon'`/`'posted'`/`'unbilled'`, 100% item unbilled, tanpa klaim aktif, aman `ONLY_FULL_GROUP_BY`, pagination + eager load), `InvoiceFinancialCalculator` (BCMath skala 2, melestarikan `NULL` pada `cooperative_price`/`total_cooperative_amount`, tanpa mengarang Fee KOP jasa `TBD-08`), serta `InvoiceDraftService` (Whole-Bon add/remove, single-branch guard, draft tanpa kunci `SaleItem` & `active_sale_item_id = NULL`, tanpa mutasi Bon sumber, proteksi invoice non-draft).
- **P5.2.2 (Issuance & Document Number Services):** Mengimplementasikan `DocumentNumberService` (`Tla./KSC/{nomor}` & `TLA/KSC/{nomor}` berbasis shared sequence `document_number_sequences`, menolak aman jika sequence belum terkonfigurasi tanpa menebak `130` maupun kebijakan reset `TBD-07`), `SaleBillingStatusProjector`, dan `InvoiceIssuanceService` (lock order deterministik `Invoice -> InvoiceItem (ASC) -> Sale (ASC) -> ALL SaleItem (ASC) -> DocumentNumberSequence`, validasi kelengkapan Whole-Bon 100% sebelum mutasi, klaim atomik `active_sale_item_id = sale_item_id`, pembaruan `sale_items` & `sales` ke `'billed'`, rollback penuh bila gagal).
- **P5.2.3 (`TBD-P5-B` DECIDED & MySQL Acceptance):**
  - Menetapkan **`TBD-P5-B` (`Alt 3B — Lock-on-Issue`) menjadi `DECIDED`**: draft tidak memiliki klaim aktif, klaim dibuat atomik saat issuance, unique constraint `active_sale_item_id` menjadi perlindungan anti-double billing, konflik issuance menyebabkan rollback penuh, dan klaim hanya dilepaskan melalui mekanisme cancellation yang nantinya disetujui (`TBD-11`).
  - Memverifikasi langsung pada MySQL `koperasi_ops` (`ONLY_FULL_GROUP_BY` aktif) dengan data terisolasi (clean-up presisi menjaga baseline `users=1, categories=1, units=1, products=1`): candidate pagination/summary, draft tanpa klaim aktif, issuance atomik (`Tla./KSC/1`), penolakan re-issue (`InvalidInvoiceStateException`), two-draft conflict (`Tla./KSC/2` vs ditolak), rollback kegagalan tengah proses, serta **uji race 2 koneksi MySQL independen paralel** (`proc_open`: 1 `ISSUED` `Tla./KSC/3` + 1 `CLAIMED_REJECTED`).
- **Pengujian Otomatis:** Total full regression suite **351 tests, 2.351 assertions PASS 100%** (314 Phase 1–4 + 37 Billing tests).
- **Tahap Berikutnya:** Menunggu review sebelum **P5.3 (HTTP Layer)**; `TBD-07`, `TBD-08`, `TBD-11`, dan `TBD-P5-A` tetap terbuka.

---

## Milestone P5.3, P5.4 & P5.5 — Billing HTTP Boundary, Minimalist UI MVP, Integration Acceptance, MySQL Acceptance & Security Audit (01 Desember 2026)

### Ringkasan Eksekusi
- **P5.3 (Billing HTTP Boundary):** Mengimplementasikan 7 FormRequests (`FilterInvoiceCandidatesRequest`, `FilterInvoicesRequest`, `StoreInvoiceDraftRequest`, `UpdateInvoiceDraftRequest`, `AttachInvoiceSalesRequest`, `DetachInvoiceSaleRequest`, `IssueInvoiceRequest`), 4 Controllers (`InvoiceCandidateController`, `InvoiceController`, `InvoiceSaleController`, `InvoiceIssuanceController`), serta 12 rute `billing.*` terproteksi `auth` di `routes/web.php` tanpa rute `cancel`/`void`/`payment`/`pdf`/`cover-letter`. Menegakkan pelarangan eksplisit `sequence_key` dan `sequence_period` (serta field siklus hidup/kalkulasi/parsial lain) melalui `BaseBillingRequest::PROHIBITED_LIFECYCLE_FIELDS`.
- **P5.4 (Billing MVP UI Minimalis):** Menyusun UI Blade + Tailwind CSS 4 + Vanilla JS (`resources/js/billing/billing-ui.js`, `components/billing/status-badge.blade.php`, `components/billing/currency.blade.php` dengan nilai `NULL` tampil sebagai `—`, `candidates/index.blade.php`, `invoices/index.blade.php`, `invoices/create.blade.php`, `invoices/edit.blade.php`, `invoices/show.blade.php`, `invoices/preview.blade.php`, aktivasi sidebar `Penagihan (Tahap 5)`). Memperbaiki binding atribut `<x-billing.currency :value="..." />` dan nama kolom snapshot `InvoiceItem` (`transaction_date_snapshot`, `selling_price`, `cooperative_price`, `subtotal_selling_price`, `subtotal_cooperative_price`, `subtotal_fee`) agar seluruh nominal & snapshot tampil utuh.
- **P5.5 (End-to-End Acceptance, MySQL Acceptance & Security Audit):**
  - Menambahkan `tests/Feature/Billing/BillingIntegrationAcceptanceTest.php` (alur E2E Whole-Bon + anti-double billing + security audit HTTP/model).
  - Verifikasi langsung pada MySQL `koperasi_ops` dengan data terisolasi (baseline sebelum & sesudah cleanup identik: `users=1, invoices=0, sales=0, doc_seq=0`): `ONLY_FULL_GROUP_BY` aktif, candidate pagination/summary PASS, agregasi status `invoices` PASS, preservasi `total_cooperative_amount = NULL`, rollback gagal sequence, dan **race 2 koneksi MySQL independen paralel** (`ISSUED` `Tla./KSC/1` vs `CLAIMED_REJECTED`).
  - Security audit memverifikasi autentikasi seluruh 12 rute `billing.*`, validasi server-side ketat, proteksi mass assignment & `UNSAFE_OLD_INPUT_FIELDS`, pelarangan kontrol HTTP `sequence_key`/`sequence_period`, penolakan lintas cabang/item parsial/non-posted Bon, immutability invoice `issued`, dan ketiadaan kebocoran data sensitif.
- **Hasil Verifikasi Otomatis Final:** `npm run build` PASS; `php tests/runner.php` **OK (365 tests, 2.753 assertions PASS 100%)** (termasuk **51 tests, 660 assertions** modul Billing); `git diff --check` **0 errors**.
- **Status UAT & Blocker Terbuka:** Blocker `TBD-07` (counter awal & reset sequence), `TBD-08` (Fee KOP layanan jasa & nullable `cooperative_price`), `TBD-11` (kebijakan cancellation/void), dan `TBD-P5-A` tetap terbuka. Pengguna kemudian menyatakan **Phase 5 — Billing MVP COMPLETE & ACCEPTED (UAT sudah oke)**.

---

## Pemeliharaan Master Data (`Hapus Permanen Produk`) & Phase 6 P6.0 Discovery, Technical Design & Final Alignment (01 Desember 2026)

### 1. Fitur Hapus Permanen Produk & Layanan (`/master/products/trash`)
- **Implementasi:** Menambahkan relasi `saleItems()` serta `deletionBlockerReason()` / guard `canBeDeleted()` pada `app/Models/Product.php` (melindungi referensi `stockMutations` maupun `saleItems`), rute `DELETE master/products/{id}/force` (`master.products.force-destroy`) dengan `->whereNumber('id')`, method `ProductController::forceDestroy()` berbasis `DB::transaction` + `onlyTrashed()->lockForUpdate()`, serta tombol **Hapus Permanen** + modal konfirmasi eksplisit di `resources/views/master/products/trash.blade.php` sambil tetap mempertahankan aksi **Pulihkan**.
- **Pengujian:** Menambahkan skenario hapus permanen produk dummy tanpa relasi, blokir transaksi historis (`sale_items` & `stock_mutations`), integritas data historis, dan penolakan bypass trash pada `tests/Feature/Master/ProductTest.php` (`12 tests, 62 assertions PASS`), dengan full regression suite **`369 tests, 2.786 assertions PASS`**.

### 2. Phase 6 — `P6.0` Discovery, Audit Referensi, Technical Design & Penyelarasan Dokumen
- **Audit Dokumen vs Kode & Runtime:** Memverifikasi `PHP 8.2.12`, `Laravel 12.70.2`, belum adanya package PDF di `composer.json`, ketersediaan modul `dom/mbstring/xml/zlib/bcmath`, serta belum aktifnya ekstensi `gd` pada `php -m` (berdampak pada pemrosesan gambar raster seperti logo/cap pada DomPDF, sementara PDF teks & tabel HTML/CSS dasar tidak memerlukan rasterisasi gambar).
- **Inspeksi Referensi Stakeholder:** Mengaudit langsung 6 foto Nota Tagihan (`122, 123, 124, 125, 127, 129`), 1 foto Surat Pengantar (`TLA/KSC/ 128`), serta 3 PDF Kartu Persediaan. Menemukan ketiadaan tabel/kolom persisten untuk Surat Pengantar (untuk cetak ulang idempoten) dan mencatat variasi `(file kop)` vs eksternal, perbedaan tabel ATK vs Air Minum, serta seluruh parameter privat (`TBD-17`, `TBD-18`, kop surat) yang dilarang di-hardcode.
- **Penyelarasan Penamaan Dokumen P6.0:** Menyatukan nama dokumen discovery menjadi `docs/phase6-document-generator-discovery.md` (selaras konvensi proyek dan penamaan fase `Document Generator`) beserta rancangan `docs/phase6-document-generator-technical-design.md`, lalu menyinkronkan `CURRENT_STATE.md`, `NEXT_TASK.md`, `ROADMAP.md`, `SESSION_HISTORY.md`, dan `README.md` dengan mempertahankan Phase 5 **`COMPLETE & ACCEPTED`** dan menegaskan **P6.1 belum dimulai**.

---

## Milestone P6.1 — PDF Nota Tagihan: Core Implementation (01 Desember 2026)

### Ringkasan Eksekusi
- **Library PDF & Verifikasi Runtime:** Memasang `barryvdh/laravel-dompdf` (`v3.1.2`, mengunci `dompdf/dompdf v3.1.6`) yang kompatibel dengan `PHP 8.2.12` dan `Laravel 12.70.2`. Template disusun dari HTML/CSS/teks & tabel murni tanpa gambar raster sehingga tidak membutuhkan aktivasi `ext-gd`.
- **Implementasi Kode P6.1 (Tanpa Migration Baru / Tanpa Ubah Kontrak Phase 5):**
  - `app/Services/Documents/IndonesianTerbilangFormatter.php` — konversi Rupiah & terbilang Bahasa Indonesia berbasis string/BCMath tanpa `float`.
  - `app/Services/Documents/InvoicePdfDataBuilder.php` — validasi khusus status `issued` (menolak `draft`/`cancelled`), pembacaan snapshot murni dari `invoices` & `invoice_items` (`getRawOriginal()`), pelestarian `NULL` menjadi `—`, dan preservasi unit kerja per item.
  - `app/Http/Controllers/Billing/InvoicePdfController.php` & rute `GET billing/invoices/{invoice}/pdf` (`billing.invoices.pdf`, middleware `auth`).
  - `resources/views/billing/invoices/pdf.blade.php` — 1 template standar Nota Tagihan **A4 Landscape** mengikuti 6 baseline stakeholder (`122, 123, 124, 125, 127, 129`) dengan header 2 tingkat (`Harga BNI Satuan/Jumlah`, `Harga Koperasi Satuan/Jumlah`, `Fee KOP Jumlah`, `Keterangan Unit Kerja`), baris `TOTAL BNI`/`TOTAL KOPERASI`/`TOTAL FEE KOP`, serta ruang tanda tangan kosong `Tulungagung, ...` / `KOPERASI PEGAWAI SWADHARMA BNI`.
  - `resources/views/billing/invoices/show.blade.php` — tombol `Cetak PDF Nota Tagihan` & `Unduh PDF` khusus untuk status `issued`.
- **Pengujian & Pemeriksaan Visual:** `IndonesianTerbilangFormatterTest`, `InvoicePdfTest`, `BillingRoutesTest` (`10 tests, 248 assertions PASS`), full regression suite **`377 tests, 2.859 assertions PASS`**, plus inspeksi visual PDF hasil DomPDF (`1 halaman` & `5 halaman / 35 item`) mengonfirmasi header tabel berulang, posisi total & pengesahan bersih tanpa tumpang tindih.
- **Future Scope Tetap Ditunda:** Surat Pengantar PDF (`128`), variasi nota eksternal BNI, Kartu Persediaan PDF, arsip/versioning PDF, rekening/pejabat (`TBD-17/18`), serta seluruh `TBD` eksisting & baru. **Berhenti setelah P6.1 menunggu evaluasi.**

---

## Cross-Phase UI/UX Consistency & Operational Polish Audit (`UIX.0` — Read-Only, 01 Desember 2026)

### Ringkasan Eksekusi
- **Cakupan Audit:** Melakukan inspeksi menyeluruh *read-only* terhadap **94 route** (`php artisan route:list --except-vendor`), **52 file Blade**, **8 file JavaScript**, serta konsistensi navigasi, bahasa, ketersediaan aksi prasyarat, dan mode cetak di seluruh modul Phase 1–6.
- **Temuan Utama yang Diverifikasi:**
  1. `resources/views/inventory/adjustment/create.blade.php:29-32` menampilkan sintaks LaTeX mentah (`$\Delta = ...$`) dan `No-Op`.
  2. `resources/views/dashboard.blade.php` & fallback navbar `layouts/app.blade.php:244` masih menampilkan kondisi Phase 1/2 (`Tahap 2: Master Data`, `Tahap 3 Menunggu`, `— mutasi stok`, `Peta Tahapan` berhenti di Tahap 3).
  3. Penanda `Tahap 1`–`Tahap 6` antar `guest.blade.php`, `app.blade.php` (termasuk `Laporan PDF (Tahap 6)` nonaktif padahal `billing.invoices.pdf` aktif), dan `dashboard.blade.php` saling bertentangan; submenu Persediaan belum memuat `Barang Keluar` & `Opname Fisik`, dan submenu `Daftar Invoice` belum menyorot `billing.invoices.edit`.
  4. Tombol aksi pada Persediaan (`in`, `out`, `adjustment`) serta Penagihan (`candidates/index`, `invoices/create`, `invoices/show` saat `!$sequenceReady` / 0 item) tetap aktif tanpa guard/panduan prasyarat; empty state di Master Data & Penagihan belum konsisten menyertakan CTA.
  5. Jargon teknis/Inggris (`pure transaction ledger`, `contra-entry reversal`, `transaction_at ASC, id ASC`, `BigInt minor units`, `SaleItem`, `snapshot`, `Draft/Posted/Cancelled/Unbilled/Billed`) tersebar di view dan badge status; `appSidebar` & header di `layouts/app.blade.php` belum memakai `print:hidden` saat `preview.blade.php` memanggil `window.print()`, dan `resources/views/errors/` belum tersedia.
- **Deliverable & Langkah Lanjut:** Menyusun laporan lengkap, standar desain konsisten, matriks temuan (`F-01` s/d `F-11`), dan rencana bertahap **`UIX.1`–`UIX.6`** di `docs/ui-ux-audit.md` tanpa mengubah kode aplikasi atau database. **Berhenti menunggu evaluasi pengguna sebelum memulai `UIX.1`.**

---

## Decision Update `TBD-07` — Manual Document Numbering with Annual Uniqueness (02 Desember 2026 — Dokumentasi & Impact Analysis)

### Ringkasan Keputusan & Audit
- **Keputusan Bisnis Final (`TBD-07` `DECIDED`):** Format baku `TLA/KSC/001`–`TLA/KSC/999` (prefix `TLA/KSC/`, 3 digit diisi manual oleh Bendahara, boleh melompat), periode **Januari–Desember** per tahun dokumen, Nota Tagihan dan Surat Pengantar berbagi satu kelompok penomoran tahunan (unik lintas jenis dokumen dalam tahun yang sama), immutable setelah terbit, serta reset mulai `001` di tahun berikutnya.
- **Audit Dampak Implementasi (`Phase 5` & `P6.1`):**
  - Teridentifikasi bahwa constraint `UNIQUE(invoice_number)` global pada `2026_11_30_000002_create_invoices_table.php` akan menolak pengulangan `TLA/KSC/001` di tahun berikutnya, dan tabel `document_number_sequences` P5.1 tidak dapat melacak nomor lompat maupun mencegah tabrakan lintas `invoices` dan `invoice_cover_letters`.
  - Dirancang penyesuaian **additive non-destruktif** (`document_number_registries` + `invoices.document_year` + `UNIQUE(document_year, invoice_number)`) tanpa mengubah migrasi lama yang sudah `Ran` maupun data historis.
  - Terkonfirmasi `P6.1` (`InvoicePdfDataBuilder` & `pdf.blade.php`) kompatibel penuh terhadap format baru `TLA/KSC/001`–`999`.
- **Deliverable & Langkah Lanjut:** Menetapkan `TBD-07 = DECIDED` pada `BUSINESS_RULES.md`, `TECHNICAL_DECISIONS.md` (`TEC-27`), `OPEN_ISSUES.md` (`ISSUE-10`), `phase5-billing-*`, `phase6-document-generator-*`, `CURRENT_STATE.md`, `NEXT_TASK.md`, `ROADMAP.md`, `README.md`, serta menyusun laporan analisis dampak lengkap di `docs/tbd-07-impact-analysis.md`. **Berhenti tanpa mengubah kode atau database, menunggu evaluasi pengguna.**

---

## Implementasi `TBD-07` — Manual Document Numbering with Annual Uniqueness (02 Desember 2026)

### Ringkasan Eksekusi
- **Audit Database `koperasi_ops` (Read-Only):** Memverifikasi `16` migrasi Ran, `1` baris `invoices` (`id=11`, `draft`, `invoice_number=NULL`), `0` baris `document_number_sequences`, dan `invoices_invoice_number_unique` global; konfirmasi ketiadaan bukti nomor `126` di `docs/references/`.
- **Migration Additive & Model:** Menambahkan `2026_12_02_000001_create_document_number_registries_table.php` (`UNIQUE(document_year, sequence_number)`, `UNIQUE(document_year, formatted_number)`, `UNIQUE(document_type, invoice_id)`) dan `2026_12_02_000002_update_invoices_for_annual_document_numbering.php` (kolom `invoices.document_year`, penggantian unique global menjadi `uq_invoices_year_number`, backfill non-destruktif invoice historis DB + referensi arsip 2026 `122–125, 127–129` tanpa `126` dan tanpa membuat Invoice/Surat palsu), `app/Models/DocumentNumberRegistry.php`, serta guard `document_year` & immutabilitas `Invoice`.
- **Service, HTTP & UI Manual Numbering:** Menambahkan `DuplicateDocumentNumberException`, mengimplementasikan `DocumentNumberService::claimManualNumber()` (`TLA/KSC/001`–`999`, boleh melompat, reset tahunan Jan–Des berdasarkan `invoice_date`, operasional 2027 mulai `001`, tidak menaikkan `document_number_sequences`), mengintegrasikan ke `InvoiceIssuanceService` di bawah lock atomik `Invoice -> InvoiceItem -> Sale -> SaleItem -> Registry`, memperbarui `IssueInvoiceRequest`, `BaseBillingRequest`, `BaseBillingController`, `InvoiceIssuanceController`, `InvoiceController::show()`, serta modal terbit manual di `show.blade.php` + `billing-ui.js`. Memastikan `P6.1` (`InvoicePdfDataBuilder` & `pdf.blade.php`) tetap membaca nomor tersimpan tanpa mutasi registry.
- **Verifikasi Menyeluruh:**
  - `npm run build` PASS (`public/build/assets/app-CBUxUzKZ.js`, `app-DRK047Dd.css`).
  - SQLite PHPUnit full regression: **`OK (384 tests, 3032 assertions)`**.
  - MySQL terisolasi (`koperasi_ops_tbd07_uat`, `ONLY_FULL_GROUP_BY` aktif): 18 migrasi PASS, backfill 2026 PASS, reset tahunan `2026/2027/2028` (`001`) PASS, keunikan lintas `invoice` vs `cover_letter` PASS, **uji race 2 koneksi paralel (`005` tahun 2027)** (`1 ISSUED` vs `1 DUPLICATE_REJECTED`, rollback penuh) PASS; verifikasi DB operasional `koperasi_ops` tetap **100% utuh** (`16` migrations, `1` draft invoice, `0` numbered invoice).
- **Status Akhir:** **`TBD-07` Selesai (`DECIDED & IMPLEMENTED`)**. Phase 5 tetap `COMPLETE & ACCEPTED` (+ enhancement `TBD-07`); `P6.1` tetap menunggu evaluasi pengguna. Berhenti sebelum `UIX.1` / `P6.2`.
