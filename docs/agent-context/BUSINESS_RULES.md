# BUSINESS RULES — Aturan Bisnis & Logika Operasional KoperasiOps

> **Status Dokumen:** Core Business Knowledge Base  
> **Terakhir Diperbarui:** 15 November 2026  
> **Klasifikasi:** Memisahkan secara ketat antara aturan yang didukung dokumen bukti asli, interpretasi logis agent, rekomendasi teknis, dan ketidakpastian yang masih berstatus **TBD** (menunggu konfirmasi stakeholder).

---

## 1. Aturan Bisnis yang Didukung Dokumen Bukti (VERIFIED FACTS)

Aturan di bawah ini divalidasi langsung dari dokumen stakeholder asli di `docs/references/` (contoh kartu persediaan, nota tagihan BNI, dan surat pengantar tagihan):

### 1.1 Struktur Kartu Persediaan (Inventory Card)
*Sumber: Kartu stok Aqua galon, Pulpy, dan Teh Kotak (`docs/references/stakeholder/inventory/`)*
1. **Kolom Kartu Stok:** Kartu persediaan mencatat:
   - `Tanggal` mutasi.
   - `Uraian` transaksi (contoh: *Saldo Awal*, *Pembelian*, *Terjual*, *UMC*, *Pemberian*).
   - `Barang Masuk` (Kuantitas & Jumlah Harga/Nilai).
   - `Barang Keluar` (Kuantitas & Jumlah Harga/Nilai).
   - `Sisa Barang / Saldo` (Kuantitas & Nilai Saldo).
   - `Harga Satuan`.
   - `Keterangan`.
2. **Pembedaan Jenis Uraian vs Arah Stok:** "Uraian" adalah alasan atau klasifikasi aktivitas, bukan arah mutasi. Baik transaksi penjualan, pemakaian, UMC, maupun pemberian sama-sama mencatat kuantitas pada kolom *Barang Keluar*.

### 1.2 Struktur Dual Pricing & Komponen Fee KOP
*Sumber: Contoh Nota Tagihan ATK & Minuman BNI (`docs/references/stakeholder/invoices/`)*
1. **Dua Kelompok Nilai:** Setiap item pada nota tagihan memiliki:
   - **Harga Penagihan BNI:** Nilai satuan yang ditagihkan kepada kantor/unit BNI.
   - **Harga Koperasi:** Nilai acuan internal koperasi per satuan barang/layanan.
2. **Perhitungan Fee KOP:** Fee KOP dihitung per item atau per baris rekapitulasi dengan formula:
   $$\text{Fee KOP} = \text{Total Harga Penagihan BNI} - \text{Total Harga Koperasi}$$
   Atau per satuan:
   $$\text{Fee KOP per Unit} = \text{Harga Satuan BNI} - \text{Harga Satuan Koperasi}$$
3. **Penerima Tagihan Terstruktur:** Tagihan ditujukan kepada Cabang/Kantor tertentu (contoh: BNI KCU Tulungagung) dan dialokasikan ke unit-unit kerja tertentu (contoh: Frontliner, PMC 1, PMC 2).

### 1.3 Layanan Non-Persediaan (Jasa Fotocopy)
*Sumber: Surat Pengantar Tagihan Fotocopy BNI KCU Tulungagung Oktober 2026 (`docs/references/stakeholder/letters/`)*
1. **Item Jasa:** Koperasi melayani transaksi non-fisik/jasa (fotocopy).
2. **Karakteristik Mutasi:** Item jasa **tidak memiliki saldo stok fisik**, tidak memiliki kartu persediaan, dan tidak menghasilkan pengurangan mutasi barang masuk/keluar.
3. **Alur Penagihan:** Item jasa tetap masuk ke dalam alur penagihan bulanan resmi dan dilampiri surat pengantar tagihan.

