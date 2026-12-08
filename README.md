# KoperasiOps

**KoperasiOps** adalah aplikasi web internal untuk membantu digitalisasi proses operasional **Koperasi Pegawai Swadharma BNI Tulungagung**. Aplikasi ini dirancang untuk membantu Bendahara koperasi dalam mengelola data master, persediaan barang, serta pencatatan transaksi Bon barang maupun jasa secara terstruktur dan terlacak.

> **Catatan Batasan Sistem:** KoperasiOps bukan aplikasi *core banking*, bukan sistem akuntansi penuh, dan bukan aplikasi perbankan milik BNI.

---

## Tujuan Utama

- Mengelola data master produk, layanan jasa, kategori, satuan, cabang, unit kerja, dan supplier.
- Mencatat persediaan serta pergerakan stok barang fisik berbasis ledger.
- Mencatat transaksi Bon barang maupun jasa per unit kerja.
- Mengurangi pekerjaan rekapitulasi manual oleh Bendahara.
- Menyiapkan fondasi data untuk proses penagihan berdasarkan Bon.
- Meningkatkan akurasi perhitungan, konsistensi data, dan keterlacakan riwayat transaksi.

**Pengguna Utama MVP:** Bendahara Koperasi.

---

## Fitur Utama

### 1. Fitur Selesai & Aktif

- **Autentikasi & Dashboard Operasional (Phase 1)**
  - Login dan logout Bendahara berbasis sesi Laravel (`AuthController`).
  - Proteksi seluruh rute operasional menggunakan middleware `auth`.
  - Dashboard ringkasan statistik Master Data (`/dashboard`) dengan layout responsif.

- **Master Data (Phase 2)**
  - Manajemen CRUD untuk **Kategori**, **Satuan (Unit)**, **Cabang BNI**, **Unit Kerja BNI**, **Supplier**, serta **Produk & Layanan** (`goods` untuk barang fisik dan `service` untuk layanan jasa).
  - *Deletion guard* relasional (`withTrashed()`) untuk mencegah penghapusan data yang masih berelasi dengan transaksi atau entitas anak.
  - Dukungan *Soft Deletes*, halaman **Trash**, serta alur **Restore**.

- **Manajemen Persediaan / Inventory Ledger (Phase 3)**
  - Pencatatan mutasi stok berbasis *immutable ledger* (`stock_mutations`) dengan perhitungan saldo dinamis (*running balance*).
  - **Stock Overview** dengan indikator stok minimum (*low-stock alert*).
  - **Initial Stock** (inisialisasi saldo awal), **Stock In** (pembelian tunggal & *batch*), **Stock Out** (pemakaian internal & donasi), dan **Stock Adjustment** (opname fisik).
  - Pembatalan mutasi melalui mekanisme **Reversal** (*contra-entry*), **Riwayat Mutasi**, dan **Kartu Stok** kronologis per produk.

- **Penjualan & Transaksi Bon (Phase 4)**
  - Manajemen siklus hidup Bon: `draft` → `posted` → `cancelled`.
  - Penomoran otomatis internal yang aman terhadap konkurensi (`BON-YYYYMM-XXXX`).
  - Pembuatan dan pengeditan draft Bon dengan manajemen item dinamis, pencarian unit kerja berbasis JSON (*Fetch API*), dan pratinjau kalkulasi presisi.
  - Posting Bon yang otomatis memotong stok barang fisik (`goods`) melalui ledger persediaan, sementara layanan jasa (`service`) tetap tercatat tanpa mutasi stok.
  - Pembatalan Bon berstatus `posted` yang otomatis melakukan *reversal* mutasi stok terkait.
  - Penyimpanan *snapshot* harga (`selling_price`, `cooperative_price`, `fee_amount`) dan nama satuan pada setiap baris item.

### 2. Selesai Tahap MVP & Menunggu Keputusan Lanjutan (`TBD`)

