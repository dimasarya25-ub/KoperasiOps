# NEXT TASK — Panduan Tugas Berikutnya KoperasiOps

> **Status Dokumen:** Actionable Handover Task (Persiapan Tahap 2: Master Data)  
> **Terakhir Diperbarui:** 15 November 2026  
> **Target Pelaksana:** Agent / Pengembang berikutnya yang melanjutkan sesi ini.

---

## 1. Terakhir Berhenti di Mana?

Pekerjaan **Tahap 1 — System Foundation** telah selesai 100% dan teruji:
- Autentikasi sesi bendahara tunggal (`AuthController`, form login, proteksi rute, dan logout) telah aktif.
- Layouts responsif (`layouts/app.blade.php`, `layouts/guest.blade.php`, sidebar, navbar) telah terpasang.
- Dashboard awal (`dashboard.blade.php`) dengan kartu metrik placeholder telah terpasang.
- Asset frontend Tailwind CSS 4 berhasil dikompilasi via Vite (`public/build/`).
- 10 test (29 assertions) pada test suite lulus 100% via `tests/runner.php`.
- **Tidak ada push ke GitHub yang dilakukan tanpa izin.**

---

## 2. Tujuan Pekerjaan Berikutnya

Melangkah ke **Phase 2 — Master Data** setelah review dan persetujuan pengguna:

1. **Perancangan Skema Database Master Data:**
   - Tabel `categories` (Kategori produk/barang).
   - Tabel `units` (Satuan barang: pcs, dus, galon, rim, pack).
   - Tabel `products` (Produk barang fisik ber-inventori vs layanan jasa seperti fotocopy).
   - Tabel `branches` (Cabang/Kantor BNI, misal: BNI KCU Tulungagung).
   - Tabel `departments` / `work_units` (Unit kerja BNI, misal: Frontliner, PMC 1, PMC 2).
2. **Penyusunan Migration & Model Eloquent:**
   - Relasi antar model, validasi data, dan soft deletes untuk mencegah rusaknya relasi historis.
3. **Penyusunan Antarmuka CRUD:**
   - Halaman daftar, form tambah, dan edit master data di dalam shell layout aplikasi.
4. **Seeding Master Data Awal:**
   - Data referensi awal non-sensitif berbasis dokumen stakeholder.

---

## 3. Langkah Kerja yang Harus Dijalankan (Saat Phase 2 Disetujui)

### Langkah 1: Pengajuan Implementation Plan Phase 2
- Ajukan rancangan skema tabel dan kolom master data kepada pengguna untuk ditinjau.
- Tunggu konfirmasi penamaan kolom dan relasi.

### Langkah 2: Pembuatan Migration & Model
- Jalankan artisan make model/migration untuk masing-masing entitas:
  ```powershell
  php artisan make:model Category -m
  php artisan make:model Unit -m
  php artisan make:model Product -m
  php artisan make:model Branch -m
  php artisan make:model WorkUnit -m
  ```

### Langkah 3: Eksekusi Migrasi & Controller CRUD
- Susun form request validasi dan controller terkait.
- Buat views master data di `resources/views/master/`.

### Langkah 4: Pengujian & Dokumentasi
- Buat feature test pengujian validasi dan penyimpanan master data.
- Perbarui dokumentasi di `docs/agent-context/`.

---

## 4. Apa yang DILARANG Dilakukan?

> [!CAUTION]
> 1. **Dilarang** memulai implementasi Phase 2 sebelum Phase 1 direview dan disetujui pengguna.
> 2. **Dilarang** menjalankan perintah destruktif seperti `migrate:fresh` atau `db:wipe`.
> 3. **Dilarang** melakukan `git push` ke GitHub tanpa instruksi eksplisit pengguna.
> 4. **Dilarang** memasukkan data sensitif stakeholder (rekening riil, nama pejabat asli) ke seeder master data.

---

## 5. Kapan Harus Berhenti & Meminta Review Pengguna?

Agent wajib berhenti sekarang dan menunggu persetujuan pengguna atas laporan penyelesaian Tahap 1 sebelum melanjutkan ke Tahap 2.
