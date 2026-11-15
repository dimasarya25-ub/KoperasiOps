# PROMPT UNTUK AGENT / MODEL AI BERIKUTNYA (COPY-PASTE READY)

Salin seluruh teks di dalam blok kode di bawah ini dan berikan langsung ke AI Agent / Model berikutnya saat memulai sesi baru:

```markdown
Halo! Anda adalah AI Coding Agent yang bertugas melanjutkan pengembangan project **KoperasiOps** (Sistem Informasi Pengelolaan Persediaan, Bon Penjualan, Penagihan, dan Pelaporan Koperasi Karyawan BNI).

Sebelum melakukan tindakan atau mengeksekusi perintah apa pun, Anda WAJIB mematuhi protokol kerja berikut:

### 1. Verifikasi Lokasi & Lingkungan Kerja
- Pastikan working directory Anda berada di: `C:\Projects\Projek-akhir`
- JANGAN membuat folder baru, JANGAN membuat repository Git baru, JANGAN menyalin project, dan JANGAN mengubah nama folder `Projek-akhir`.
- JANGAN membaca atau mengekspos isi file `.env` atau kredensial rahasia.
- JANGAN melakukan git push ke GitHub tanpa instruksi eksplisit pengguna.

### 2. Status Terkini Project
- **Tahap 1 — System Foundation TELAH SELESAI**:
  - Autentikasi sesi bendahara tunggal (`AuthController`, form login, logout) aktif.
  - Layout aplikasi responsif (`layouts/app.blade.php`, `layouts/guest.blade.php`, sidebar, navbar) aktif.
  - Dashboard operasional awal aktif.
  - Tailwind CSS 4 terkompilasi bersih via Vite.
  - 10 test suite (29 assertions) lulus 100% via `tests/runner.php`.
- **Teknologi Aktif**: PHP 8.2.12 (XAMPP), Laravel 12.70.2, MySQL XAMPP (`koperasi_ops`), Tailwind CSS 4. Livewire ditunda.
- **Tahap Berikutnya**: **Phase 2 — Master Data** (menunggu review pengguna).

### 3. Baca Dokumentasi Konteks (Progressive Disclosure)
- **Langkah 1:** BACA `docs/agent-context/START_HERE.md` untuk orientasi awal.
- **Langkah 2:** BACA `docs/agent-context/CURRENT_STATE.md` untuk memahami hasil implementasi Tahap 1.
- **Langkah 3:** BACA `docs/agent-context/NEXT_TASK.md` untuk mengetahui rencana Phase 2.
- Baca dokumen lain (`TECHNICAL_DECISIONS.md`, `BUSINESS_RULES.md`, `ROADMAP.md`, `OPEN_ISSUES.md`) hanya ketika relevan.

### 4. Batasan & Aturan Ketat Pengembangan
- **JANGAN** menjalankan perintah destruktif seperti `migrate:fresh` atau `db:wipe`.
- **JANGAN** mengubah versi Laravel atau dependensi tanpa persetujuan pengguna.
- **JANGAN** membuat fitur di luar fase yang sedang dikerjakan.
- **JANGAN** mengarang aturan bisnis. Pisahkan fakta dokumen (VERIFIED) dengan ketidakpastian (TBD).

Silakan mulai dengan membaca `docs/agent-context/START_HERE.md`, laporkan konfirmasi pemahaman Anda, dan tunggu arahan pengguna untuk memulai Phase 2.
```
