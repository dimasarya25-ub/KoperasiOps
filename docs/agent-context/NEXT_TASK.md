# NEXT TASK — Panduan Tugas Berikutnya KoperasiOps

> **Status Dokumen:** Actionable Handover Task (Persiapan Tahap 3: Persediaan & Ledger Mutasi Stok)
> **Terakhir Diperbarui:** 17 November 2026
> **Target Pelaksana:** Agent / Pengembang berikutnya yang melanjutkan sesi ini.

---

## 1. Terakhir Berhenti di Mana?

Pekerjaan **Tahap 2 — Master Data** telah selesai 100% dan teruji:
- Enam modul Master Data telah diimplementasikan:
  1. `products` (Katalog barang fisik `goods` dan layanan jasa `service`, penegakan `min_stock` backend, tanpa struktur harga yang masih TBD).
  2. `categories` (Kategori produk).
  3. `units` (Satuan hitung, murni dengan `name` dan `symbol`, tanpa kolom code).
  4. `branches` (Cabang/Kantor BNI).
  5. `work_units` (Unit Kerja BNI dengan dual composite unique `branch_id + name` dan `branch_id + code`).
  6. `suppliers` (Pemasok / Rekanan distributor).
- **Deletion Guard with SoftDeletes:** Kategori, Satuan, dan Cabang dilindungi dari penghapusan jika masih memiliki relasi anak (memeriksa `withTrashed()`).
- **Restore Workflow:** Seluruh modul dilengkapi halaman data terhapus (`trash`) dan rute pemulihan (`restore`).
- **Dashboard & Navigasi:** Menu Master Data di sidebar dan kartu statistik dashboard telah aktif terhubung.
- **Pengujian Otomatis:** 50 test case (177 assertions) lulus 100% via `tests/runner.php`.
- **Tidak ada push ke GitHub atau perintah destruktif yang dijalankan tanpa izin.**

---

## 2. Tujuan Pekerjaan Berikutnya

Melangkah ke **Phase 3 — Persediaan (Inventory)** setelah review dan persetujuan pengguna:

1. **Perancangan Skema Mutasi Stok & Persediaan:**
   - Tabel `stock_mutations` (Ledger mutasi persediaan: saldo awal, barang masuk, barang keluar, penyesuaian/koreksi).
   - Memastikan hanya produk fisik (`type = 'goods'`) yang dapat memiliki mutasi stok. Layanan jasa (`service`) tidak boleh mencatat mutasi fisik.
2. **Implementasi Aturan Bisnis Stok:**
   - Saldo berjalan (*running balance*): `saldo_akhir = saldo_awal + total_in - total_out`.
   - Arah mutasi (`IN` atau `OUT`) terpisah dari uraian/alasan transaksi (Pembelian, Terjual, UMC, Pemberian, Koreksi).
   - Pencegahan stok negatif secara default (*no negative stock*).
3. **Penyusunan Antarmuka & Kartu Stok:**
   - Form pencatatan saldo awal dan penerimaan barang (barang masuk).
   - Form pengeluaran barang mandiri non-bon.
   - Halaman Kartu Persediaan per produk (rekap kronologis mutasi & saldo berjalan).
4. **Pengujian Otomatis Fitur Persediaan:**
   - Feature test penambahan stok, pengurangan stok, pencegahan stok negatif, dan isolasi item non-inventori (jasa).

---

## 3. Langkah Kerja yang Harus Dijalankan (Saat Phase 3 Dimulai)

### Langkah 1: Pengajuan Implementation Plan Phase 3
- Ajukan rancangan skema tabel `stock_mutations` atau `stock_transactions` kepada pengguna untuk ditinjau.
- Verifikasi penanganan harga beli satuan pada penerimaan stok (apakah disimpan sebagai snapshot biaya per mutasi masuk).

### Langkah 2: Pembuatan Migration, Model, & Service Class
- Buat model & migration untuk mutasi persediaan.
- Buat service/action class untuk penghitungan saldo berjalan dan validasi batas kuantitas.

### Langkah 3: Antarmuka & Controller
- Buat controller persediaan dan form pencatatan mutasi barang masuk/keluar.
- Buat tampilan kartu persediaan interaktif berbasis Blade + Tailwind CSS 4.

### Langkah 4: Pengujian & Dokumentasi
- Buat feature test di `tests/Feature/Inventory/`.
- Jalankan suite via `tests/runner.php`.
- Perbarui dokumentasi di `docs/agent-context/`.

---

## 4. Apa yang DILARANG Dilakukan?

> [!CAUTION]
> 1. **Dilarang** memulai implementasi Phase 3 sebelum Phase 2 direview dan disetujui pengguna.
> 2. **Dilarang** menjalankan perintah destruktif seperti `migrate:fresh` atau `db:wipe`.
> 3. **Dilarang** melakukan `git push` ke GitHub tanpa instruksi eksplisit pengguna.
> 4. **Dilarang** memasukkan asumsi valuasi stok (FIFO / Moving Average) sebelum ada konfirmasi resmi (TBD-01).

---

## 5. Kapan Harus Berhenti & Meminta Review Pengguna?

Agent wajib berhenti sekarang dan menunggu persetujuan pengguna atas laporan penyelesaian Tahap 2 sebelum melangkah ke Tahap 3.
