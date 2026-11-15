# ROADMAP — Peta Jalan Pengembangan KoperasiOps

> **Status Dokumen:** Master Implementation Roadmap (Struktur Resmi 10 Fase)  
> **Terakhir Diperbarui:** 15 November 2026  
> **Aturan Penguncian Scope:** Dilarang menambah modul di luar kesepakatan (seperti Simpan Pinjam) dan dilarang melompat ke fase berikutnya sebelum fase saat ini selesai, diuji, dan disetujui pengguna.

---

## 1. Ikhtisar Status 10 Fase Pengembangan

```
Phase 0: Discovery ─────────────────────────────► [COMPLETED / BASELINE DRAFT]
Phase 1: System Foundation ─────────────────────► [IN PROGRESS] (Fase Aktif Saat Ini)
Phase 2: Master Data ───────────────────────────► [NOT STARTED]
Phase 3: Inventory ─────────────────────────────► [NOT STARTED]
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
- **Deliverables:**
  - [x] Pengumpulan dokumen referensi stakeholder di `docs/references/` (kartu persediaan, nota tagihan, surat tagihan fotocopy).
  - [x] Dokumen PRD Baseline (`docs/PRD_KoperasiOps (1).md`).
  - [x] Sistem Knowledge Base & Context Engineering di `docs/agent-context/`.
- **Status:** **COMPLETED / BASELINE DRAFT**
- **Exit Criteria Terpenuhi:** Konteks operasional terpetakan dan bukti stakeholder terdokumentasi.

---

### Phase 1: System Foundation (FASE AKTIF SAAT INI)
- **Tujuan:** Menyiapkan lingkungan runtime backend, basis data lokal MySQL, autentikasi bendahara, dan layout dasar aplikasi.
- **Sub-Tahapan:**
  - *Sub-tahap 1.1 (Sedang Berjalan):* Audit teknis lingkungan (PHP 8.2 vs 8.4), investigasi status Git, analisis runner PHPUnit, dan pembuatan Context Engineering.
  - *Sub-tahap 1.2 (Menunggu Keputusan Pengguna):* Resolusi status Git repository (persetujuan `git init`) dan penataan konfigurasi CLI PHP terminal.
  - *Sub-tahap 1.3 (Menunggu Review):* Evaluasi dry-run kompatibilitas paket Laravel 13 & Livewire 4, serta review *Implementation Plan* migrasi.
  - *Sub-tahap 1.4:* Setup database MySQL lokal dan file konfigurasi aplikasi.
  - *Sub-tahap 1.5:* Setup autentikasi bendahara (single role session auth) dan shell layout dashboard.
- **Deliverables:**
  - Environment terverifikasi stabil dengan dependensi terpasang rapi.
  - Halaman login dan dashboard dasar bendahara dapat diakses lokal.
  - Test suite dasar terverifikasi lulus.
- **Status:** **IN PROGRESS (Sub-tahap 1.1 / 1.2)**
- **Ketergantungan:** Keputusan pengguna mengenai inisialisasi Git dan review rencana migrasi Laravel 13.
- **Exit Criteria:** Dashboard bendahara berhasil login lokal dan seluruh dependensi framework berjalan stabil.

---

### Phase 2: Master Data
- **Tujuan:** Membangun pengelolaan data referensi dasar yang dibutuhkan untuk seluruh transaksi operasional koperasi.
- **Deliverables:**
  - Model, migrasi, dan antarmuka CRUD Kategori Produk.
  - Model, migrasi, dan antarmuka CRUD Satuan Barang.
  - Model, migrasi, dan antarmuka CRUD Produk (membedakan jenis barang fisik vs layanan jasa seperti fotocopy).
  - Model, migrasi, dan antarmuka CRUD Cabang / Kantor (misal: BNI KCU Tulungagung).
  - Model, migrasi, dan antarmuka CRUD Unit Kerja (misal: Frontliner, PMC 1, PMC 2).
  - Seeding data awal dengan data demo aman (non-sensitif).
- **Status:** **NOT STARTED**
- **Ketergantungan:** Phase 1 selesai, diuji, dan disetujui.
- **Exit Criteria:** Seluruh entitas master data dapat dibuat, diedit, divalidasi, dan siap dijadikan relasi pada transaksi persediaan dan bon.

---

### Phase 3: Inventory (Pengelolaan Persediaan & Mutasi Stok)
- **Tujuan:** Membangun pencatatan mutasi fisik barang persediaan dengan prinsip ledger, saldo awal, dan pencegahan stok minus.
- **Deliverables:**
  - Skema tabel `stock_mutations` dan pencatatan Saldo Awal.
  - Alur input Barang Masuk (Pembelian / Kulakan).
  - Alur input Barang Keluar non-tagihan (Pemberian, Pemakaian Sendiri).
  - Alur input Penyesuaian Stok (Stock Opname).
  - Tampilan Kartu Persediaan web dengan running balance dinamis.
  - Validasi penolakan stok negatif.
- **Status:** **NOT STARTED**
- **Ketergantungan:** Phase 2 selesai dan disetujui.
- **Exit Criteria:** Saldo akhir kartu persediaan web selalu cocok dengan kalkulasi ledger mutasi untuk seluruh skenario pengujian.

---

### Phase 4: Sales & Bon (Bon Pemakaian & Penjualan Unit)
- **Tujuan:** Mengelola pencatatan transaksi barang/jasa per unit kerja BNI dengan snapshot harga dan integrasi stok otomatis.
- **Deliverables:**
  - Skema tabel `bons` dan `bon_items`.
  - Dukungan item fisik (memotong stok saat posted) dan item jasa (tidak memotong stok).
  - Snapshot Harga Penagihan BNI, Harga Koperasi, dan Fee KOP pada baris item bon.
  - Status transaksi bon (`draft`, `posted`, `invoiced`, `cancelled`).
  - Integrasi transaksi atomik (`DB::transaction`) ke ledger persediaan.
- **Status:** **NOT STARTED**
- **Ketergantungan:** Phase 3 selesai dan disetujui.
- **Exit Criteria:** Bon posted memotong stok barang fisik tanpa menyentuh stok item jasa, dan harga transaksi terkunci permanen.

---

### Phase 5: Billing (Penyusunan Tagihan Bulanan)
- **Tujuan:** Mengompilasi bon-bon yang dapat ditagihkan (billable) menjadi satu nota tagihan resmi per kantor/cabang dan periode.
- **Deliverables:**
  - Skema tabel `invoices` dan relasi ke item bon.
  - Antarmuka pemilihan bon yang belum ditagihkan berdasarkan rentang tanggal dan cabang.
  - Perhitungan otomatis Total Harga BNI, Total Harga Koperasi, dan Total Fee KOP.
  - Mekanisme anti-duplikasi (mencegah item bon yang sama ditagihkan ke lebih dari satu invoice).
  - Penguncian status invoice resmi (penerbitan nomor invoice dan tanggal terbit).
- **Status:** **NOT STARTED**
- **Ketergantungan:** Phase 4 selesai dan disetujui.
- **Exit Criteria:** Total tagihan sesuai formula, dan sistem menolak penarikan item bon yang sudah pernah ditagihkan.

---

### Phase 6: Document Generator (Penerbitan Dokumen Resmi PDF)
- **Tujuan:** Menghasilkan dokumen cetak resmi dalam format PDF dengan tata letak presisi sesuai bukti dokumen stakeholder.
- **Deliverables:**
  - Template dan generator PDF Nota Tagihan (lengkap dengan rincian unit dan dua kelompok harga).
  - Template dan generator PDF Surat Pengantar Tagihan resmi ke pimpinan cabang BNI.
  - Template dan generator PDF Kartu Persediaan per produk.
  - Fitur pratinjau (preview) dan unduh dokumen.
- **Status:** **NOT STARTED**
- **Ketergantungan:** Phase 5 selesai dan disetujui.
- **Exit Criteria:** File PDF dapat diunduh, dibuka, dicetak rapi, dan seluruh angka total cocok dengan data sistem.

---

### Phase 7: Payment (Pencatatan Pembayaran & Pelunasan)
- **Tujuan:** Mencatat penerimaan pelunasan tagihan dari BNI, nomor referensi/nota kredit, dan rekonsiliasi status tagihan.
- **Deliverables:**
  - Skema tabel `payments` (tanggal pelunasan, nominal, nomor bukti pembukuan / nota kredit bank).
  - Pembaruan status invoice (`unpaid`, `paid`, `cancelled`).
  - Rekapitulasi status pembayaran per cabang dan periode.
- **Status:** **NOT STARTED**
- **Ketergantungan:** Phase 6 selesai dan disetujui.
- **Exit Criteria:** Pencatatan bukti bayar berhasil mengubah status tagihan dan tercatat pada histori keuangan.

---

### Phase 8: Draft & History (Penyimpanan Progres & Histori)
- **Tujuan:** Memberikan rasa aman bagi bendahara dengan mekanisme autosave draft formulir serta riwayat penelusuran audit.
- **Deliverables:**
  - Fitur autosave dan penyimpanan draft form transaksi (bon dan invoice).
  - Kemampuan membuka kembali draft yang belum selesai setelah login ulang.
  - Log audit aktivitas (riwayat perubahan status dokumen penting).
  - Perlindungan soft-delete untuk mencegah terhapusnya transaksi historis.
- **Status:** **NOT STARTED**
- **Ketergantungan:** Phase 7 selesai dan disetujui.
- **Exit Criteria:** Pengguna dapat meninggalkan form di tengah pengisian dan melanjutkannya kembali tanpa kehilangan data.

---

### Phase 9: Testing & QA (Pengujian Menyeluruh & Verifikasi Akhir)
- **Tujuan:** Menjamin keandalan fungsional, integritas data, dan kesiapan rilis operasional.
- **Deliverables:**
  - Test suite otomatis (Unit & Feature Test) mencakup seluruh modul inti.
  - Pengujian end-to-end skenario penuh: Barang Masuk -> Kartu Stok -> Input Bon -> Rekap Tagihan -> Terbit PDF -> Catat Pelunasan.
  - Validasi ketahanan data (uji regresi, proteksi stok minus, dan verifikasi konsistensi saldo).
  - Panduan operasional singkat untuk bendahara.
- **Status:** **NOT STARTED**
- **Ketergantungan:** Phase 8 selesai dan disetujui.
- **Exit Criteria:** Seluruh test suite lulus 100% dan alur operasional terverifikasi bebas error kritis.