- **Penagihan / Billing (Phase 5 — `COMPLETE & ACCEPTED`):**
  - **Sudah Selesai (P5.1–P5.5 — Schema, Domain Services, HTTP Layer, UI MVP & Acceptance):**
    - Skema tabel additive (`document_number_sequences`, `invoices`, `invoice_items`) dan model Eloquent (`DocumentNumberSequence`, `Invoice`, `InvoiceItem`).
    - Keputusan arsitektural final MVP: **Whole-Bon Billing** (satu Bon wajib ditagihkan utuh ke satu invoice) dan **Alt 3B — Lock-on-Issue** (draft tidak memiliki klaim aktif; klaim `active_sale_item_id = sale_item_id` dibuat atomik saat issuance dengan perlindungan unique constraint DB; konflik issuance menyebabkan rollback penuh).
    - Layanan domain inti (`InvoiceCandidateQueryService`, `InvoiceFinancialCalculator`, `InvoiceDraftService`, `DocumentNumberService`, `SaleBillingStatusProjector`, `InvoiceIssuanceService`), HTTP boundary (7 FormRequests, 4 Controllers, 12 rute `billing.*` terproteksi `auth` tanpa kontrol user terhadap `sequence_key`/`sequence_period`), dan UI MVP minimalis (Kandidat Tagihan, Daftar Invoice, Buat/Edit Draft, Detail Invoice & HTML Preview internal, pelestarian nilai `NULL` sebagai `—`).
    - **Penomoran Dokumen Resmi (`TBD-07` `DECIDED & IMPLEMENTED` — 02 Desember 2026):** Penomoran manual 3 digit **`TLA/KSC/001`–`TLA/KSC/999`** (boleh melompat, operasional 2027 mulai `001`, shared annual registry `document_number_registries` periode Januari–Desember lintas Nota Tagihan & Surat Pengantar, serta unique gabungan tahunan `invoices.document_year + invoice_number`).
  - **Belum Dibuat / Terbuka (`TBD`):** Pembatalan/void invoice (`TBD-11`), aturan Fee KOP layanan jasa (`TBD-08`), konfirmasi formal multi-invoice (`TBD-P5-A`), serta fitur lanjutan Phase 6–7 (surat pengantar, pembayaran).

### 3. Tahap Berikutnya & Direncanakan

- **Generator Dokumen PDF & Surat Pengantar (Phase 6 — P6.1 Selesai; Fitur Lanjutan Ditunda sebagai Future Scope)**
  - **Selesai (`P6.1`):** Cetak dan unduh PDF **Nota Tagihan** standar internal (`A4 Landscape`, berbasis snapshot `Invoice` & `InvoiceItem` khusus status `issued` menggunakan `barryvdh/laravel-dompdf`, memuat Harga BNI, Harga Koperasi, Fee KOP, unit kerja per item, serta Terbilang Rupiah).
  - **Ditunda (`Future Scope` / Menunggu Keputusan `TBD`):** Surat Pengantar PDF, variasi nota eksternal BNI, Kartu Persediaan PDF, arsip PDF permanen, dan konfigurasi rekening/pejabat (`TBD-17`/`TBD-18`).
- **Pencatatan Pembayaran & Pelunasan (Phase 7)** — belum diimplementasikan.
- **Autosave Draft Lanjutan & Audit Trail Lengkap (Phase 8)** — belum diimplementasikan *(draft dasar transaksi Bon sudah tersedia di Phase 4)*.
- **Testing & QA End-to-End Lanjutan (Phase 9)** — belum diimplementasikan.

---

## Technology Stack

| Lapisan | Teknologi |
|---|---|
| **Backend** | PHP `^8.2` (diuji pada `8.2.12`), Laravel Framework `^12.0` (`12.70.2`), ekstensi PHP `bcmath` |
| **Database** | MySQL / MariaDB (pengembangan lokal via XAMPP, timezone `+07:00`, `ONLY_FULL_GROUP_BY` aktif); SQLite `:memory:` untuk suite pengujian PHPUnit |
| **Frontend** | Laravel Blade, Tailwind CSS `^4.0.0` (`@tailwindcss/vite`), Vite `^7.0.7`, Vanilla JavaScript (ES Modules & Fetch API selektif) |
| **Testing & Tooling** | PHPUnit `^11.5.50`, Laravel Pint, Laravel Pail, Concurrently |

---

## Alur Kerja Aplikasi

```text
Master Data ──► Persediaan (Inventory) ──► Transaksi Bon (Sales) ──► Penagihan (Billing)*
```

