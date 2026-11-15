# OPEN ISSUES — Daftar Isu, Kendala & Pertanyaan Terbuka KoperasiOps

> **Status Dokumen:** Master Issue Tracker (Audit Koreksi)  
> **Terakhir Diperbarui:** 15 November 2026  
> **Aturan Pengelolaan:** Jangan menghapus histori isu yang sudah terselesaikan. Perbarui status menjadi `RESOLVED` dan cantumkan solusi teknisnya.

---

## 1. Matriks Isu Aktif

| ID | Judul Isu | Kategori | Status | Prioritas | Butuh Keputusan Pengguna? |
|---|---|---|---|---|---|
| **ISSUE-01** | Folder `.git` Tidak Ditemukan di Seluruh Lingkup Direktori | Version Control | **OPEN** | **CRITICAL** | **YA** |
| **ISSUE-02** | Default Terminal Masih Mengarah ke PHP 8.2 XAMPP | Lingkungan / Runtime | **OPEN** | **HIGH** | **YA** |
| **ISSUE-03** | File `tahap-4-migration-plan.md` Tidak Ditemukan di Disk | Dokumentasi | **OPEN** | **MEDIUM** | Tidak |
| **ISSUE-04** | PHPUnit Gagal Bootstrap Akibat `is_readable()` di Sandbox | Testing Environment | **OPEN** | **HIGH** | Tidak |
| **ISSUE-05** | Evaluasi Kompatibilitas Rilis Laravel 13 & Livewire 4 | Framework / Upgrade | **OPEN** | **HIGH** | **YA** |
| **ISSUE-06** | Setup & Konektivitas Database MySQL Lokal | Basis Data | **OPEN** | **MEDIUM** | **YA** |
| **ISSUE-07** | Ketidakpastian Aturan Bisnis Stakeholder (TBD-01 s/d TBD-07) | Aturan Bisnis | **OPEN** | **MEDIUM** | **YA** |
| **ISSUE-08** | Folder `node_modules` Belum Terpasang (`npm install`) | Frontend / Build | **OPEN** | **LOW** | Tidak |

---

## 2. Rincian Isu & Rencana Tindak Lanjut

### ISSUE-01: Folder `.git` Tidak Ditemukan di Seluruh Lingkup Direktori
- **Deskripsi:** Sebelumnya dilaporkan bahwa repository Git sudah diinisialisasi dan initial commit sudah dibuat. Namun, verifikasi komprehensif membuktikan bahwa folder `.git` **TIDAK ADA** di:
  1. Direktori aktif `C:\Projects\Projek-akhir`.
  2. Direktori induk `C:\Projects`.
  3. Seluruh subdirektori di bawah `C:\Projects\Projek-akhir`.
- **Status:** `OPEN`.
- **Analisis Asal Perbedaan:**
  - Kemungkinan terbesar: Repository Git diinisialisasi pada saat project masih berada di folder asal OneDrive. Saat folder disalin ke `C:\Projects\Projek-akhir`, folder tersembunyi `.git` terlewat dan tidak ikut tersalin.
- **Dampak:** Perubahan kode saat ini tidak terlacak oleh sistem version control.
- **Rencana Tindak Lanjut:**
  - Laporkan temuan ini kepada pengguna.
  - Minta persetujuan eksplisit pengguna: Apakah diizinkan menjalankan `git init` baru di `C:\Projects\Projek-akhir`, atau pengguna ingin memindahkan/menyalin folder `.git` asli dari lokasi OneDrive.
- **Keputusan Pengguna Diperlukan:** **YA (Mutlak).**

---

### ISSUE-02: Default Terminal Masih Mengarah ke PHP 8.2 XAMPP
- **Deskripsi:** Menjalankan perintah `php -v` di terminal membaca `C:\xampp\php\php.exe` (PHP 8.2.12). Padahal biner PHP 8.4.27 sudah terpasang terpisah via WinGet di `C:\Users\hp victus\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe`.
- **Status:** `OPEN`.
- **Dampak:** Perintah bawaan seperti `php artisan` atau `composer` rawan dieksekusi di runtime yang salah (PHP 8.2) jika tidak dipanggil secara eksplisit.
- **Rencana Tindak Lanjut:**
  - Opsi A: Pengguna menyesuaikan urutan environment variable `PATH` Windows agar WinGet berada di atas XAMPP.
  - Opsi B: Agen memanggil biner PHP 8.4 secara eksplisit menggunakan full path pada setiap eksekusi CLI.
- **Keputusan Pengguna Diperlukan:** **YA.**

---