### 1.4 Surat Pengantar & Bukti Pembayaran
*Sumber: Surat Pengantar Tagihan (`docs/references/stakeholder/letters/`)*
1. **Tujuan Surat:** Dikeluarkan resmi oleh Koperasi kepada Pemimpin Cabang BNI untuk permohonan pembukuan tagihan.
2. **Instruksi Rekening:** Surat memuat permintaan pemindahbukuan/pembukuan ke rekening resmi Koperasi Karyawan BNI.
3. **Bukti Pembayaran:** Koperasi mensyaratkan pengiriman tembusan bukti pembukuan / nota kredit dari bank sebagai tanda pelunasan.

### 1.5 Aturan Master Data (Tahap 2 Terverifikasi)
1. **Integritas Kode & Keunikan Global (BR-MST-01):** Kode master data (produk, cabang, supplier, dll.) bersifat opsional dan diisi secara manual. Jika diisi, sistem menegakkan keunikan global pada tingkat database mencakup seluruh baris (termasuk yang berstatus soft-deleted / `deleted_at IS NOT NULL`). Nama atau kode yang pernah digunakan pada data terhapus tidak dapat dipakai kembali untuk entri baru guna melindungi keterlacakan jejak audit (*audit trail*).
2. **Deletion Guard Relasional (BR-MST-02):** Kategori, Satuan, dan Cabang tidak dapat di-soft delete jika masih memiliki data anak/relasi yang mengikatnya, termasuk relasi yang berstatus nonaktif maupun yang sudah berstatus soft-deleted (`$relation->withTrashed()->exists()`). Data yang hanya berhenti digunakan sementara wajib dinonaktifkan dengan `is_active = false`, bukan dihapus.
3. **Pemisahan Barang Fisik vs Layanan Jasa (BR-MST-03):** Produk berjenis layanan jasa (`service`) secara ketat dipaksa bernilai `min_stock = null` di tingkat validasi backend dan model saving event. Item jasa tidak diperlakukan sebagai barang berpersediaan fisik dan dikecualikan dari mutasi kartu stok fisik di Tahap 3. Produk barang fisik (`goods`) wajib memiliki batas minimum stok berupa angka bulat (`min_stock >= 0`).
4. **Penundaan Struktur Harga Master (BR-MST-04):** Master produk murni mengelola data identitas katalog tanpa menyimpan kolom harga acuan default. Makna dan struktur harga (Harga Pokok, Harga Koperasi, Harga Penagihan BNI, dan Fee KOP) tetap berstatus TBD dan akan difinalisasi saat alur transaksi Bon & Tagihan dibangun.

---

## 2. Interpretasi Logis Agent (ASSUMPTIONS)

Poin-poin berikut merupakan deduksi logis dari alur kerja namun **belum** ditegaskan eksplisit secara hitam-di-atas-putih oleh pengurus koperasi:

1. **Agregasi Bon ke Invoice:** Diasumsikan bahwa bendahara mencatat bon fisik harian per unit (Frontliner, PMC 1, dll.), lalu pada akhir bulan merekap seluruh bon yang belum ditagihkan menjadi satu lembar Invoice per cabang.
2. **Master Data Fleksibel:** Entitas unit (Frontliner, PMC 1, dsb.) dan kategori uraian stok diasumsikan harus bisa ditambah/diedit melalui antarmuka master data, bukan di-hardcode dalam enum database.
3. **Drafting Auto-Recovery:** Karena bendahara sering disela tugas lain, sistem diasumsikan wajib menyimpan form bon dan invoice secara berkala ke tabel draft sehingga tidak hilang saat browser ditutup.

---

## 3. Rekomendasi Teknis (TECHNICAL RECOMMENDATIONS)

Prinsip arsitektural yang diwajibkan untuk menjamin integritas data (sesuai PRD Section 13):

1. **Snapshot Harga (Price Immutability):**
   - Harga Penagihan BNI, Harga Koperasi, dan Fee KOP harus disimpan sebagai snapshot numerik pada tabel baris bon (`bon_items`) dan baris tagihan (`invoice_items`).
   - Perubahan master harga produk di masa mendatang **tidak boleh** mengubah riwayat angka pada transaksi dan dokumen masa lalu.
