# ROADMAP — Peta Jalan Pengembangan KoperasiOps

> **Status Dokumen:** Master Implementation Roadmap (Struktur Resmi 10 Fase)  
> **Terakhir Diperbarui:** 15 November 2026 (Tahap 1 Selesai)  
> **Aturan Penguncian Scope:** Dilarang menambah modul di luar kesepakatan (seperti Simpan Pinjam) dan dilarang melompat ke fase berikutnya sebelum fase saat ini selesai, diuji, dan disetujui pengguna.

---

## 1. Ikhtisar Status 10 Fase Pengembangan

```
Phase 0: Discovery ─────────────────────────────► [COMPLETED / BASELINE DRAFT]
Phase 1: System Foundation ─────────────────────► [COMPLETED / READY FOR REVIEW]
Phase 2: Master Data ───────────────────────────► [NEXT IN LINE / WAITING REVIEW]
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
- **Status:** **COMPLETED / BASELINE DRAFT**

---

### Phase 1: System Foundation (STATUS: SELESAI / READY FOR REVIEW)
- **Tujuan:** Menyiapkan lingkungan runtime backend, basis data lokal MySQL, autentikasi bendahara, dan layout dasar aplikasi.
- **Hasil yang Dicapai (Deliverables Terpenuhi):**
  - [x] Environment PHP 8.2.12 XAMPP & Laravel 12.70.2 stabil.
  - [x] Repositori terhubung ke GitHub `dimasarya25-ub/KoperasiOps`.
  - [x] Basis data MySQL `koperasi_ops` dengan migrasi dasar berstatus `Ran`.
  - [x] Autentikasi sesi bendahara tunggal (`AuthController`, proteksi route, logout).
  - [x] Layout responsif (`layouts/app.blade.php`, `layouts/guest.blade.php`, sidebar, navbar).
  - [x] Dashboard operasional awal dengan kartu metrik placeholder.
  - [x] Build asset frontend Tailwind CSS 4 via Vite selesai.
  - [x] Test suite otomatis (10 test, 29 assertions) lulus 100%.
- **Exit Criteria:** Dashboard bendahara berhasil diakses, seluruh rute internal terlindungi, dan pengujian otomatis lulus 100%.

---

### Phase 2: Master Data (FASE BERIKUTNYA)
- **Tujuan:** Membangun pengelolaan data referensi dasar yang dibutuhkan untuk seluruh transaksi operasional koperasi.
- **Deliverables Rencana:**
  - Model, migrasi, dan antarmuka CRUD Kategori Produk.
  - Model, migrasi, dan antarmuka CRUD Satuan Barang.
  - Model, migrasi, dan antarmuka CRUD Produk (membedakan jenis barang fisik vs layanan jasa seperti fotocopy).
  - Model, migrasi, dan antarmuka CRUD Cabang / Kantor (misal: BNI KCU Tulungagung).
  - Model, migrasi, dan antarmuka CRUD Unit Kerja (misal: Frontliner, PMC 1, PMC 2).
  - Seeding data awal dengan data demo aman (non-sensitif).
- **Status:** **NEXT IN LINE (Menunggu Review & Persetujuan Pengguna)**
- **Ketergantungan:** Phase 1 disetujui pengguna.
- **Exit Criteria:** Seluruh entitas master data dapat dibuat, diedit, divalidasi, dan siap dijadikan relasi pada transaksi persediaan dan bon.

---

### Phase 3: Inventory (Pengelolaan Persediaan & Mutasi Stok)
- **Tujuan:** Membangun pencatatan mutasi fisik barang persediaan dengan prinsip ledger, saldo awal, dan pencegahan stok minus.
- **Status:** **NOT STARTED**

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
- **Tujuan:** Menjamin keandalan fungsional, integritas data, dan kesiapan rilis operasional.
- **Status:** **NOT STARTED**
