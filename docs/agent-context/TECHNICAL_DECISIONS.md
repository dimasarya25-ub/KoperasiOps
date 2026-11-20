# TECHNICAL DECISIONS — Matriks Keputusan & Usulan Teknis KoperasiOps

> **Status Dokumen:** Master Technical Registry (Diperbarui Pasca Tahap 1)  
> **Terakhir Diperbarui:** 15 November 2026  
> **Prinsip Kejujuran Teknis:** Membedakan keputusan resmi (**DECIDED**) yang telah diimplementasikan dari rekomendasi arsitektur (**PROPOSED**) yang menunggu persetujuan fase berikutnya.

---

## 1. Matriks Keputusan Teknis Terkini

| ID | Komponen / Area | Status | Ringkasan Kebijakan | Kondisi Terpasang | Butuh Persetujuan Pengguna? |
|---|---|---|---|---|---|
| **TEC-01** | Runtime PHP | **DECIDED** | Menggunakan PHP 8.2.12 default XAMPP | Aktif di `C:\xampp\php\php.exe` | Tidak (Keputusan Final) |
| **TEC-02** | Framework Backend | **DECIDED** | Mempertahankan Laravel 12.70.2 (tanpa upgrade ke v13) | Aktif di `composer.json` & `lock` | Tidak (Keputusan Final) |
| **TEC-03** | Basis Data Relasional | **DECIDED** | MySQL XAMPP (database `koperasi_ops`) | Migrasi dasar berstatus Ran | Tidak (Telah Dikonfigurasi) |
| **TEC-04** | UI Reactivity | **DECIDED (Ditunda)** | Livewire belum dipasang, ditunda ke tahap interaktif | Belum terpasang | Ya (Saat masuk Tahap 4 / 8) |
| **TEC-05** | UI Styling | **DECIDED** | Tailwind CSS 4 dengan `@tailwindcss/vite` | Terpasang & terkompilasi | Tidak (Aktif) |
| **TEC-06** | Template Engine | **DECIDED** | Blade Template (Guest & App Layouts) | Terpasang di `resources/views` | Tidak (Aktif) |
| **TEC-07** | Version Control | **DECIDED** | Git terhubung ke GitHub `dimasarya25-ub/KoperasiOps` | Terhubung di branch `main` | Tidak (Sudah Terhubung) |
| **TEC-08** | Autentikasi Pengguna | **DECIDED** | Session Auth tunggal (Bendahara), tanpa registrasi | Terpasang & diuji 100% | Tidak (Aktif) |
| **TEC-09** | Testing Framework | **DECIDED** | PHPUnit 11 + `tests/runner.php` | 10 tests lulus 100% | Tidak (Aktif) |
| **TEC-10** | Format Output Dokumen | **DECIDED** | PDF sebagai format utama siap cetak | Belum dipasang | Ya (Saat masuk Phase 6) |
| **TEC-11** | Pola Arsitektur Logika | **DECIDED** | Memisahkan transaksi ke Domain Service (`StockMutationService`, `StockService`) | Terpasang di `app/Services` | Tidak (Selesai Phase 3) |
| **TEC-12** | Integritas Stok Ledger | **DECIDED** | Pure transaction ledger dinamis tanpa kolom `running_balance`, signed arithmetic | Terpasang & diuji 100% | Tidak (Selesai Phase 3) |
| **TEC-13** | Snapshot Harga | **PROPOSED** | Mengunci harga BNI, harga KOP, dan fee di detail transaksi | Belum diimplementasikan | Ya (Untuk Phase 4 & 5) |
| **TEC-14** | Strategi Transaksi DB | **DECIDED** | `DB::transaction(..., 3)`, locking pesimistik row-level, ID ascending lock order | Terpasang & diuji 100% | Tidak (Selesai Phase 3) |
| **TEC-15** | Penyesuaian Stok (Opname) | **DECIDED** | Formula delta fisik dikurangi buku; kanonikal `postStockAdjustment()` dengan alias `adjustStock()` | Terpasang di `StockMutationService` | Tidak (Selesai Phase 3) |

---

## 2. Rincian Implementasi Tahap 1

### TEC-01 & TEC-02: PHP 8.2.12 & Laravel 12.70.2
- Berdasarkan keputusan pengguna terbaru, project difokuskan berjalan stabil di atas runtime PHP default XAMPP (8.2.12) dan framework Laravel 12.70.2. Rencana migrasi ke Laravel 13 dan PHP 8.4 dibatalkan untuk memprioritaskan stabilitas dan kecepatan delivery fitur bisnis.

### TEC-05 & TEC-06: Tailwind CSS 4 & Blade Layouts
- Asset styling telah dibangun menggunakan Vite dengan engine Tailwind CSS 4.
- Layout dibagi dua:
  1. `resources/views/layouts/guest.blade.php`: Layout bersih untuk halaman publik/login.
  2. `resources/views/layouts/app.blade.php`: Shell aplikasi dengan sidebar navigasi responsif, navbar, header profil bendahara, dan notifikasi flash session.

### TEC-08: Autentikasi Bendahara (Single-Role)
- Diimplementasikan melalui `App\Http\Controllers\AuthController`:
  - `showLoginForm`: Menampilkan view form login. Mengalihkan ke dashboard jika sudah login.
  - `login`: Validasi input, pemanggilan `Auth::attempt()`, regenerasi session id, dan pengalihan ke dashboard.
  - `logout`: Invalidate session, regenerate CSRF token, dan pengalihan ke login.
- Rute dilindungi middleware `auth` dan `guest` secara terpisah. Tidak ada antarmuka registrasi publik.
