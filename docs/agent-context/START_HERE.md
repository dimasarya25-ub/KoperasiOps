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

*Per 15 November 2026 (Tahap 1 Selesai):*

- **Fase Saat Ini:** **Phase 1 — System Foundation (COMPLETED / READY FOR REVIEW)**.
- **Status Kesiapan Handover:** **READY FOR PHASE 2 (Master Data)**.
- **Kondisi Fondasi Sistem:**
  - Autentikasi sesi bendahara tunggal (`AuthController`, form login, proteksi rute, dan logout) telah aktif.
  - Layout aplikasi responsif (`layouts/app.blade.php`, `layouts/guest.blade.php`, sidebar navigasi, dan header user) telah siap.
  - Dashboard operasional (`dashboard.blade.php`) dengan kartu metrik placeholder aktif.
  - Seeder akun default bendahara (`BendaharaSeeder`) telah siap.
  - Asset frontend Tailwind CSS 4 terkompilasi bersih via Vite (`public/build/`).
  - Pengujian otomatis: 10 test (29 assertions) lulus 100% via `tests/runner.php`.
- **Status Git & GitHub:** Terhubung aktif ke repository GitHub `https://github.com/dimasarya25-ub/KoperasiOps.git` pada branch `main`.
- **Kondisi Runtime & Framework:**
  - PHP: `PHP 8.2.12 (cli)` XAMPP aktif sebagai runtime yang disepakati.
  - Framework: `Laravel 12.70.2` stabil (dipertahankan).
  - Basis Data: MySQL XAMPP (`koperasi_ops`).
  - Livewire: Ditunda (tidak dipasang di Tahap 1 sesuai kesepakatan).

---

## 3. Aturan Emas Pengembangan (Wajib Dipatuhi)

1. **JANGAN membuat folder/repository baru atau menyalin project.** Tetap bekerja di `C:\Projects\Projek-akhir`.
2. **JANGAN mengubah nama folder `Projek-akhir` atau membuat folder `KoperasiOps` baru.**
3. **JANGAN melakukan push ke GitHub tanpa persetujuan eksplisit pengguna.**
4. **JANGAN mengubah atau meng-upgrade dependensi Laravel/Livewire sebelum disetujui.**
5. **JANGAN membaca atau mengekspos isi `.env`, kredensial, atau rahasia ke dokumentasi/chat.**
6. **JANGAN memasukkan data sensitif stakeholder ke dokumen publik.**
7. **JANGAN mengubah atau menambah scope di luar 10 fase resmi.**
8. **JANGAN menjalankan perintah destruktif seperti `migrate:fresh` atau `db:wipe`.**
9. **JANGAN memulai implementasi Tahap 2 sebelum Tahap 1 direview dan disetujui pengguna.**
10. **Perbarui dokumentasi progres di `docs/agent-context/` sebagai bagian wajib dari *Definition of Done*.**

---

## 4. Alur Membaca Dokumentasi (Progressive Disclosure)

```
[1. START_HERE.md] (Orientasi awal)
         │
         ├──► Periksa [CURRENT_STATE.md] (Kondisi aktual & hasil pengujian Phase 1)
         │
         ├──► Periksa [NEXT_TASK.md] (Instruksi spesifik persiapan Tahap 2: Master Data)
         │
         ├──► Butuh detail keputusan/usulan arsitektur? ──► [TECHNICAL_DECISIONS.md]
         │
         ├──► Butuh aturan bisnis/formula tagihan?      ──► [BUSINESS_RULES.md]
         │
         ├──► Butuh melihat 10 fase pengembangan?       ──► [ROADMAP.md]
         │
         ├──► Butuh cek kendala & status isu?           ──► [OPEN_ISSUES.md]
         │
         ├──► Butuh konteks latar belakang bisnis?      ──► [PROJECT_CONTEXT.md]
         │
         └──► Butuh riwayat investigasi & sesi?         ──► [SESSION_HISTORY.md]
```

---

## 5. Ringkasan Tugas Berikutnya (Next Task)

Tahap 1 (System Foundation) telah selesai dan diuji. Tugas berikutnya adalah menunggu review pengguna untuk melangkah ke **Phase 2 — Master Data** (CRUD Kategori, Satuan, Produk Barang & Layanan Jasa, Cabang BNI, dan Unit Kerja).

Detail rencana dan langkah kerja terdapat di [NEXT_TASK.md](file:///C:/Projects/Projek-akhir/docs/agent-context/NEXT_TASK.md).
