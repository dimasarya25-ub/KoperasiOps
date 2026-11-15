# START HERE — Panduan Memulai Agent Baru (KoperasiOps)

> **PENTING UNTUK AGENT BARU:**
> Baca dokumen ini terlebih dahulu sebelum membaca file lain atau menjalankan perintah apa pun di repository. Dokumen ini memberikan orientasi cepat mengenai status project, aturan kerja, kendala teknis nyata, dan langkah awal yang wajib dilakukan.

---

## 1. Identitas & Lokasi Project

| Atribut | Nilai |
|---|---|
| **Nama Aplikasi** | KoperasiOps |
| **Tujuan Produk** | Sistem Informasi Pengelolaan Persediaan, Bon Penjualan, Penagihan Unit BNI, dan Pelaporan Koperasi Karyawan BNI |
| **Nama Folder Repository** | `Projek-akhir` (JANGAN diubah/dipindahkan) |
| **Lokasi Repository Aktif** | `C:\Projects\Projek-akhir` |
| **Lokasi Dokumentasi Konteks** | `C:\Projects\Projek-akhir\docs\agent-context\` |
| **Dokumen Kebutuhan Produk** | `C:\Projects\Projek-akhir\docs\PRD_KoperasiOps (1).md` |

---

## 2. Status & Kondisi Terkini Project (Snapshot Terverifikasi)

*Per 15 November 2026 (Audit Koreksi):*

- **Fase Saat Ini:** **Phase 1 — System Foundation** (Sub-tahap: Investigasi Environment & Evaluasi Migrasi).
- **Status Kesiapan Handover:** **PARTIAL / CONDITIONAL READY (Siap Bersyarat)**. Dokumentasi konteks siap, namun ada blocker teknis (Git, konfigurasi CLI PHP, dan runner test) yang membutuhkan keputusan pengguna sebelum implementasi fitur dimulai.
- **Kondisi Kode Aplikasi:** Masih skeleton standar Laravel 12 (`laravel/framework` v12.70.2). Belum ada kode bisnis kustom atau tabel migrasi aplikasi yang dibuat.
- **Status Git (Hasil Verifikasi):** Folder `.git` **TIDAK DITEMUKAN** di `C:\Projects\Projek-akhir`, folder induk `C:\Projects`, maupun subdirektori manapun. Diduga tertinggal saat project disalin dari OneDrive. **DILARANG menjalankan `git init` atau membuat repo baru tanpa persetujuan eksplisit pengguna.**
- **Kondisi Runtime PHP:**
  - CLI default terminal membaca: `PHP 8.2.12` (dari XAMPP di `C:\xampp\php\php.exe`).
  - Runtime yang terinstal dan tersedia: `PHP 8.4.27` via WinGet di `C:\Users\hp victus\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe`.
- **Target vs Aktual Teknologi:**
  - Framework: Laravel 12.70.2 (Aktual terpasang) -> Laravel 13 (Target yang dievaluasi).
  - UI Reactivity: Livewire 4 (Target yang dievaluasi, belum terpasang).
  - Styling: Tailwind CSS 4 (Didefinisikan di `package.json`, belum di-build/`node_modules` belum ada).
  - Testing: PHPUnit 11 (File vendor lengkap, kendala runner di sandbox teridentifikasi pada API `is_readable`).

---

## 3. Aturan Emas Pengembangan (Wajib Dipatuhi)

1. **JANGAN membuat folder/repository baru atau menyalin project.** Tetap bekerja di `C:\Projects\Projek-akhir`.
2. **JANGAN mengubah nama folder `Projek-akhir` atau membuat folder `KoperasiOps` baru.**
3. **JANGAN melakukan `git init` atau membuat commit tanpa persetujuan eksplisit pengguna.**
4. **JANGAN mengeksekusi migrasi Laravel 13 atau mengubah package sebelum Implementation Plan disetujui pengguna.**
5. **JANGAN membaca atau mengekspos isi `.env`, kredensial, atau rahasia ke dokumentasi/chat.**
6. **JANGAN memasukkan data sensitif stakeholder (nama rekening, tanda tangan, nominal riil) ke dokumen publik.**
7. **JANGAN mengubah atau menambahkan scope baru (seperti modul Simpan Pinjam) tanpa persetujuan pengguna.**
8. **JANGAN mengubah rekomendasi teknis PRD menjadi status DECIDED tanpa persetujuan eksplisit pengguna.**
9. **JANGAN mengubah source code sebelum ada persetujuan rencana kerja pada fase terkait.**
10. **Perbarui dokumentasi progres di `docs/agent-context/` sebagai bagian wajib dari *Definition of Done*.**

---

## 4. Alur Membaca Dokumentasi (Progressive Disclosure)

Agar hemat token, jangan baca semua dokumen sekaligus. Ikuti urutan ini:

```
[1. START_HERE.md] (Orientasi awal)
         │
         ├──► Periksa [CURRENT_STATE.md] (Kondisi aktual & hasil investigasi lingkungan)
         │
         ├──► Periksa [NEXT_TASK.md] (Instruksi spesifik tugas yang harus diselesaikan)
         │
         ├──► Butuh detail keputusan/usulan arsitektur? ──► [TECHNICAL_DECISIONS.md]
         │
         ├──► Butuh aturan bisnis/formula tagihan?      ──► [BUSINESS_RULES.md]
         │
         ├──► Butuh melihat 10 fase pengembangan?       ──► [ROADMAP.md]
         │
         ├──► Butuh cek kendala & blocker aktif?        ──► [OPEN_ISSUES.md]
         │
         ├──► Butuh konteks latar belakang bisnis?      ──► [PROJECT_CONTEXT.md]
         │
         └──► Butuh riwayat investigasi & sesi?         ──► [SESSION_HISTORY.md]
```

---

## 5. Ringkasan Tugas Berikutnya (Next Task)

Fokus utama saat ini adalah menyelesaikan **Pra-Syarat Phase 1 (System Foundation)**:
1. Melaporkan hasil investigasi Git dan meminta keputusan pengguna terkait inisialisasi Git.
2. Membahas opsi penyesuaian environment CLI PHP (apakah PATH Windows diubah ke PHP 8.4 atau menggunakan path absolut biner WinGet).
3. Melakukan evaluasi dry-run kompatibilitas paket Laravel 13 dan Livewire 4, serta menyusun draft Implementation Plan migrasi tanpa mengeksekusi perubahan kode.

Detail langkah teknis terdapat di [NEXT_TASK.md](file:///C:/Projects/Projek-akhir/docs/agent-context/NEXT_TASK.md).