1. **Master Data:** Bendahara menyiapkan data kategori, satuan, cabang, unit kerja, supplier, dan katalog produk/jasa.
2. **Persediaan:** Bendahara mencatat saldo awal dan mutasi stok barang masuk/keluar/penyesuaian pada ledger persediaan.
3. **Transaksi Bon:** Bendahara membuat draft Bon untuk unit kerja, memeriksa rincian barang/jasa, lalu mem-posting Bon sehingga stok barang fisik terpotong otomatis.
4. **Penagihan *(MVP P5.1–P5.5 Selesai; Cancellation `TBD-11`, PDF & Pembayaran Belum Dibuat)*:** Bon yang berstatus `posted` dan belum ditagihkan direkap secara utuh (*Whole-Bon Billing*), disusun pada draft, ditinjau lewat HTML Preview internal, lalu diklaim atomik saat issuance (*Alt 3B Lock-on-Issue*) menjadi tagihan per cabang.

---

## Status Proyek

| Fase | Nama Fase | Status |
|---|---|---|
| Phase 1 | System Foundation | Selesai |
| Phase 2 | Master Data | Selesai |
| Phase 3 | Inventory | Selesai |
| Phase 4 | Sales & Bon | Selesai |
| Phase 5 | Billing | Selesai & Accepted (`P5.1–P5.5` + enhancement `TBD-07` Selesai); `TBD-08`/`11`/`P5-A` menunggu konfirmasi |
| Phase 6 | Document Generator PDF | P6.1 Selesai (PDF Nota Tagihan standar internal `issued` — menunggu evaluasi); audit UI/UX (`docs/ui-ux-audit.md`) selesai; fitur lanjutan (`P6.2+`) ditunda |
| Phase 7–9 | Payment, Draft & History, Testing & QA | Direncanakan |

---

## Persyaratan Sistem

- **PHP** `>= 8.2` dengan ekstensi standar Laravel, `pdo_mysql`, dan `bcmath`
- **Composer**
- **MySQL** atau **MariaDB**
- **Node.js** dan **NPM**

---

## Instalasi & Setup Lokal

1. **Clone repository**
   ```bash
   git clone https://github.com/dimasarya25-ub/KoperasiOps.git
   cd KoperasiOps
   ```

2. **Install dependency PHP (Composer)**
   ```bash
   composer install
   ```

3. **Salin file konfigurasi environment**
   ```bash
   cp .env.example .env
   ```
   *(Pada Windows Command Prompt, gunakan `copy .env.example .env`)*

4. **Generate application key**
   ```bash
   php artisan key:generate
   ```

5. **Konfigurasi database dan akun Bendahara di `.env`**

   Sesuaikan koneksi MySQL lokal Anda pada `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=koperasi_ops
   DB_USERNAME=root
   DB_PASSWORD=
   DB_TIMEZONE=+07:00
   ```
   Tambahkan kredensial awal untuk `BendaharaSeeder` (wajib diisi sebelum menjalankan seeder):
   ```env
   BENDAHARA_PASSWORD=isi_password_lokal_anda
   BENDAHARA_EMAIL=bendahara@koperasiops.local
   BENDAHARA_NAME="Bendahara Koperasi"
   ```

6. **Jalankan migrasi dan seeder**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
   > `DatabaseSeeder` memanggil `BendaharaSeeder` yang akan gagal dengan aman apabila `BENDAHARA_PASSWORD` belum diisi di `.env`.

7. **Install dependency frontend & build aset**
   ```bash
   npm install
   npm run build
   ```

8. **Jalankan server pengembangan**
   ```bash
   php artisan serve
   ```
   Aplikasi dapat diakses melalui `http://127.0.0.1:8000`.

---

## Perintah Pengembangan (Development Commands)

| Perintah | Kegunaan |
|---|---|
| `php artisan serve` | Menjalankan server pengembangan lokal Laravel |
| `npm run dev` | Menjalankan Vite dev server untuk kompilasi aset secara *real-time* |
| `npm run build` | Mengompilasi aset produksi Tailwind CSS & JavaScript ke `public/build/` |
| `composer run dev` | Menjalankan `php artisan serve`, queue listener, log Pail, dan `npm run dev` secara bersamaan |
| `php tests/runner.php` | Menjalankan seluruh test suite PHPUnit melalui runner proyek |
| `composer run test` | Membersihkan cache konfigurasi lalu menjalankan `php artisan test` |

---

## Struktur Proyek