2. **Ledger Mutasi Stok (Immutable Mutation Ledger):**
   - Saldo persediaan pada kartu stok adalah hasil kalkulasi running balance dari tabel `stock_mutations`.
   - Tidak ada field saldo yang dapat diedit langsung secara manual tanpa membuat baris penyesuaian (stock adjustment).
3. **Pencegahan Stok Negatif (No Negative Stock):**
   - Sistem secara default menolak posting barang keluar jika saldo kuantitas persediaan di ledger tidak mencukupi, kecuali ada override otorisasi yang dicatat dalam log audit.
4. **Anti-Duplikasi Tagihan (Anti-Double-Billing):**
   - Relasi antara baris bon dan baris invoice harus dilindungi foreign key atau relasi pivot unik. Baris bon yang sudah berstatus `invoiced` tidak dapat ditarik kembali ke invoice lain.

---

## 4. Ketidakpastian Aturan yang Wajib Dikonfirmasi (TBD — TO BE DECIDED)

> [!WARNING]
> Agent atau pengembang dilarang mengasumsikan atau mengarang logika untuk poin-poin berikut sebelum mendapat konfirmasi resmi dari stakeholder:

| ID | Topik Aturan | Pertanyaan Kritis yang Belum Terjawab | Dampak Jika Salah Asumsi | Status |
|---|---|---|---|---|
| **TBD-01** | **Metode Valuasi Stok** | Apakah kartu persediaan menggunakan metode **FIFO**, **Rata-rata Bergerak (Moving Average)**, atau harga pembelian terakhir saat harga beli berubah-ubah? | Nilai nominal saldo rupiah pada kartu persediaan tidak valid secara akuntansi | **TBD** |
| **TBD-02** | **Arti Istilah "UMC"** | Apa kepanjangan dan definisi operasional dari uraian "UMC" pada kartu stok Teh Kotak? Apakah unit khusus, retur, atau pemakaian tertentu? | Salah klasifikasi akun mutasi pengeluaran | **TBD** |
| **TBD-03** | **Definisi Harga Koperasi** | Apakah "Harga Koperasi" pada nota tagihan sama persis dengan Harga Pokok Pembelian (HPP), atau merupakan harga transfer internal dengan margin tertentu? | Perhitungan laba kotor koperasi bisa terdistorsi | **TBD** |
| **TBD-04** | **Partial Billing (Pencicilan Tagihan)** | Apakah satu lembar bon pemakaian dapat ditagihkan sebagian (sebagian item bulan ini, sebagian bulan depan), atau selalu ditagihkan utuh per bon? | Desain relasi tabel `bon_items` dan `invoice_items` | **TBD** |
| **TBD-05** | **Partial Payment (Pembayaran Parsial)** | Apakah pihak BNI dapat membayar tagihan secara mencicil / bertahap, atau pelunasan selalu 100% per invoice? | Desain tabel pembayaran (`payments`) | **TBD** |
| **TBD-06** | **Barang Pemberian & Pemakaian Sendiri** | Bagaimana perlakuan biaya untuk uraian "Pemberian" dan "Pemakaian Sendiri" yang mengurangi stok namun non-billable? Apakah dicatat beban koperasi? | Laporan rekapitulasi beban non-tagihan | **TBD** |
| **TBD-07** | **Pola Format Penomoran Dokumen** | Bagaimana pola baku nomor bon, nomor nota tagihan, dan nomor surat pengantar (misal: `.../KOP-BNI/X/2026`)? | Generator nomor otomatis dokumen | **TBD** |
| **TBD-08** | **Fee KOP pada Jasa Fotocopy** | Apakah layanan fotocopy menggunakan struktur fee yang sama (Harga BNI - Harga Koperasi), atau memakai komisi flat / persentase bagi hasil mesin? | Kalkulasi subtotal tagihan fotocopy | **TBD** |

