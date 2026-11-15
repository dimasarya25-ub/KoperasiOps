# TECHNICAL DECISIONS — Matriks Keputusan & Usulan Teknis KoperasiOps

> **Status Dokumen:** Master Technical Registry (Audit Koreksi)  
> **Terakhir Diperbarui:** 15 November 2026  
> **Prinsip Kejujuran Teknis:** Dokumen ini membedakan secara tegas antara:
> - **DECIDED:** Keputusan yang telah disetujui secara eksplisit oleh pengguna.
> - **PROPOSED:** Usulan arsitektur teknis atau rekomendasi PRD yang masih menunggu review/persetujuan implementasi pengguna.
> - **ASSUMPTION:** Asumsi teknis atau interpretasi logis yang belum divalidasi.
> - **TBD:** Hal yang masih menunggu keputusan atau data tambahan.

---

## 1. Matriks Keputusan & Usulan Teknis

| ID | Komponen / Area | Status | Ringkasan Kebijakan | Terpasang Saat Ini | Butuh Persetujuan Pengguna? |
|---|---|---|---|---|---|
| **TEC-01** | Runtime PHP | **DECIDED (Target)** | Mengadopsi PHP 8.4 sebagai runtime standar | Tersedia di WinGet 8.4.27; CLI default masih 8.2 | Ya (untuk penyesuaian PATH atau pemanggilan biner) |
| **TEC-02** | Framework Backend | **DECIDED (Target)** | Menargetkan Laravel 13 | Belum (Aktual: Laravel 12.70.2) | **YA** (Wajib persetujuan Implementation Plan) |
| **TEC-03** | Basis Data Relasional | **DECIDED (Target)** | Menggunakan MySQL / MariaDB lokal | Belum dikonfigurasi di `.env` | Ya (kredensial & pembuatan database) |
| **TEC-04** | UI Reactivity | **DECIDED (Target)** | Menargetkan Livewire 4 | Belum terpasang di `composer.json` | Ya (evaluasi kestabilan rilis & fallback Livewire 3) |
| **TEC-05** | UI Styling | **DECIDED** | Menggunakan Tailwind CSS 4 (`@tailwindcss/vite`) | Tertera di `package.json` | Tidak (`node_modules` tinggal diinstall) |
| **TEC-06** | Template Engine | **DECIDED** | Menggunakan Blade Template bawaan Laravel | Ya (Bawaan Laravel) | Tidak |
| **TEC-07** | Version Control | **DECIDED (Target)** | Git Workflow dengan commit terstruktur | Folder `.git` belum ada di repo aktif | **YA** (Persetujuan inisialisasi `git init`) |
| **TEC-08** | Autentikasi Pengguna | **DECIDED** | Laravel Session Auth single role (Bendahara) | Model User default Laravel ada | Tidak (sesuai kesepakatan scope MVP) |
| **TEC-09** | Testing Framework | **DECIDED** | PHPUnit 11 untuk Unit & Feature testing | Terpasang di vendor | Tidak (perlu solusi runner di sandbox) |
| **TEC-10** | Format Output Dokumen | **DECIDED** | PDF sebagai format utama siap cetak | Belum ada library terpasang | Ya (pemilihan library PDF) |
| **TEC-11** | Pola Arsitektur Logika | **PROPOSED** | Memisahkan transaksi ke Dedicated Action Classes | Belum diimplementasikan | **YA** (Rekomendasi PRD, menunggu approval) |
| **TEC-12** | Integritas Stok Ledger | **PROPOSED** | Kartu stok dihitung dari ledger `stock_mutations` | Belum diimplementasikan | **YA** (Rekomendasi PRD, menunggu approval) |
| **TEC-13** | Snapshot Harga | **PROPOSED** | Mengunci harga BNI, harga KOP, dan fee di detail transaksi | Belum diimplementasikan | **YA** (Rekomendasi PRD, menunggu approval) |
| **TEC-14** | Strategi Transaksi DB | **PROPOSED** | Membungkus mutasi & pembuatan invoice dalam `DB::transaction` | Belum diimplementasikan | **YA** (Rekomendasi teknis, menunggu approval) |

---

## 2. Rincian Status & Analisis Teknis

### TEC-01: Runtime PHP 8.4
- **Status:** `DECIDED (Target)`.
- **Rasional:** Menyiapkan fondasi modern untuk siklus hidup aplikasi dan persiapan framework Laravel generasi terbaru.
- **Kondisi Aktual:** `PHP 8.4.27` terpasang di WinGet (`C:\Users\hp victus\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4...`). Namun, CLI default terminal membaca `PHP 8.2.12` (`C:\xampp\php\php.exe`).
- **Kebutuhan Persetujuan:** Pengguna perlu memutuskan apakah PATH environment diubah atau agen menggunakan pemanggilan biner eksplisit.

---

### TEC-02: Target Framework Laravel 13 vs Baseline Laravel 12
- **Status:** `DECIDED (Target)`.
- **Rasional:** Target pengembangan adalah Laravel 13, namun repository saat ini berjalan di atas baseline stabil Laravel 12.70.2.
- **Konsekuensi:** Dilarang keras menjalankan perintah update/migrasi sebelum *Implementation Plan* terperinci disusun, diuji secara dry-run, dan disetujui secara tertulis oleh pengguna.
- **Kebutuhan Persetujuan:** **MUTLAK YA.**

---