```text
├── app/
│   ├── Exceptions/          # Custom domain exceptions untuk modul Sales/Bon
│   ├── Http/
│   │   ├── Controllers/     # Controller Auth, Master, Inventory, Sales, dan Billing
│   │   └── Requests/        # FormRequest validasi input per modul
│   ├── Models/              # Model Eloquent (User, Product, StockMutation, Sale, SaleItem, Invoice, InvoiceItem, dll.)
│   └── Services/            # Domain services Phase 3–5 (StockService, Sale*Service, Invoice*Service, DocumentNumberService, dll.)
├── database/
│   ├── migrations/          # Skema tabel Users, Master Data, Inventory, Sales, dan fondasi tabel Billing (P5.1)
│   └── seeders/             # DatabaseSeeder & BendaharaSeeder
├── docs/                    # Dokumen discovery, technical design, dan agent-context
├── resources/
│   ├── js/                  # Entrypoint app.js, skrip modular form Sales/Bon, dan modul UI Billing
│   └── views/               # Template Blade (auth, dashboard, master, inventory, sales, billing, layouts)
├── routes/
│   └── web.php              # Definisi rute web aplikasi yang terproteksi auth
└── tests/
    ├── Feature/             # Pengujian fitur & integrasi per modul
    ├── Unit/                # Pengujian unit logika kalkulasi & kontrak service
    └── runner.php           # Test runner CLI proyek
```

---

## Aturan Bisnis & Integritas Data

- **Draft Tidak Memengaruhi Stok:** Transaksi Bon berstatus `draft` tidak membuat mutasi persediaan dan dapat diubah atau dihapus sebelum diposting.
- **Posting Bon Mengikat Ledger Stok:** Saat Bon diposting, item barang fisik (`goods`) otomatis mengurangi stok pada `stock_mutations` (dan ditolak jika saldo tidak mencukupi), sedangkan item jasa (`service`) tidak membuat mutasi stok.
- **Snapshot Harga & Satuan:** Harga penagihan, harga koperasi, selisih fee, dan nama satuan dibekukan pada baris transaksi (`sale_items`) sehingga perubahan data master di kemudian hari tidak mengubah nilai transaksi historis.
- **Keterlacakan Data Historis:** Mutasi stok bersifat *immutable* (pembatalan dilakukan melalui *contra-entry reversal*), master data dilindungi *soft delete* serta *deletion guard*, dan Bon yang telah `posted` atau `cancelled` tidak dapat dihapus.
- **Aturan Whole-Bon & Lock-on-Issue Billing:** Satu Bon wajib ditagihkan secara utuh ke dalam satu invoice tanpa dipecah. Draft tidak memiliki klaim aktif (`active_sale_item_id = NULL`), klaim dibuat atomik saat issuance (`active_sale_item_id = sale_item_id`), konflik menyebabkan rollback penuh, dan klaim hanya dilepaskan melalui mekanisme pembatalan yang disetujui.

---

## Catatan Keamanan

- **Jangan pernah** membagikan atau mengunggah file `.env`, `APP_KEY`, kredensial database, `BENDAHARA_PASSWORD`, nomor rekening, atau informasi sensitif lainnya ke repository publik.
- **Jangan** menyimpan data stakeholder nyata (seperti data transaksi asli atau informasi pribadi pegawai) ke dalam seeder atau data demo publik.

---

## Roadmap & Pengembangan Mendatang

Pengembangan berikutnya difokuskan secara bertahap sesuai prioritas operasional:

1. **Phase 5 — Billing Lanjutan (Opsional `TBD`):** Penyelesaian `TBD-08`, `TBD-11` (void/cancellation), dan `TBD-P5-A` apabila disepakati stakeholder *(keputusan `TBD-07` sudah selesai diimplementasikan)*.
2. **Phase 6 — Document Generator (`P6.1` Selesai):** PDF Nota Tagihan standar internal sudah tersedia untuk invoice `issued`; implementasi Surat Pengantar PDF (`P6.2+`), variasi eksternal, serta evaluasi Kartu Persediaan PDF menunggu evaluasi dan keputusan `TBD`.
3. **Phase 7 — Payment:** Pencatatan pembayaran dan status pelunasan tagihan.
4. **Phase 8–9 — Draft & History serta Testing & QA:** Penyempurnaan histori audit dan pengujian end-to-end menyeluruh.

---

## Repository & Lisensi

- **Repository:** [https://github.com/dimasarya25-ub/KoperasiOps.git](https://github.com/dimasarya25-ub/KoperasiOps.git)
- **Lisensi:** Informasi lisensi proyek KoperasiOps belum ditentukan (belum terdapat file `LICENSE` khusus pada root repository; metadata `"license": "MIT"` pada `composer.json` berasal dari skeleton awal Laravel).
