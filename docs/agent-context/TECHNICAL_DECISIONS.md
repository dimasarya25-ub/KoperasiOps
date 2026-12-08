# TECHNICAL DECISIONS — Matriks Keputusan & Usulan Teknis KoperasiOps

> **Status Dokumen:** Master Technical Registry (Diperbarui Pasca Keputusan `TBD-07`)
> **Terakhir Diperbarui:** 02 Desember 2026
> **Prinsip Kejujuran Teknis:** Membedakan keputusan resmi (**DECIDED**) yang telah diimplementasikan dari rekomendasi arsitektur (**PROPOSED**) yang menunggu persetujuan fase berikutnya.

---

## 1. Matriks Keputusan Teknis Terkini

| ID | Komponen / Area | Status | Ringkasan Kebijakan | Kondisi Terpasang | Butuh Persetujuan Pengguna? |
|---|---|---|---|---|---|
| **TEC-01** | Runtime PHP | **DECIDED** | Menggunakan PHP 8.2.12 default XAMPP | Aktif di `C:\xampp\php\php.exe` | Tidak (Keputusan Final) |
| **TEC-02** | Framework Backend | **DECIDED** | Mempertahankan Laravel 12.70.2 (tanpa upgrade ke v13) | Aktif di `composer.json` & `lock` | Tidak (Keputusan Final) |
| **TEC-03** | Basis Data Relasional | **DECIDED** | MySQL XAMPP (database `koperasi_ops`) | Migrasi dasar berstatus Ran | Tidak (Telah Dikonfigurasi) |
| **TEC-04** | UI Reactivity | **DECIDED (Blade + JS)** | Tetap menggunakan Laravel MVC + Blade + Tailwind CSS 4 + Vanilla JS + Fetch API selektif tanpa Livewire/React/Vue | Blade + Vite aktif (`composer.json` tanpa Livewire) | Tidak (Terkunci untuk Phase 4) |
| **TEC-05** | UI Styling | **DECIDED** | Tailwind CSS 4 dengan `@tailwindcss/vite` | Terpasang & terkompilasi | Tidak (Aktif) |
| **TEC-06** | Template Engine | **DECIDED** | Blade Template (Guest & App Layouts) | Terpasang di `resources/views` | Tidak (Aktif) |
| **TEC-07** | Version Control | **DECIDED** | Git terhubung ke GitHub `dimasarya25-ub/KoperasiOps` | Terhubung di branch `main` | Tidak (Sudah Terhubung) |
| **TEC-08** | Autentikasi Pengguna | **DECIDED** | Session Auth tunggal (Bendahara), tanpa registrasi | Terpasang & diuji 100% | Tidak (Aktif) |
| **TEC-09** | Testing Framework | **DECIDED** | PHPUnit 11 + `tests/runner.php` | 10 tests lulus 100% | Tidak (Aktif) |
| **TEC-10** | Format Output Dokumen | **DECIDED** | PDF sebagai format utama siap cetak | Belum dipasang | Ya (Saat masuk Phase 6) |
| **TEC-11** | Pola Arsitektur Logika | **DECIDED** | Memisahkan transaksi ke Domain Service (`StockMutationService`, `StockService`) | Terpasang di `app/Services` | Tidak (Selesai Phase 3) |
| **TEC-12** | Integritas Stok Ledger | **DECIDED** | Pure transaction ledger dinamis tanpa kolom `running_balance`, signed arithmetic | Terpasang & diuji 100% | Tidak (Selesai Phase 3) |
| **TEC-13** | Dual Price Snapshot | **DECIDED** | Mengunci harga satuan jual/penagihan (`selling_price`), acuan koperasi (`cooperative_price`), dan fee di level baris `sale_items` | Ditetapkan untuk Phase 4 | Tidak (Keputusan Final) |
| **TEC-14** | Strategi Transaksi DB & Batas Terluar | **DECIDED** | Outermost transaction boundary pada `SalePostingService` via `DB::transaction(..., 3)` dengan auto-commit (dilarang commit manual), penanganan retry deadlock, dan locking pesimistik row-level | Ditetapkan untuk Phase 4 | Tidak (Keputusan Final) |
| **TEC-15** | Penyesuaian Stok (Opname) | **DECIDED** | Formula delta fisik dikurangi buku; kanonikal `postStockAdjustment()` dengan alias `adjustStock()` | Terpasang di `StockMutationService` | Tidak (Selesai Phase 3) |
| **TEC-16** | Arsitektur Tabel Penjualan & Bon | **DECIDED** | Menggunakan satu pasang tabel terpadu (`sales` dan `sale_items`) dengan discriminator `transaction_type` ('bon' vs 'direct'), FK `restrictOnDelete()`, dan Single Source of Truth `billing_status` di baris detail | Ditetapkan untuk Phase 4 | Tidak (Keputusan Final) |
| **TEC-17** | Integrasi Stok Penjualan Atomik | **DECIDED** | Memotong stok via `StockMutationService` (tipe: `sale`, arah: `out`) bergabung ke transaksi terluar, penguncian pesimistik `product_id ASC`, dan sinkronisasi `transaction_at` presisi identik tanggal dengan `transaction_date` | Ditetapkan untuk Phase 4 | Tidak (Keputusan Final) |
| **TEC-18** | Aritmatika Keuangan Desimal Aman & Dynamic Overflow Guard | **DECIDED** | Perhitungan uang wajib menggunakan `bcmath` skala 2; validasi dinamis `bcmul` dan `bcadd` terhadap batas kolom `DECIMAL(15,2)` (Rp 9.999.999.999.999,99) pada subtotal dan total header | Ditetapkan untuk Phase 4 | Tidak (Keputusan Final) |
| **TEC-19** | Penomoran Concurrency-Safe Monotonik | **DECIDED** | Penomoran resmi internal transaksi `sale_number` (format: `BON-YYYYMM-XXXX`) dialokasikan saat posting menggunakan sequence table `sale_number_sequences` di dalam transaksi InnoDB yang sama, bersifat collision-safe dan monotonically increasing per tipe & periode; terpisah dari `physical_bon_number` pemohon (TBD-09) dan nomor Nota Tagihan `invoices.invoice_number` Phase 5 (TBD-07) | Ditetapkan untuk Phase 4 | Tidak (Keputusan Final) |
| **TEC-20** | Anti-Duplikasi Produk Baris Tunggal | **DECIDED** | Menegakkan larangan duplikasi produk per transaksi melalui database constraint `UNIQUE KEY uq_sale_items_sale_product (sale_id, product_id)` dan validasi FormRequest/Service | Ditetapkan untuk Phase 4 | Tidak (Keputusan Final) |
| **TEC-21** | Scope Direct Sales | **DECIDED** | Direct Sales diisolasi di luar MVP Phase 4 (hanya dipersiapkan di enum skema tanpa UI, posting route, alur kas, atau alur pembatalan operasional) | Ditetapkan untuk Phase 4 | Tidak (Keputusan Final) |
| **TEC-22** | Hirarki Penguncian Pembatalan Multi-Item | **DECIDED** | Pembatalan Bon mengunci `Product` secara terurut menaik (`product_id ASC`) sebelum mengunci dan membalik `StockMutation`, dengan proteksi seluruh item wajib `unbilled` dan all-or-nothing rollback | Ditetapkan untuk Phase 4 | Tidak (Keputusan Final) |
| **TEC-23** | Validasi Kondisional Data Bon | **DECIDED** | Field `branch_id`, `work_unit_id`, `pic_name`, dan `transaction_at` bersifat nullable saat draft untuk autosave progres, namun divalidasi ketat dan wajib terisi aktif saat posting | Ditetapkan untuk Phase 4 | Tidak (Keputusan Final) |
| **TEC-24** | Resolusi Relasional Multi-Unit Billing | **DECIDED** | Agregasi penagihan bulanan Phase 5 menyelesaikan identitas unit kerja secara navigasi relasional (`invoice_items -> sale_items -> sales -> work_units`); dilarang mengandalkan kolom bebas `sale_items.notes` | Ditetapkan untuk Phase 4 & 5 | Tidak (Keputusan Final) |
| **TEC-25** | Konfigurasi Parameter Dokumen Cetak | **DECIDED** | Informasi rekening BNI (`045342771`), pejabat penandatangan (`HADI SOERJANTO / MGR`), dan format nota dikelola melalui konfigurasi aplikasi / database setting daripada hardcode permanen | Ditetapkan untuk Phase 4–6 | Tidak (Keputusan Final) |
| **TEC-26** | Standar Timezone Operasional (Option B) | **DECIDED** | Application & PHP runtime timezone = `Asia/Jakarta` (`APP_TIMEZONE`), MySQL session timezone = `+07:00` (`DB_TIMEZONE`), operational `DATETIME` = wall-clock `Asia/Jakarta`, input `datetime-local` = WIB; konversi eksplisit wajib bila kelak ada integrasi eksternal berbasis UTC | Aktif di `config/app.php`, `config/database.php`, `.env`, `.env.example` (M4.2.10) | Tidak (Keputusan Final) |
| **TEC-27** | Penomoran Dokumen Penagihan Manual & Registry Tahunan (`TBD-07`) | **DECIDED & IMPLEMENTED (02 Des 2026)** | Format baku `TLA/KSC/001`–`TLA/KSC/999` (prefix `TLA/KSC/`, 3 digit manual oleh Bendahara, boleh melompat, operasional 2027 mulai dari `001`), periode Jan–Des per tahun dokumen (`invoice_date`), shared annual registry lintas Nota Tagihan & Surat Pengantar dengan `UNIQUE(document_year, sequence_number)`, reset `001` pada tahun berikutnya, immutable; migrasi additive `2026_12_02_000001` & `000002` mempertahankan migrasi lama & backfill historis 2026 tanpa `126` | Aktif di `DocumentNumberRegistry`, `DocumentNumberService::claimManualNumber()`, `InvoiceIssuanceService`, `IssueInvoiceRequest`, `show.blade.php`, `billing-ui.js`; terverifikasi PHPUnit (`384 tests`) & MySQL terisolasi | Tidak (Keputusan Final & Selesai) |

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
