# ROADMAP — Peta Jalan Pengembangan KoperasiOps

> **Status Dokumen:** Master Implementation Roadmap (Struktur Resmi 10 Fase)  
> **Terakhir Diperbarui:** 17 November 2026 (Tahap 2 Selesai)
> **Aturan Penguncian Scope:** Dilarang menambah modul di luar kesepakatan (seperti Simpan Pinjam) dan dilarang melompat ke fase berikutnya sebelum fase saat ini selesai, diuji, dan disetujui pengguna.

---

## 1. Ikhtisar Status 10 Fase Pengembangan

```
Phase 0: Discovery ─────────────────────────────► [COMPLETED / BASELINE DRAFT]
Phase 1: System Foundation ─────────────────────► [COMPLETED / VERIFIED]
Phase 2: Master Data ───────────────────────────► [COMPLETED / READY FOR REVIEW]
Phase 3: Inventory ─────────────────────────────► [NEXT IN LINE / WAITING REVIEW]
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

### Phase 2: Master Data (STATUS: SELESAI / READY FOR REVIEW)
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
- **Exit Criteria:** Terpenuhi 100%. Siap digunakan sebagai relasi transaksi persediaan dan bon.

---

### Phase 3: Inventory (FASE BERIKUTNYA)
- **Tujuan:** Membangun pencatatan mutasi fisik barang persediaan dengan prinsip ledger, saldo awal, dan pencegahan stok minus.
- **Deliverables Rencana:**
  - Tabel `stock_mutations` (mutasi persediaan terperinci).
  - Transaksi barang masuk (pembelian/penerimaan) & barang keluar mandiri.
  - Kartu persediaan per produk berbasis running balance ledger.
  - Pencegahan mutasi fisik untuk produk berjenis layanan jasa (`service`).
- **Status:** **NEXT IN LINE (Menunggu Review & Persetujuan Pengguna)**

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
