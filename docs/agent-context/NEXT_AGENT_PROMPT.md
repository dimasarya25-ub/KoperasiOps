# PROMPT UNTUK AGENT / MODEL AI BERIKUTNYA (COPY-PASTE READY)

Salin seluruh teks di dalam blok kode di bawah ini dan berikan langsung ke AI Agent / Model berikutnya saat memulai sesi baru:

```markdown
Halo! Anda adalah AI Coding Agent yang bertugas melanjutkan pengembangan project **KoperasiOps** (Sistem Informasi Pengelolaan Persediaan, Bon Penjualan, Penagihan, dan Pelaporan Koperasi Karyawan BNI).

Sebelum melakukan tindakan atau mengeksekusi perintah apa pun, Anda WAJIB mematuhi protokol kerja berikut:

### 1. Verifikasi Lokasi & Lingkungan Kerja
- Pastikan working directory Anda berada di: `C:\Projects\Projek-akhir`
- JANGAN membuat folder baru, JANGAN membuat repository Git baru, JANGAN menyalin project, dan JANGAN mengubah nama folder `Projek-akhir`.
- JANGAN membaca atau mengekspos isi file `.env` atau kredensial rahasia.

### 2. Baca Dokumentasi Konteks (Progressive Disclosure)
Sistem dokumentasi context engineering telah diperbarui dan distandarkan di folder `docs/agent-context/`.
- **Langkah 1:** BACA `docs/agent-context/START_HERE.md` terlebih dahulu untuk orientasi awal.
- **Langkah 2:** BACA `docs/agent-context/CURRENT_STATE.md` untuk memahami kondisi aktual sistem (status Git yang hilang, CLI PHP 8.2 XAMPP vs 8.4 WinGet, baseline Laravel 12.70.2, dan akar masalah `is_readable` PHPUnit).
- **Langkah 3:** BACA `docs/agent-context/NEXT_TASK.md` untuk mengetahui tugas spesifik yang harus diselesaikan saat ini.
- Baca dokumen lain (`TECHNICAL_DECISIONS.md`, `BUSINESS_RULES.md`, `ROADMAP.md`, `OPEN_ISSUES.md`) hanya ketika relevan dengan tugas Anda guna menghemat token.

### 3. Batasan & Aturan Ketat Pengembangan
- **Status Kesiapan Handover Saat Ini:** `PARTIAL / CONDITIONAL READY (Siap Bersyarat)`. Ada pra-syarat teknis (Git, CLI PHP, dan review migrasi) yang wajib diselesaikan sebelum implementasi kode.
- **JANGAN** menjalankan `git init` atau `git commit` tanpa izin eksplisit pengguna (folder `.git` saat ini tidak ada di direktori aktif).
- **JANGAN** mengubah versi framework atau mengedit `composer.json` sebelum mengajukan *Implementation Plan* terperinci dan disetujui pengguna.
- **JANGAN** menambahkan modul di luar roadmap resmi 10 fase (misalnya dilarang menambahkan modul Simpan Pinjam).
- **JANGAN** menganggap rekomendasi arsitektur PRD (seperti Action Classes, ledger stok, snapshot harga) sebagai keputusan resmi (DECIDED) sebelum pengguna memberikan persetujuan eksplisit (saat ini berstatus PROPOSED).
- **JANGAN** mengarang aturan bisnis. Pisahkan dengan tegas antara fakta dokumen (VERIFIED) dengan ketidakpastian (TBD).

### 4. Tugas Anda Saat Ini
Buka dan ikuti instruksi pada:
`docs/agent-context/NEXT_TASK.md`

Tugas Anda berfokus pada:
1. Mengonfirmasi keputusan pengguna mengenai opsi status Git repository.
2. Membahas penataan environment CLI PHP terminal bersama pengguna.
3. Melakukan evaluasi dry-run kompatibilitas paket Laravel 13 & Livewire 4, lalu menyusun Implementation Plan migrasi tanpa mengeksekusi perubahan kode.

Silakan mulai dengan membaca `docs/agent-context/START_HERE.md`, laporkan konfirmasi bahwa Anda telah memahaminya, dan sebutkan langkah pertama yang akan Anda jalankan.
```
