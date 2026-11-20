# ROADMAP — Peta Jalan Pengembangan KoperasiOps

> **Status Dokumen:** Master Implementation Roadmap (Struktur Resmi 10 Fase)  
> **Terakhir Diperbarui:** 19 November 2026 (Phase 3 Milestone 3.2 Selesai)
> **Aturan Penguncian Scope:** Dilarang menambah modul di luar kesepakatan (seperti Simpan Pinjam) dan dilarang melompat ke fase berikutnya sebelum fase saat ini selesai, diuji, dan disetujui pengguna.

---

## 1. Ikhtisar Status 10 Fase Pengembangan

```
Phase 0: Discovery ─────────────────────────────► [COMPLETED / BASELINE DRAFT]
Phase 1: System Foundation ─────────────────────► [COMPLETED / VERIFIED]
Phase 2: Master Data ───────────────────────────► [COMPLETED / COMMITTED a49f2f7]
Phase 3: Inventory ─────────────────────────────► [IN PROGRESS / MILESTONE 3.2 DONE]
Phase 4: Sales & Bon ───────────────────────────► [NOT STARTED]
Phase 5: Billing ───────────────────────────────► [NOT STARTED]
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
- **Status:** **NOT STARTED**

---

### Phase 5: Billing (Penyusunan Tagihan Bulanan)
- **Tujuan:** Mengompilasi bon-bon yang dapat ditagihkan (billable) menjadi satu nota tagihan resmi per kantor/cabang dan periode.
- **Status:** **NOT STARTED**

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
