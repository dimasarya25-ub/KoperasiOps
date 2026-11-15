# PROJECT CONTEXT — Gambaran Menyeluruh Project KoperasiOps

> **Status Dokumen:** Baseline Context  
> **Terakhir Diperbarui:** 15 November 2026  
> **Klasifikasi Informasi:** Didukung PRD (`docs/PRD_KoperasiOps (1).md`) dan artefak stakeholder di `docs/references/`.

---

## 1. Latar Belakang & Permasalahan

Koperasi Karyawan BNI (KoperasiOps) mengelola aktivitas operasional harian yang mencakup penyediaan barang persediaan (seperti air mineral, pulpy, teh kotak, ATK) serta penyediaan jasa/layanan operasional (seperti fotocopy) untuk kebutuhan berbagai unit kerja dan cabang/kantor BNI (misalnya BNI KCU Tulungagung, unit Frontliner, PMC 1, PMC 2).

### Masalah Operasional Utama (As-Is):
1. **Pencatatan Manual:** Pengelolaan kartu stok barang masuk, barang keluar, dan saldo akhir masih dilakukan di atas kartu persediaan manual atau rekap spreadsheet lepas.
2. **Potensi Human Error:** Penghitungan sisa kuantitas barang, saldo nilai persediaan, dan kalkulasi tagihan rawan salah hitung.
3. **Pemisahan Harga yang Kompleks:** Transaksi melibatkan dual pricing: **Harga Penagihan BNI** (harga jual yang ditagihkan ke unit/kantor BNI), **Harga Koperasi** (nilai acuan dasar koperasi), dan **Fee KOP** (selisih nilai/komisi koperasi). Pada sistem manual, pencocokan nilai ini memakan waktu.
4. **Alur Penagihan Terpisah:** Bon pemakaian barang dari masing-masing unit/bagian harus dikumpulkan, direkap bulanan, dibuatkan nota tagihan, dan dilampiri surat pengantar resmi secara manual.
5. **Keterlacakan Lemah & Risiko Redundansi:** Rawan terjadi penagihan ganda atas bon yang sama atau bon terselip tanpa ditagihkan.
6. **Tidak Ada Penyimpanan Draft:** Pekerjaan bendahara yang belum selesai sering terputus tanpa mekanisme penyimpanan progres yang aman.

---

## 2. Tujuan Pengembangan Sistem (To-Be)

1. **Digitalisasi Persediaan Terstruktur:** Mencatat mutasi barang masuk (pembelian), keluar (penjualan/pemakaian/pemberian), dan penyesuaian stok secara terpadu melalui ledger.
2. **Kalkulasi Stok & Nilai Otomatis:** Menghitung saldo kuantitas dan nilai kartu stok secara real-time dari riwayat transaksi.
3. **Pemisahan Transaksi Tagihan vs Non-Tagihan:** Mendukung pencatatan barang keluar yang ditagihkan (billable bon) maupun yang tidak dapat ditagihkan (non-billable, seperti pemberian/pemakaian internal).
4. **Snapshot Harga Transaksi:** Mengunci harga penagihan, harga koperasi, dan fee KOP saat transaksi dibuat agar tidak terpengaruh perubahan master harga di kemudian hari.
5. **Penerbitan Dokumen Resmi Siap Cetak (PDF):** Menghasilkan Kartu Persediaan, Rekapitulasi Bon, Nota Tagihan, dan Surat Pengantar Tagihan dengan format baku siap print.
6. **Fitur Draft & Autosave:** Memungkinkan bendahara menyimpan progres pekerjaan sementara dan melanjutkannya kapan saja setelah login kembali.

---

## 3. Target Pengguna & Aktor Sistem

### Pengguna MVP:
- **Bendahara Koperasi (Single Role):**
  - Mengelola data master (kategori, satuan, produk/jasa, cabang/kantor, unit kerja).
  - Mencatat mutasi barang masuk dan keluar.
  - Membuat dan mem-posting bon pemakaian/penjualan.
  - Menyusun draft tagihan dan menerbitkan nota tagihan serta surat pengantar.
  - Mencatat bukti pembayaran/nota kredit dari BNI.
  - Mencetak laporan dan kartu stok.

### Di Luar Cakupan MVP (Non-MVP):
- Portal anggota koperasi (simpan pinjam).
- Hak akses terpisah untuk Unit BNI, Ketua, Pengawas, atau Kasir.
- Sistem approval berjenjang multi-level.
- Aplikasi mobile native.

---

## 4. Ruang Lingkup Sistem & Modul Utama

```
┌────────────────────────────────────────────────────────────────────────┐
│                              KOPERASIOPS                               │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
    ┌───────────────────────────────┼──────────────────────────────┐
    ▼                               ▼                              ▼
┌──────────────────┐    ┌────────────────────────┐    ┌────────────────────────┐
│ 1. MASTER DATA   │    │ 2. PERSEDIAAN (STOCK)  │    │ 3. BON & TRANSAKSI     │
│ - Kategori       │    │ - Saldo Awal           │    │ - Bon Pemakaian Unit   │
│ - Satuan         │    │ - Barang Masuk (Beli)  │    │ - Item Barang & Jasa   │
│ - Produk & Jasa  │    │ - Barang Keluar        │    │ - Dual Price Snapshot  │
│ - Cabang/Kantor  │    │ - Penyesuaian / Opname │    │ - Status Billable      │
│ - Unit Kerja     │    │ - Ledger Mutasi        │    │ - Draft & Autosave     │
└──────────────────┘    └────────────────────────┘    └────────────────────────┘
                                    │
    ┌───────────────────────────────┴──────────────────────────────┐
    ▼                                                              ▼
┌───────────────────────────────┐              ┌───────────────────────────────┐
│ 4. PENAGIHAN & DOKUMEN        │              │ 5. PEMBAYARAN & LAPORAN       │
│ - Seleksi Bon Belum Ditagih   │              │ - Catat Pelunasan/Bukti Transfer│
│ - Kompilasi Invoice Bulanan   │              │ - Status Invoice (Unpaid/Paid)│
│ - Anti-Duplikasi Tagihan      │              │ - Rekapitulasi Tagihan        │
│ - Ekspor PDF (Nota & Surat)   │              │ - Ekspor PDF Kartu Stok       │
└───────────────────────────────┘              └───────────────────────────────┘
```

