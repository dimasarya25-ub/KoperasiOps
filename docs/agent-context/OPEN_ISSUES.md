# OPEN ISSUES — Daftar Isu, Kendala & Pertanyaan Terbuka KoperasiOps

> **Status Dokumen:** Master Issue Tracker (Diperbarui Pasca Tahap 1)  
> **Terakhir Diperbarui:** 15 November 2026  
> **Aturan Pengelolaan:** Jangan menghapus histori isu yang sudah terselesaikan. Perbarui status menjadi `RESOLVED` dan cantumkan solusi teknisnya.

---

## 1. Matriks Isu

| ID | Judul Isu | Kategori | Status | Prioritas | Solusi / Tindak Lanjut |
|---|---|---|---|---|---|
| **ISSUE-01** | Status Repository Git & Koneksi GitHub | Version Control | **RESOLVED** | - | Repositori terhubung ke `https://github.com/dimasarya25-ub/KoperasiOps.git` (branch `main`). |
| **ISSUE-02** | Kesepakatan Runtime PHP & Framework | Lingkungan | **RESOLVED** | - | Disepakati menggunakan PHP 8.2.12 XAMPP & Laravel 12.70.2 tanpa upgrade. |
| **ISSUE-03** | File `tahap-4-migration-plan.md` | Dokumentasi | **RESOLVED** | - | Tidak diperlukan lagi karena migrasi Laravel 13 dibatalkan. |
| **ISSUE-04** | PHPUnit Bootstrap di Lingkungan Terminal Sandbox | Testing | **RESOLVED** | - | Disediakan `tests/runner.php` mandiri yang me-require autoload langsung. 10 tests lulus 100%. |
| **ISSUE-05** | Instalasi Dependensi Frontend (`node_modules`) | Frontend / Build | **RESOLVED** | - | `npm install` berhasil dijalankan, Tailwind CSS 4 terkompilasi bersih via Vite. |
| **ISSUE-06** | Setup & Konektivitas Database MySQL Lokal | Basis Data | **RESOLVED** | - | Basis data `koperasi_ops` di MySQL XAMPP telah aktif dengan migrasi dasar berstatus Ran. |
| **ISSUE-07** | Ketidakpastian Aturan Bisnis Stakeholder (TBD-01 s/d TBD-07) | Aturan Bisnis | **OPEN** | **MEDIUM** | Perlu konfirmasi sebelum masuk ke Phase 3 (Inventory) & Phase 4 (Sales & Bon). |
| **ISSUE-08** | Evaluasi & Waktu Pemasangan Livewire | UI Framework | **OPEN** | **LOW** | Ditunda dari Tahap 1; akan dievaluasi pada Tahap 4 / Tahap 8 saat form dinamis dibutuhkan. |

---

## 2. Rincian Isu Aktif

### ISSUE-07: Ketidakpastian Aturan Bisnis Stakeholder (TBD-01 s/d TBD-07)
- **Deskripsi:** Pertanyaan bisnis kritis (metode valuasi persediaan FIFO vs Average, definisi istilah UMC, rincian Harga Koperasi vs HPP, fee KOP fotocopy, dan kebijakan partial billing/payment) belum dikonfirmasi pengurus koperasi.
- **Status:** `OPEN`.
- **Dampak:** Desain kolom persediaan dan kalkulasi bon/invoice pada Phase 3 dan 4.
- **Rencana Tindak Lanjut:**
  - Ajukan formulir konfirmasi aturan bisnis terstruktur kepada pengguna sebelum Phase 3 (Inventory) dan Phase 4 (Sales & Bon) dimulai.
- **Keputusan Pengguna Diperlukan:** **YA.**

---

### ISSUE-08: Evaluasi & Waktu Pemasangan Livewire
- **Deskripsi:** Livewire belum dipasang di `composer.json` dan ditunda pada Tahap 1 karena antarmuka login dan dashboard dapat ditangani dengan sempurna menggunakan Blade dan Tailwind CSS 4.
- **Status:** `OPEN`.
- **Dampak:** Tidak mempengaruhi Tahap 1 maupun Tahap 2 (CRUD Master Data dapat menggunakan form Blade standar atau Livewire).
- **Rencana Tindak Lanjut:**
  - Diskusikan bersama pengguna sebelum Tahap 4 apakah formulir bon interaktif akan memanfaatkan Livewire 3 atau Blade standar + JavaScript.
- **Keputusan Pengguna Diperlukan:** **YA (Saat memasuki tahap terkait).**