### ISSUE-03: File `tahap-4-migration-plan.md` Tidak Ditemukan di Disk
- **Deskripsi:** Status yang dilaporkan sebelumnya menyebutkan adanya dokumen `tahap-4-migration-plan.md`. Pencarian rekursif di seluruh workspace mengonfirmasi file tersebut tidak tersimpan di disk.
- **Status:** `OPEN`.
- **Dampak:** Analisis migrasi versi sebelumnya tidak dapat dirujuk langsung dari disk.
- **Rencana Tindak Lanjut:**
  - Susun ulang Implementation Plan migrasi baru yang lebih terstruktur dan berbasis data uji aktual, lalu simpan langsung di `docs/agent-context/` sebelum diajukan ke pengguna.
- **Keputusan Pengguna Diperlukan:** Tidak.

---

### ISSUE-04: PHPUnit Gagal Bootstrap Akibat Perilaku `is_readable()` di Sandbox
- **Deskripsi:** Saat menjalankan PHPUnit, muncul error `Cannot open bootstrap script "vendor/autoload.php"`.
- **Hasil Investigasi Ilmiah:**
  - File `vendor/autoload.php` ada, utuh, dan berhasil dibaca/di-include secara langsung via PHP (`fopen`, `file_get_contents`, dan `include` 100% sukses).
  - Masalah BUKAN disebabkan oleh atribut file OneDrive semata (file normal seperti `php.ini` XAMPP juga menghasilkan `false`).
  - Akar masalah: PHP Windows runtime mengandalkan API Win32 `AccessCheck()` untuk fungsi `is_readable()`. Di lingkungan terminal sandbox / restricted process token, `AccessCheck()` mengembalikan false, sehingga PHP mengeluarkan `is_readable() === false`. PHPUnit 11 memiliki pengecekan guard kaku `if (!is_readable($filename))` di `Application.php` sebelum mencoba me-require file.
- **Status:** `OPEN`.
- **Dampak:** Pengujian unit via biner resmi PHPUnit terhalang oleh pengecekan guard tersebut di terminal sandbox.
- **Rencana Tindak Lanjut:**
  - Uji eksekusi PHPUnit di luar sandbox (terminal reguler pengguna).
  - Atau sediakan runner test script sederhana yang me-require bootstrap secara langsung tanpa melewati guard `is_readable`.
- **Keputusan Pengguna Diperlukan:** Tidak.

---

### ISSUE-05: Evaluasi Kompatibilitas Rilis Laravel 13 & Livewire 4
- **Deskripsi:** Baseline project saat ini adalah Laravel 12.70.2. Target pengembangan adalah Laravel 13 dan Livewire 4. Kedua paket tersebut perlu diperiksa ketersediaan rilis stabilnya di Packagist sebelum rencana migrasi diajukan.
- **Status:** `OPEN`.
- **Dampak:** Jika package masih berstatus pre-release (dev/alpha), meng-upgrade dapat merusak stabilitas framework.
- **Rencana Tindak Lanjut:**
  - Lakukan pemeriksaan dry-run read-only menggunakan Composer (`composer show ...`).
  - Susun Implementation Plan dan ajukan kepada pengguna.
- **Keputusan Pengguna Diperlukan:** **YA.**

---

### ISSUE-06: Setup & Konektivitas Database MySQL Lokal
- **Deskripsi:** Konfigurasi MySQL lokal di file environment dan koneksi service basis data belum disiapkan.
- **Status:** `OPEN`.
- **Dampak:** Migrasi tabel dan pengujian transaksi database belum dapat dijalankan.
- **Rencana Tindak Lanjut:**
  - Konfirmasi kesiapan service MySQL lokal (misal via XAMPP) dan siapkan parameter koneksi saat Phase 1 melangkah ke setup basis data.
- **Keputusan Pengguna Diperlukan:** **YA.**

---

### ISSUE-07: Ketidakpastian Aturan Bisnis Stakeholder (TBD-01 s/d TBD-07)
- **Deskripsi:** Pertanyaan bisnis kritis (metode valuasi persediaan FIFO vs Average, definisi istilah UMC, rincian Harga Koperasi vs HPP, fee KOP fotocopy, dan kebijakan partial billing/payment) belum dikonfirmasi pengurus koperasi.
- **Status:** `OPEN`.
- **Dampak:** Desain kolom dan struktur kalkulasi transaksi berisiko direvisi jika aturan berubah di tengah jalan.
- **Rencana Tindak Lanjut:**
  - Ajukan formulir konfirmasi aturan bisnis terstruktur kepada pengguna sebelum Phase 3 (Inventory) dan Phase 4 (Sales & Bon) dimulai.
- **Keputusan Pengguna Diperlukan:** **YA.**

---

### ISSUE-08: Folder `node_modules` Belum Terpasang (`npm install`)
- **Deskripsi:** File `package.json` sudah mendefinisikan Tailwind CSS 4 dan Vite, namun folder `node_modules` belum ada di workspace.
- **Status:** `OPEN`.
- **Dampak:** Script build frontend belum dapat dijalankan.
- **Rencana Tindak Lanjut:**
  - Jalankan `npm install` saat persiapan layout dan antarmuka UI di Phase 1.
- **Keputusan Pengguna Diperlukan:** Tidak.
