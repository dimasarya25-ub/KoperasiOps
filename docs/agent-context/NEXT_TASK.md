# NEXT TASK — Panduan Tugas Berikutnya KoperasiOps

> **Status Dokumen:** Actionable Handover Task (Audit Koreksi)  
> **Terakhir Diperbarui:** 15 November 2026  
> **Target Pelaksana:** Agent / Pengembang berikutnya yang melanjutkan sesi ini.

---

## 1. Terakhir Berhenti di Mana?

Tahap **Koreksi Context Engineering & Knowledge Base** telah selesai.
- Verifikasi Git selesai: Folder `.git` terbukti tidak ada di folder aktif, folder induk, maupun subdirektori.
- Investigasi PHPUnit selesai: Terbukti file `vendor/autoload.php` utuh dan readable via `fopen`/`include`, kegagalan runner PHPUnit bersumber dari Win32 `AccessCheck()` / guard `is_readable()` di sandbox Windows.
- Audit keputusan teknis selesai: Rekomendasi arsitektur (Action classes, ledger, snapshot harga, transaksi DB) telah disesuaikan statusnya menjadi **PROPOSED**.
- Roadmap telah diselaraskan ke **10 Fase Resmi** tanpa penambahan scope Simpan Pinjam.
- Status kesiapan handover: **PARTIAL / CONDITIONAL READY (Siap Bersyarat)**.
- **Tidak ada perubahan pada source code aplikasi, dependensi, atau basis data.**

---

## 2. Tujuan Pekerjaan Berikutnya

Menyelesaikan **Pra-Syarat Phase 1 (System Foundation)** sebelum pengerjaan kode/fitur dimulai:

1. **Resolusi Keputusan Git Repository:** Meminta keputusan pengguna apakah mengizinkan inisialisasi Git baru (`git init`) di `C:\Projects\Projek-akhir`, atau pengguna ingin menyalin folder `.git` asli dari lokasi OneDrive.
2. **Penentuan Strategi CLI PHP:** Menentukan bersama pengguna apakah urutan PATH Windows akan disesuaikan ke PHP 8.4 WinGet, atau agen tetap memanggil biner PHP 8.4 secara eksplisit via full path.
3. **Penyusunan Implementation Plan Migrasi Laravel 13 & Livewire 4:** Melakukan simulasi dry-run ketersediaan paket via Composer tanpa mengubah file, menyusun draf rencana kerja migrasi, dan mengajukannya untuk di-review pengguna.

---

## 3. Langkah Kerja yang Harus Dijalankan

### Langkah 1: Pengambilan Keputusan Git Bersama Pengguna
- Sajikan hasil temuan investigasi Git kepada pengguna.
- Tanyakan opsi yang dipilih:
  - **Opsi A:** Menjalankan `git init` baru di `C:\Projects\Projek-akhir` dan membuat baseline commit awal.
  - **Opsi B:** Pengguna menyalin folder `.git` dari lokasi OneDrive asli ke `C:\Projects\Projek-akhir`.
- **JALANKAN `git init` HANYA JIKA PENGGUNA MEMILIH OPSI A SECARA EKSPLISIT.**

### Langkah 2: Evaluasi Ketersediaan Paket Laravel 13 & Livewire 4 (Dry-Run Read-Only)
- Periksa versi paket yang tersedia di Packagist menggunakan biner PHP 8.4 WinGet:
  ```powershell
  & "C:\Users\hp victus\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe" "C:\ProgramData\ComposerSetup\bin\composer.phar" show "laravel/framework" --all
  & "C:\Users\hp victus\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe" "C:\ProgramData\ComposerSetup\bin\composer.phar" show "livewire/livewire" --all
  ```
- Evaluasi apakah Laravel 13 dan Livewire 4 sudah berstatus rilis stabil publik.
- Jika masih berstatus dev/alpha, rekomendasikan kepada pengguna untuk tetap menggunakan baseline stabil **Laravel 12.70.2** dan **Livewire 3** untuk pengembangan fitur Phase 1 s/d 9.

### Langkah 3: Penyusunan Dokumen "Implementation Plan Migrasi"
- Susun draf rencana kerja terperinci di `docs/agent-context/` yang memuat:
  - Analisis kompatibilitas dependensi.
  - Dampak terhadap file `composer.json` dan `package.json`.
  - Prosedur mitigasi / rollback.
  - Skenario pengujian post-migrasi.
- **BERHENTI DAN AJUKAN IMPLEMENTATION PLAN KEPADA PENGGUNA UNTUK PERSETUJUAN.**

---

## 4. File yang Kemungkinan Terdampak

- `docs/agent-context/CURRENT_STATE.md` (Update status Git dan CLI PHP setelah diputuskan).
- `docs/agent-context/OPEN_ISSUES.md` (Update status ISSUE-01 dan ISSUE-02).
- `docs/agent-context/SESSION_HISTORY.md` (Pencatatan keputusan pengguna).
- `.git/` (Hanya jika pengguna menyetujui `git init`).
- *Catatan:* File kode di `app/`, `database/`, `routes/`, atau `resources/` **TIDAK BOLEH** diubah pada tahap pra-syarat ini.

---

## 5. Kriteria Selesai (Definition of Done Tugas Ini)

1. [ ] Pengguna telah menetapkan keputusan resmi terkait status Git repository.
2. [ ] Kesepakatan strategi eksekusi CLI PHP 8.4 telah tercapai.
3. [ ] Hasil evaluasi ketersediaan paket Laravel 13 dan Livewire 4 telah dilaporkan.
4. [ ] Dokumen Implementation Plan migrasi telah diajukan kepada pengguna.
5. [ ] Dokumentasi di `docs/agent-context/` telah diperbarui mencerminkan keputusan pengguna.

---

## 6. Apa yang DILARANG Dilakukan?

> [!CAUTION]
> 1. **Dilarang** menjalankan `git init` atau `git commit` tanpa persetujuan eksplisit pengguna.
> 2. **Dilarang** mengedit `composer.json` atau mengeksekusi `composer update` sebelum rencana migrasi disetujui pengguna.
> 3. **Dilarang** membuat tabel migrasi database atau mengubah source code di `app/`.
> 4. **Dilarang** membaca atau mengekspos kredensial dari `.env`.
> 5. **Dilarang** menambahkan modul baru di luar roadmap resmi (seperti modul Simpan Pinjam).

---

## 7. Kapan Harus Berhenti & Meminta Review Pengguna?

Agent wajib berhenti dan meminta konfirmasi pengguna:
- **Tepat setelah menyajikan opsi Git repository.**
- **Tepat setelah menyajikan hasil evaluasi ketersediaan paket Laravel 13 & Livewire 4.**
- **Sebelum melakukan perubahan kode atau dependensi apa pun.**