### Penjelasan Modul:
1. **Master Data:** Menyimpan data produk fisik (dengan inventori) dan produk non-fisik/jasa (layanan fotocopy). Menyimpan entitas cabang/kantor (misal KCU Tulungagung) dan unit kerja (Frontliner, PMC 1, PMC 2).
2. **Persediaan (Inventory Ledger):** Seluruh pergerakan fisik barang dicatat dalam tabel ledger mutasi. Saldo tidak disimpan sebagai angka statis yang bisa diubah manual, melainkan dihitung atau dipelihara secara konsisten dari riwayat transaksi.
3. **Bon & Pemakaian:** Transaksi barang/jasa yang dikeluarkan untuk unit BNI. Menampung status billable (dapat ditagihkan) atau non-billable. Saat bon di-posting, stok fisik berkurang hanya untuk item berjenis barang. Item berjenis jasa tidak memotong stok.
4. **Penagihan (Invoicing):** Mengumpulkan item-item bon berstatus billable dalam suatu periode dan unit/cabang menjadi satu Invoice resmi. Dilengkapi validasi anti-duplikasi agar satu item bon tidak bisa ditagihkan dua kali. Menghasilkan output PDF Nota Tagihan dan Surat Pengantar.
5. **Pembayaran & Laporan:** Mencatat bukti pembayaran/nota kredit dari bank, memperbarui status tagihan, serta menyediakan laporan histori keuangan dan kartu stok siap cetak.

---

## 5. Arsitektur Aplikasi & Rekomendasi Teknis

- **Pola Arsitektur:** Laravel MVC dengan pemisahan logika kompleks ke dalam **Service / Action Classes**.
  - `PostStockTransaction`: Memvalidasi dan memposting mutasi stok dalam database transaction.
  - `CalculateStockBalance`: Kalkulasi saldo stok dari ledger.
  - `PostBon`: Posting bon, mengurangi stok untuk item fisik, mengunci harga snapshot.
  - `CreateInvoiceFromBonItems`: Menyeleksi item billable dan mencegah penagihan ganda.
  - `IssueInvoice`: Mengunci nomor invoice dan tanggal terbit resmi.
  - `GenerateInvoicePdf`, `GenerateInvoiceLetterPdf`, `GenerateInventoryCardPdf`: Generator dokumen PDF.
- **Integritas Transaksi:** Penggunaan Database Transactions (`DB::transaction`) pada seluruh alur mutasi stok dan pembuatan tagihan guna menjamin data atomik dan konsisten.
- **Penyimpanan Snapshot Harga:** Harga Koperasi, Harga Penagihan, dan Fee KOP disimpan langsung di baris detail transaksi (`invoice_items` / `bon_items`), bukan mengambil dinamis dari tabel master produk, guna mencegah rusaknya laporan historis jika harga master berubah.

---

## 6. Struktur Direktori Repository

Repository aktif bertempat di `C:\Projects\Projek-akhir`:

```
C:\Projects\Projek-akhir\
├── .agents\
│   └── skills\              # Antigravity Skills (caveman, design-taste, project-workflow)
├── app\
│   ├── Http\Controllers\   # Controller Laravel
│   ├── Models\             # Model Eloquent (User saat ini)
│   └── Providers\          # Service Providers
├── bootstrap\              # File bootstrap framework
├── config\                 # Konfigurasi aplikasi Laravel
├── database\
│   ├── factories\          # Model factories
│   ├── migrations\         # Migrasi database Laravel
│   └── seeders\            # Seeder database
├── docs\
│   ├── agent-context\      # SYSTEM KNOWLEDGE BASE & CONTEXT ENGINEERING (10 Dokumen)
│   ├── references\         # Bukti stakeholder (kartu stok pdf, foto nota, surat BNI)
│   └── PRD_KoperasiOps (1).md # Master Product Requirements Document
├── public\                 # Web server root
├── resources\
│   ├── css\app.css         # Styling CSS
│   ├── js\app.js           # Frontend scripting
│   └── views\              # Blade template views
├── routes\
│   ├── web.php             # Route aplikasi web
│   └── console.php         # Artisan commands
├── storage\                # Storage log, framework, file upload
├── tests\
│   ├── Feature\            # Feature tests (PHPUnit)
│   └── Unit\               # Unit tests (PHPUnit)
├── .env.example            # Template konfigurasi environment
├── composer.json           # PHP dependencies (Laravel 12 baseline)
├── package.json            # Node/Vite dependencies (Tailwind 4)
└── vite.config.js          # Vite build bundler configuration
```

---

## 7. Batasan & Prinsip Konteks

- **Konteks Bisnis vs Asumsi Teknis:** Konteks bisnis berakar dari bukti nota, kartu stok, dan surat stakeholder asli di `docs/references/`. Asumsi teknis (misal Livewire 4, Laravel 13, pemisahan action classes) adalah arsitektur yang dirancang untuk memenuhi kebutuhan tersebut, bukan fakta dari stakeholder.
- **Kerahasiaan Data:** Tidak boleh ada nomor rekening riil, nama pejabat asli penandatangan, atau kredensial database di dalam dokumentasi agent-context. Gunakan data dummy representatif untuk testing dan seeding.

