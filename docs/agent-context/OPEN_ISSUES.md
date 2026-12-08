# OPEN ISSUES — Daftar Isu, Kendala & Pertanyaan Terbuka KoperasiOps

> **Status Dokumen:** Master Issue Tracker (Diperbarui Pasca Keputusan `TBD-07`)
> **Terakhir Diperbarui:** 02 Desember 2026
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
| **ISSUE-07** | Ketidakpastian Aturan Bisnis Stakeholder (`TBD` Tersisa) | Aturan Bisnis | **OPEN (`TBD-04/16`, `TBD-P5-B`, `TBD-07` DECIDED)** | **MEDIUM** | **`TBD-07`** kini berstatus **DECIDED** (`02 Des 2026`: format manual `TLA/KSC/001`–`999`, registry tahunan bersama Jan–Des); **`TBD-01..03, 05..06, 08..15, 17..19, TBD-P5-A, TBD-P6-A..D`** masih terbuka. |
| **ISSUE-08** | Evaluasi & Waktu Pemasangan Livewire | UI Framework | **OPEN (Baseline Blade+JS)** | **LOW** | Baseline proyek menggunakan Blade + Tailwind CSS 4 + Vanilla JS + Fetch API selektif tanpa memasang Livewire (`TEC-04`). |
| **ISSUE-09** | Kontrak Timezone Aplikasi (`UTC` vs `Asia/Jakarta`) & Batas Tanggal TBD-15 | Konfigurasi / HTTP | **RESOLVED** | - | Diterapkan Option B pada M4.2.10: `APP_TIMEZONE=Asia/Jakarta` di `config/app.php` dan `DB_TIMEZONE=+07:00` pada `mysql`/`mariadb` di `config/database.php`. |
| **ISSUE-10** | Penyesuaian Schema & Implementasi `TBD-07` Atas Baseline P5.1 | Billing / Schema | **RESOLVED (`02 Des 2026`)** | - | Migration additive `2026_12_02_000001` (`document_number_registries`) & `000002` (`invoices.document_year` + `uq_invoices_year_number` + backfill 2026), `DocumentNumberService::claimManualNumber()`, `IssueInvoiceRequest`, `InvoiceIssuanceService`, & modal manual `show.blade.php` selesai dan teruji di SQLite & MySQL terisolasi. |

---

## 2. Rincian Isu Aktif

### ISSUE-07: Ketidakpastian Aturan Bisnis Stakeholder (TBD-01 s/d TBD-19)
- **Deskripsi:** Pertanyaan bisnis kritis pada `BUSINESS_RULES.md` (TBD-01 s.d. TBD-19, antara lain metode valuasi persediaan FIFO vs Average, definisi istilah UMC, Harga Koperasi vs HPP, fee KOP fotocopy, partial billing/payment, batas fee negatif TBD-13, Direct Sales TBD-14, dan jam kejadian bon TBD-15) masih menunggu konfirmasi resmi pengurus koperasi.
- **Status:** `OPEN`.
- **Dampak:** Validasi UI, Billing Phase 5, dan Document Generator Phase 6.
- **Rencana Tindak Lanjut:**
  - Pertahankan pembatasan defensif yang sudah ditetapkan (tolak fee negatif, tunda Direct Sales, wajib `transaction_at` eksplisit) hingga stakeholder memberi keputusan resmi.
- **Keputusan Pengguna Diperlukan:** **YA.**

---

### ISSUE-08: Evaluasi & Waktu Pemasangan Livewire
- **Deskripsi:** Livewire belum dipasang di `composer.json`. Antarmuka login, master data, dan persediaan (termasuk form dinamis Batch Purchase dan AJAX opname) ditangani dengan Laravel MVC + Blade + Tailwind CSS 4 + Vanilla JS + Fetch API selektif (`TEC-04`).
- **Status:** `OPEN (Baseline Blade + JS)`.
- **Dampak:** Menentukan arsitektur form interaktif pada Milestone 4.3 / 4.4.
- **Rencana Tindak Lanjut:**
  - Pertahankan pendekatan Blade + Vanilla JS + Fetch API selektif tanpa instalasi Livewire kecuali ada kebutuhan teknis baru yang disetujui pengguna.
- **Keputusan Pengguna Diperlukan:** **Tidak (kecuali ingin mengubah baseline Blade + JS).**

---

### ISSUE-09: Kontrak Timezone Aplikasi (`UTC` vs `Asia/Jakarta`) — RESOLVED (M4.2.10)
- **Deskripsi:** Sebelumnya `config/app.php` memakai `'UTC'` sementara form `datetime-local` dan UI `WIB` memakai jam operasional Indonesia.
- **Status:** **`RESOLVED` (M4.2.10 — 25 November 2026).**
- **Solusi Teknis:** Diterapkan Option B (`TEC-26`): `config/app.php` memakai `env('APP_TIMEZONE', 'Asia/Jakarta')`, `config/database.php` (`mysql` & `mariadb`) memakai `env('DB_TIMEZONE', '+07:00')`, serta `.env` & `.env.example` diselaraskan. Terverifikasi `date_default_timezone_get() = Asia/Jakarta`, `@@session.time_zone = +07:00` (bertahan lintas `DB::reconnect()`), dan round-trip `DATETIME` & `TIMESTAMP` konsisten.
- **Keputusan Pengguna Diperlukan:** **Tidak (Selesai).**

---

### ISSUE-10: Penyesuaian Schema & Implementasi `TBD-07` Atas Baseline `P5.1–P5.5` — RESOLVED (02 Desember 2026)
- **Deskripsi:** Keputusan final **`TBD-07` (`02 Desember 2026`)** menetapkan penomoran manual 3 digit (`TLA/KSC/001`–`999`), boleh melompat, shared tahunan Jan–Des lintas Nota Tagihan & Surat Pengantar, dan reset `001` tiap tahun baru.
- **Status:** **`RESOLVED` (`TBD-07` `DECIDED & IMPLEMENTED` — 02 Desember 2026).**
- **Solusi Teknis:** Menambahkan migration additive `document_number_registries` (`UNIQUE(document_year, sequence_number)`, `UNIQUE(document_year, formatted_number)`, `UNIQUE(document_type, invoice_id)`), menambah `invoices.document_year` + `uq_invoices_year_number` tanpa mengubah migrasi lama/data historis, backfill referensi 2026 (`122–125, 127–129` tanpa `126`), memperbarui `DocumentNumberService::claimManualNumber()`, `InvoiceIssuanceService`, `IssueInvoiceRequest`, `InvoiceController`, serta modal input manual `TLA/KSC/` di `show.blade.php` + `billing-ui.js`.
- **Keputusan Pengguna Diperlukan:** **Tidak (Selesai; siap UAT pada database khusus UAT).**