### TEC-03: Basis Data Relasional MySQL
- **Status:** `DECIDED (Target)`.
- **Rasional:** Kebutuhan integritas relasi antar-tabel persediaan, bon, tagihan, dan bukti bayar.
- **Kondisi Aktual:** Belum dikonfigurasi di file environment aplikasi.
- **Kebutuhan Persetujuan:** Pengguna perlu menyetujui konfigurasi koneksi database lokal saat Phase 1 melangkah ke setup basis data.

---

### TEC-04: UI Reactivity dengan Livewire 4
- **Status:** `DECIDED (Target)`.
- **Rasional:** Menyediakan pengalaman formulir reaktif (penambahan item bon dinamis, perhitungan otomatis fee KOP, autosave draft) tanpa overhead SPA terpisah.
- **Catatan Teknis:** Livewire 4 saat ini masih dalam fase pengembangan/tinjauan rilis oleh tim Livewire. Jika belum berstatus rilis stabil publik di Packagist, agen wajib mengusulkan opsi Livewire 3 sebagai alternatif stabil kepada pengguna.
- **Kebutuhan Persetujuan:** Ya (untuk evaluasi paket dan persetujuan rilis).

---

### TEC-05 & TEC-06: Tailwind CSS 4 & Blade
- **Status:** `DECIDED`.
- **Rasional:** Stack standar frontend modern Laravel yang ringan, terintegrasi via `@tailwindcss/vite` tanpa build configuration yang rumit.
- **Kondisi Aktual:** Tertera di `package.json`. Belum dibangun karena folder `node_modules` belum diinstall.
- **Kebutuhan Persetujuan:** Tidak.

---

### TEC-07: Version Control & Git Workflow
- **Status:** `DECIDED (Target)`.
- **Rasional:** Version control esensial untuk tracking perubahan kode per fase.
- **Kondisi Aktual:** Folder `.git` tidak ditemukan di repository aktif `C:\Projects\Projek-akhir`.
- **Kebutuhan Persetujuan:** **MUTLAK YA.** Agen dilarang menjalankan `git init` tanpa izin eksplisit pengguna.

---

### TEC-08: Autentikasi Bendahara (Single Role)
- **Status:** `DECIDED`.
- **Rasional:** Sesuai PRD MVP, pengguna sistem hanya satu aktor operasional (Bendahara). Tidak memerlukan RBAC multi-role yang rumit pada tahap awal.
- **Kebutuhan Persetujuan:** Sudah disepakati.

---

### TEC-09: Testing Framework PHPUnit 11
- **Status:** `DECIDED`.
- **Rasional:** Framework pengujian standar bawaan Laravel 12 (`"phpunit/phpunit": "^11.5.50"`).
- **Kondisi Aktual:** Vendor file lengkap. Terkendala pemeriksaan `is_readable()` PHP Windows di lingkungan restricted sandbox.
- **Kebutuhan Persetujuan:** Tidak.

---

### TEC-10: Format Output Dokumen (PDF First)
- **Status:** `DECIDED`.
- **Rasional:** Stakeholder membutuhkan cetakan fisik presisi untuk Kartu Persediaan, Nota Tagihan, dan Surat Pengantar.
- **Usulan Pustaka (PROPOSED):** `barryvdh/laravel-dompdf` (murni PHP) atau Browsershot (Chrome headless). Pemilihan pustaka akan diajukan saat memasuki Phase 6.

---

### TEC-11: Pola Arsitektur Logika Bisnis (Action / Service Classes)
- **Status:** **PROPOSED (Rekomendasi Arsitektur PRD)**.
- **Rasional:** Memisahkan logika transaksi stok dan penagihan dari Controller ke dalam Dedicated Action Classes (misal: `PostStockTransaction`, `CreateInvoiceFromBon`) guna mencegah *fat controller* dan memudahkan pengetesan unit.
- **Kebutuhan Persetujuan:** **YA.** Menunggu konfirmasi pengguna pada saat rencana struktur kode disajikan sebelum Phase 2/3.

---

### TEC-12: Integritas Stok Berbasis Ledger (`stock_mutations`)
- **Status:** **PROPOSED (Rekomendasi Arsitektur PRD)**.
- **Rasional:** Nilai saldo kartu stok tidak disimpan sebagai angka statis yang dapat diedit bebas, melainkan hasil kalkulasi riwayat mutasi masuk/keluar di tabel ledger guna menjamin akurasi audit.
- **Kebutuhan Persetujuan:** **YA.** Menunggu konfirmasi pengguna saat desain skema database Phase 3 disajikan.

---

### TEC-13: Snapshot Harga Transaksi
- **Status:** **PROPOSED (Rekomendasi Arsitektur PRD)**.
- **Rasional:** Mengunci angka numerik Harga Penagihan BNI, Harga Koperasi, dan Fee KOP saat transaksi bon/invoice disimpan, agar perubahan master harga di kemudian hari tidak merusak data historis.
- **Kebutuhan Persetujuan:** **YA.** Menunggu konfirmasi pengguna saat desain skema database Phase 4 & 5 disajikan.

---

### TEC-14: Strategi Transaksi Database (`DB::transaction`)
- **Status:** **PROPOSED (Rekomendasi Arsitektur PRD)**.
- **Rasional:** Seluruh posting transaksi yang melibatkan lebih dari satu tabel (misal bon + mutasi stok) wajib berada dalam database transaction atomik untuk mencegah data tidak sinkron jika terjadi kegagalan proses.
- **Kebutuhan Persetujuan:** **YA.** Menunggu review rencana implementasi.
