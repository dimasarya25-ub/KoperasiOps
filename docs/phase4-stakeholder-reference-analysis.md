# STAKEHOLDER VISUAL REFERENCE ANALYSIS — KOPERASIOPS (REVISED)
**Proyek:** KoperasiOps  
**Peran:** Senior System Analyst, Business Analyst & UI/UX Architect  
**Dokumen Referensi:** `docs/references/stakeholder/`  
**Tanggal Analisis:** 21 November 2026  
**Status:** REVISED & ALIGNED BASELINE (VERIFIED, DECIDED, ASSUMPTION, RECOMMENDATION, TBD)  

---

## 1. Daftar Berkas Referensi yang Diperiksa Secara Visual

Pemeriksaan empiris berbasis visual (*visual inspection*) dilakukan terhadap seluruh berkas dokumen otentik stakeholder yang tersimpan pada repositori:

| No | Kategori | Nama Berkas | Ukuran File | Orientasi & Kondisi | Deskripsi Dokumen |
|---|---|---|---|---|---|
| 1 | **Invoices (Nota)** | `WhatsApp Image 2026-11-01 at 07.24.35 (1).jpeg` | 103.58 kB | Landscape difoto vertikal, jelas | Nota Tagihan ATK No. `Tla./ KSC / 122` — KCP Ngunut |
| 2 | **Invoices (Nota)** | `WhatsApp Image 2026-11-01 at 07.24.58 (1).jpeg` | 128.19 kB | Landscape difoto vertikal, jelas | Nota Tagihan ATK No. `Tla./ KSC / 123` — KCP Bandung Tulungagung |
| 3 | **Invoices (Nota)** | `WhatsApp Image 2026-11-01 at 07.25.30 (1).jpeg` | 113.41 kB | Landscape difoto vertikal, jelas | Nota Tagihan ATK No. `Tla./ KSC / 124` — KCP Trenggalek |
| 4 | **Invoices (Nota)** | `WhatsApp Image 2026-11-01 at 07.26.05 (1).jpeg` | 124.91 kB | Landscape difoto vertikal, jelas | Nota Tagihan ATK No. `Tla./ KSC / 125` — KCU Tulungagung (COP / COL) |
| 5 | **Invoices (Nota)** | `WhatsApp Image 2026-11-01 at 07.26.30 (1).jpeg` | 137.95 kB | Landscape difoto vertikal, jelas | Nota Tagihan ATK No. `Tla./ KSC / 127` — KCU Tulungagung Multi-Unit (Frontliner, PMC 1, PMC 2) |
| 6 | **Invoices (Nota)** | `WhatsApp Image 2026-11-01 at 07.52.37 (1).jpeg` | 139.02 kB | Landscape difoto vertikal, jelas | Nota Tagihan Air Minum No. `Tla./ KSC / 129` — KCU Tulungagung |
| 7 | **Letters (Surat)** | `WhatsApp Image 2026-11-01 at 07.53.36.jpeg` | 85.55 kB | Portrait, ketikan jelas | Surat Pengantar Tagihan No. `TLA/KSC/ 128` — Tagihan Fotocopy KCU Tulungagung |
| 8 | **Inventory (PDF)** | `persediaan aqua galon20261031_15444298.pdf` | 323.96 kB | 1 Halaman PDF, tulisan tangan rapi | Kartu Persediaan Fisik: Aqua Galon (Oktober 2026) |
| 9 | **Inventory (PDF)** | `Persediaan pulpy20261031_15430807.pdf` | 298.75 kB | 1 Halaman PDF, tulisan tangan rapi | Kartu Persediaan Fisik: Pulpy (Oktober 2026) |
| 10 | **Inventory (PDF)** | `Persediaan teh kotak20261031_15410768.pdf` | 359.88 kB | 1 Halaman PDF, tulisan tangan rapi | Kartu Persediaan Fisik: Teh Kotak (Agustus – Oktober 2026) |

---

## 2. Analisis Visual Mendalam Masing-Masing Nota Tagihan Bulanan (Phase 5 Invoices)

> [!IMPORTANT]
> **KLARIFIKASI STATUS DOKUMEN:**  
> Seluruh dokumen bernomor `Tla./ KSC / 122`, `123`, `124`, `125`, `127`, dan `129` adalah **Nota Tagihan Rekapitulasi Akhir Bulan (Invoices)**, **BUKAN** lembar Bon pengambilan harian.  
> Nomor-nomor ini merupakan referensi penomoran faktur/invoice bulanan (`invoices.invoice_number` pada Phase 5), bukan nomor transaksi bon harian (`sales.sale_number` pada Phase 4).

### 2.1 Nota 122 — KCP Ngunut (`WhatsApp Image 2026-11-01 at 07.24.35 (1).jpeg`)
- **Nomor Dokumen:** `Tla./ KSC / 122` (Format ketik `Tla./ KSC /`, nomor `122` tulisan tangan).
- **Entitas Penerima:** `Kantor Bank BNI NGUNUT` (KCP Ngunut di bawah KCU Tulungagung).
- **Keterangan Header:** `: Untuk biaya pemakaian ATK Kantor Bank BNI NGUNUT bln Oktober 2026 sesuai bon-bon dari unit berikut :`
- **Nilai Tagihan Header:** `Rp 1.420.000` dengan terbilang `( Satu Juta Empat Ratus Dua Puluh Ribu Rupiah )`.
- **Struktur Kolom Tabel:**
  `NO` | `Jenis Barang` | `Banyak Barang` | `Satuan` | `HARGA` (`satuan`, `jumlah`) | `HARGA KOPERASI` (`satuan`, `jumlah`) | `FEE KOP`
- **Daftar Barang & Dual Pricing:**
  1. *Pen Table* — Qty: 5 Bh — Harga BNI: Rp 8.000 (Rp 40.000) — Harga KOP: Rp 6.750 (Rp 33.750) — Fee: Rp 6.250
  2. *Bolpoin* — Qty: 3 Pak — Harga BNI: Rp 40.000 (Rp 120.000) — Harga KOP: Rp 34.500 (Rp 103.500) — Fee: Rp 16.500
  3. *Kertas HVS A4* — Qty: 25 Rim — Harga BNI: Rp 50.400 (Rp 1.260.000) — Harga KOP: Rp 43.500 (Rp 1.087.500) — Fee: Rp 172.500
- **Baris Total:**
  - Total BNI: `Rp 1.420.000`
  - Total KOP: `Rp 1.224.750`
  - Total Fee KOP: `Rp 195.250` ($1.420.000 - 1.224.750 = 195.250$, Klop).
- **Pengesahan:** `Tulungagung, 28 Okt 2026`, Tanda Tangan & Cap Stempel bulat ungu `KOPERASI PEGAWAI SWADHARMA BNI`.

### 2.2 Nota 123 — KCP Bandung Tulungagung (`WhatsApp Image 2026-11-01 at 07.24.58 (1).jpeg`)
- **Nomor Dokumen:** `Tla./ KSC / 123` (Nomor `123` tulisan tangan).
- **Entitas Penerima:** `BNI Cabang Bandung Tulungagung` (KCP Bandung Tulungagung).
- **Nilai Tagihan Header:** `Rp 2.194.840` dengan terbilang `(Dua Juta Seratus Sembilan Puluh Empat Ribu Delapan Ratus Empat Puluh Rupiah )`.
- **Rincian Barang (16 Baris):** ATK kantor dan **Ban Uang Kertas 7 Denominasi** (Ban Uang 1.000 s.d. 100.000 @ 1 Rim dengan Harga BNI Rp 34.500, Harga KOP Rp 30.000, Fee Rp 4.500).
- **Baris Total:** BNI `Rp 2.194.840` | KOP `Rp 1.905.750` | Fee `Rp 289.090` ($2.194.840 - 1.905.750 = 289.090$, Klop).

### 2.3 Nota 124 — KCP Trenggalek (`WhatsApp Image 2026-11-01 at 07.25.30 (1).jpeg`)
- **Nomor Dokumen:** `Tla./ KSC / 124` (Nomor `124` tulisan tangan).
- **Entitas Penerima:** `Kantor Bank BNI TRENGGALEK` (KCP Trenggalek).
- **Nilai Tagihan Header:** `Rp 647.475` dengan terbilang `(Enam Ratus Empat Puluh Tujuh Ribu Empat Ratus Tujuh Puluh Lima Rupiah)`.
- **Rincian Barang (6 Baris):** Sticky Note, Stabilo, Binder Clip 155, Tipe X, Tinta Stempel Trodat, Ban Uang 100.000.
- **Baris Total:** BNI `Rp 647.475` | KOP `Rp 556.000` | Fee `Rp 91.475` ($647.475 - 556.000 = 91.475$, Klop).

### 2.4 Nota 125 — KCU Tulungagung (COP / COL) (`WhatsApp Image 2026-11-01 at 07.26.05 (1).jpeg`)
- **Nomor Dokumen:** `Tla./ KSC / 125` (Nomor `125` tulisan tangan).
- **Entitas Penerima:** `Kantor Bank BNI TULUNGAGUNG ( COP / COL )`.
- **Nilai Tagihan Header:** `Rp 7.532.375` dengan terbilang `(Tujuh Juta Lima Ratus Tiga Puluh Dua Ribu Tiga Ratus Tujuh Puluh Lima Rupiah )`.
- **Rincian Barang (9 Baris):** Kertas Kop 3 Ply (7 Dos), Kertas HVS A4 (5 Dos), Clean holder (60 Pcs), Binder Clip 300, 280, 260, Stipo, Bolpoin Snowman, Sign here.
- **Baris Total:** BNI `Rp 7.532.375` | KOP `Rp 6.538.000` | Fee `Rp 994.375` ($7.532.375 - 6.538.000 = 994.375$, Klop).

### 2.5 Nota 127 — KCU Tulungagung Multi-Unit (`WhatsApp Image 2026-11-01 at 07.26.30 (1).jpeg`)
- **Nomor Dokumen:** `.../ KSC / 127` (Nomor `127` tulisan tangan).
- **Entitas Penerima:** `Kantor Bank BNI TULUNGAGUNG`.
- **Nilai Tagihan Header:** `Rp 4.817.550` dengan terbilang `(Empat Juta Delapan Ratus Tujuh Belas Ribu Lima Ratus Lima Puluh Rupiah)`.
- **Alokasi Unit Kerja pada Kolom `Keterangan`:**
  - Baris 1 s.d. 12: `FRONTLINER`
  - Baris 13: `PMC 1`
  - Baris 14 s.d. 17: `PMC 2`
- **Baris Total:** BNI `Rp 4.817.550` | KOP `Rp 3.632.000` | Fee `Rp 1.185.550` ($4.817.550 - 3.632.000 = 1.185.550$, Klop).
- **Prinsip Arsitektur:** Pada sistem KoperasiOps, pelabelan unit kerja pada Nota Tagihan ini di-resolve secara relasional:
  `invoice_items -> sale_items -> sales -> work_units` (bukan mengandalkan `sale_items.notes`).

### 2.6 Nota 129 — Air Minum Mineral (`WhatsApp Image 2026-11-01 at 07.52.37 (1).jpeg`)
- **Nomor Dokumen:** `Tla./ KSC / 129` (Nomor `129` tulisan tangan).
- **Entitas Penerima:** `Kantor Bank BNI Tulungagung`.
- **Nilai Tagihan Header:** `Rp 2.062.500` dengan terbilang `(Dua Juta Enam Puluh Dua Ribu Lima Ratus Rupiah )`.
- **Variasi Tata Letak:**
  - Kolom `HARGA KOPERASI` berada di kiri kolom `HARGA BANK BNI`.
  - Header kolom margin tertulis `KEUNTGN` (Keuntungan).
  - Baris total tertulis `Sub Total`.
- **Daftar Barang (8 Baris):** Aqua galon (75 Gln), Lee mineral 330ML (4 Dos), Fresh tea kecil (5 Pcs), Lee mineral 600ML (2 Pcs), Aqua gelas (3 Dos), Tebs (3 Pcs), Teh kotak (6 Pcs), Ades (2 Pcs).
- **Baris Total:** KOP `Rp 1.735.760` | BNI `Rp 2.062.500` | Keuntungan `Rp 326.740` ($2.062.500 - 1.735.760 = 326.740$, Klop).

---

## 3. Analisis Visual Surat Pengantar Tagihan (Surat No. 128)

Pemeriksaan terhadap berkas `WhatsApp Image 2026-11-01 at 07.53.36.jpeg`:
- **Tanggal Surat:** `Tulungagung, 29 OCT 2026`.
- **Nomor Surat:** `TLA/KSC/ 128` (Nomor `128` tulisan tangan).
- **Pihak Penerima:** `PT BANK NEGARA INDONESIA (PERSERO) Tbk CAB. UTAMA TULUNGAGUNG`.
- **Perihal:** `Tagihan fotocopy Kantor BNI KCU Tulungagung`.
- **Lampiran:** `1 (satu) set`.
- **Isi Surat (Poin Penting):**
  1. Permohonan pembukuan tagihan sebesar `Rp1.021.500` pada bulan Oktober 2026 dengan mengkredit ke **Rekening Koperasi No. 045342771** pada Bank BNI.
  2. Permintaan pengiriman bukti pembukuan nota kredit yang telah dibukukan oleh bank kepada koperasi.
- **Pengesahan Dokumen:**
  - Lembaga: `KOPERASI SWADHARMA BNI TULUNGAGUNG`.
  - Cap Stempel: Stempel basah bulat ungu `KOPERASI PEGAWAI SWADHARMA BNI TULUNGAGUNG`.
  - Pejabat: **`HADI SOERJANTO`**, Jabatan: **`MGR`** (Manager).

---

## 4. Analisis Visual Mendalam 3 Berkas PDF Kartu Persediaan Fisik

Pemeriksaan visual langsung terhadap ketiga berkas PDF kartu persediaan asli membuktikan keterbacaan data berikut:

### 4.1 Kartu Persediaan Aqua Galon (`persediaan aqua galon20261031_15444298.pdf`)
- **Kop Lembaga:** `KOPEG. SWADHARMA TULUNGAGUNG` — `KARTU PERSEDIAAN`.
- **Identitas Barang:** `Nama barang: AQUA GALON`, `Jenis/satuan: Per - GALON`.
- **Catatan Harga Jual:** Di pojok kanan atas tertulis tangan `Dijual 22.000` dan `Rp 23.000 / 08/10/26`.
- **Analisis Kolom Uraian:**
  - Baris 52, 53, 55, 57, 58, 60, 61, 62, 64, 65, 66, 67, 68, 69, 70, 72, 73, 74: Uraian tertulis **`UMC`** (Pengeluaran bon operasional unit kerja BNI).
  - Baris 54 tanggal `06/10/26`: Uraian tertulis **`Koperasi`** (Pengeluaran pemakaian internal koperasi / `internal_use` sebanyak 1 galon).
  - Baris 63 tanggal `19/10/26`: Uraian tertulis **`Terjual`** (Pengeluaran sebanyak 2 galon @ Rp 18.650, saldo sisa 18 galon).
  - Baris 56 & 71 tanggal `08/10/26` dan `28/10/26`: Uraian tertulis **`Pembelian`** (Penerimaan stok dari supplier sebanyak 38 galon @ Rp 18.650 dan 36 galon @ Rp 18.900).

### 4.2 Kartu Persediaan Pulpy (`Persediaan pulpy20261031_15430807.pdf`)
- **Kop Lembaga:** `KOPERASI PEGAWAI SWADHARMA BNI Kantor Cabang Utama Tulungagung.` — `KARTU PERSEDIAAN.`.
- **Identitas Barang:** `Nama Barang : PULPY`, `Jenis / Satuan : PCS`, `Periode : 2026`.
- **Header Kolom:** Secara spesifik menggunakan judul **`Harga Pokok`** (bukan Harga Satuan).
- **Analisis Kolom Uraian (100% Terjual):**
  - Baris 1 (16/10/2026): `perp. saldo` (Perpindahan Saldo) — Sisa: 18 pcs @ Harga Pokok Rp 4.633 — Saldo: Rp 83.400.
  - Baris 2 (16/10/2026): Uraian tertulis **`Terjual`** — Keluar: 1 pcs @ Rp 4.633 — Sisa: 17 pcs — Saldo: Rp 78.767.
  - Baris 3 s.d. 8 (19/10 s.d. 30/10/2026): Seluruhnya menggunakan tanda ditto `-"-` mengacu pada **`Terjual`** (keluar 1 pcs per hari kerja, dan 2 pcs pada 30/10).
  - **Temuan Kritis Pulpy:** Pada kartu persediaan Pulpy, **sama sekali tidak ada uraian "UMC"**. Seluruh stok keluar murni bertuliskan `Terjual` (keluar satuan kecil 1–2 pcs).

### 4.3 Kartu Persediaan Teh Kotak (`Persediaan teh kotak20261031_15410768.pdf`)
- **Kop Lembaga:** `KOPEG. SWADHARMA TULUNGAGUNG` — `KARTU PERSEDIAAN`.
- **Identitas Barang:** `Nama barang: Teh Kotak`.
- **Analisis Kolom Uraian (Korelasi Presisi dengan Nota 129):**
  - Memuat transaksi campuran: `Terjual` (baris 52, 55–65, 68–71), `Pembelian` (baris 54 & 66), dan `UMC` (baris 53 & 67).
  - **Korelasi Bukti Sempurna pada Baris 67:**
    Pada baris 67 tanggal `22/10/26`:
    - Uraian: **`UMC`**
    - Kuantitas Keluar: **`6`** pcs
    - Harga Satuan: **`2.916`**
    - Jumlah Keluar: **`17.496`**
    - Kolom Keterangan: Tertulis tangan **`Tamu`** (Penyediaan konsumsi minuman teh untuk tamu BNI).
    - **Pencocokan Faktual:** Pada **Nota Tagihan Air Minum No. 129**, Item No. 7 tertulis persis:
      `Teh kotak | 6 Pcs | HARGA KOPERASI Satuan: 2.916, Jumlah: 17.496 | BANK BNI: 5.000, Jumlah: 30.000`.
      Ini membuktikan secara definitif bahwa pengeluaran 6 pcs Teh Kotak pada kartu persediaan adalah transaksi Bon yang sama yang kemudian ditagihkan pada Nota 129.

---

## 5. Bukti Penjualan Langsung (Direct Sales Evidence) & Rekonsiliasi TBD-14

Berdasarkan inspeksi aktual pada kartu stok:
- **`[VERIFIED]`:** Uraian kata **`Terjual`** terbukti secara otentik muncul pada kartu stok fisik (Aqua Galon baris 63, Teh Kotak baris 52, 55–65, 68–71, dan seluruh baris pengeluaran Pulpy baris 2–8).
- **`[ASSUMPTION]`:** Uraian `Terjual` dalam jumlah eceran kecil (1–2 pcs) merepresentasikan aktivitas penjualan langsung tunai (*direct/cash sales*) kepada pegawai atau pembeli di kantor koperasi, bukan penagihan bon unit BNI.
- **`[TBD-14]`:** Keputusan apakah sistem KoperasiOps harus menyediakan modul antarmuka penjualan langsung tunai (Direct Sales MVP) dan bagaimana mekanisme penerimaan fisik uang kas serta pencatatan buku kasnya tetap berstatus **TBD** dan **DI LUAR RUANG LINGKUP MVP PHASE 4** sampai dikonfirmasi oleh pengurus koperasi.

---

## 6. Perbandingan Format & Rekomendasi Standarisasi

### 6.1 Perbandingan Tata Letak Nota Tagihan (Universal vs Variasi)
1. **Elemen Universal:**
   - Judul tebal tengah `NOTA TAGIHAN`.
   - Pola nomor invoice `Tla./ KSC / [nomor]`.
   - Dual pricing (Harga Satuan & Subtotal untuk BNI dan Koperasi).
   - Kolom selisih keuntungan / margin koperasi.
   - Blok tanda tangan pengesahan dan stempel bulat ungu koperasi.
2. **Elemen Variatif (ATK vs Air Minum):**
   - ATK: Kolom BNI di kiri, KOP di kanan, label `FEE KOP`, total `TOTAL`.
   - Air Minum: Kolom KOP di kiri, BNI di kanan, label `KEUNTGN`, total `Sub Total`.

### 6.2 Status Rekomendasi Standarisasi
- **`[RECOMMENDATION]` (Bukan Aturan Bisnis Baku):** Disarankan agar pada implementasi generator PDF Phase 5 & 6, format Nota Tagihan diseragamkan mengikuti tata letak standar ATK (Harga BNI di kiri, Harga Koperasi di kanan, dan label kolom `FEE KOP`), demi konsistensi visual dan kemudahan pembacaan.

---

## 7. Cross-Reference dengan Database Design Phase 4 & 5

| Elemen Dokumen Referensi | Pemetaan Kolom Database | Status Epistemologis | Penjelasan & Batasan |
|---|---|---|---|
| Nomor Nota Tagihan Akhir Bulan (`Tla./ KSC / 122`) | `invoices.invoice_number` | **DECIDED (Phase 5)** | Nomor resmi invoice bulanan. **Bukan** nomor Bon harian. |
| Nomor Bon Kertas Fisik Harian | `sales.physical_bon_number` | **VERIFIED / TBD-09** | Nomor fisik lembar bon harian pemohon BNI. |
| Nomor Transaksi Bon Internal Sistem | `sales.sale_number` | **DECIDED (Phase 4)** | Diterbitkan otomatis sistem per transaksi bon saat posting. |
| Tanggal Dokumen | `sales.transaction_date` | **VERIFIED** | Tanggal transaksi bisnis formal. |
| Kantor Cabang Pemohon | `sales.branch_id` $\rightarrow$ `branches` | **VERIFIED** | KCU Tulungagung, KCP Ngunut, KCP Bandung, KCP Trenggalek. |
| Unit Kerja Pemohon | `sales.work_unit_id` $\rightarrow$ `work_units` | **VERIFIED** | Frontliner, PMC 1, PMC 2, COP/COL. |
| Identitas Unit pada Baris Tagihan | `work_units.name` via relasi | **DECIDED** | **Wajib melalui relasi relasional:** `invoice_items -> sale_items -> sales -> work_units`. Bukan dari `sale_items.notes`. |
| Nama Barang / Jasa | `sale_items.item_name_snapshot` | **VERIFIED** | Nama frozen master saat transaksi. |
| Satuan Barang | `sale_items.unit_name_snapshot` | **VERIFIED** | Satuan beku (`Bh`, `Pak`, `Rim`, `Dos`, `Pcs`, `Gln`). |
| Kuantitas | `sale_items.quantity` | **VERIFIED** | Integer positif $\ge 1$. |
| Harga Penagihan BNI Satuan | `sale_items.selling_price` | **VERIFIED** | Snapshot harga penagihan BNI. |
| Harga Acuan Koperasi Satuan | `sale_items.cooperative_price` | **VERIFIED** | Snapshot harga acuan koperasi. |
| Fee Margin KOP per Unit | `sale_items.fee_amount` | **DECIDED** | Dihitung otomatis: $\text{selling\_price} - \text{cooperative\_price}$. |
| Subtotal Penagihan BNI | `sale_items.subtotal_selling_price` | **VERIFIED** | $\text{quantity} \times \text{selling\_price}$. |
| Subtotal Acuan Koperasi | `sale_items.subtotal_cooperative_price` | **VERIFIED** | $\text{quantity} \times \text{cooperative\_price}$. |
| Subtotal Fee KOP | `sale_items.subtotal_fee` | **VERIFIED** | $\text{subtotal\_selling} - \text{subtotal\_cooperative}$. |
| Total Tagihan BNI | `sales.total_selling_amount` | **VERIFIED** | Akumulasi nilai penagihan BNI. |
| Total Acuan Koperasi | `sales.total_cooperative_amount` | **VERIFIED** | Akumulasi nilai modal koperasi. |
| Total Fee KOP | `sales.total_fee_amount` | **VERIFIED** | Akumulasi fee margin koperasi. |
| Status Penagihan Baris Item | `sale_items.billing_status` | **DECIDED** | Single source of truth penarikan data ke invoice Phase 5. |
| Nomor Rekening Resmi Koperasi | *Pengaturan Konfigurasi / TBD-17* | **TBD / GAP** | Bank BNI No. `045342771` (Dilarang di-hardcode). |
| Pejabat Penandatangan Surat | *Pengaturan Konfigurasi / TBD-18* | **TBD / GAP** | `HADI SOERJANTO / MGR` (Dilarang di-hardcode). |

---

## 8. Registri Ketidakpastian Bisnis Terkini (TBD Registry)

| ID | Topik Aturan | Klasifikasi | Catatan Analisis & Batasan Arsitektur |
|---|---|---|---|
| **TBD-07** | **Format Dokumen Penagihan & Surat (Phase 5)** | **TBD** | Format `Tla./ KSC / xxx` (atau `TLA/KSC/xxx`) dan nomor Surat Pengantar (`.../KOP-BNI/X/2026`) adalah nomor **Nota Tagihan akhir bulan / Surat Pengantar Phase 5** yang membutuhkan konfirmasi pola baku generator. Format nomor internal Bon Phase 4 telah ditetapkan sebagai `BON-YYYYMM-XXXX`. |
| **TBD-09** | **Nomor Seri Bon Kertas Fisik Pemohon** | **TBD** | Apakah lembar bon harian pemohon memiliki nomor seri buku fisik cetak manual yang harus dicatat, atau hanya formulir bertanggal dan bertandatangan tanpa nomor seri? Kolom `physical_bon_number` disediakan nullable. (Nomor Bon internal sistem `sales.sale_number` dibuat otomatis via sequence generator). |
| **TBD-14** | **Direct Sales & Penjualan Tunai** | **TBD** | Uraian `Terjual` terverifikasi muncul di kartu stok (Pulpy, Teh Kotak, Aqua Galon). Namun alur operasional kas dan penerimaan uang tetap di luar MVP Phase 4 sampai diputuskan. |
| **TBD-17** | **Rekening Resmi Koperasi** | **TBD** | Rekening Bank BNI No. `045342771` muncul di surat pengantar. Disimpan pada konfigurasi aplikasi tanpa hardcode permanen. |
| **TBD-18** | **Pejabat Penandatangan Surat** | **TBD** | Identitas Manager `HADI SOERJANTO` muncul pada surat pengantar. Disimpan pada konfigurasi dokumen tanpa hardcode permanen. |
| **TBD-19** | **Standarisasi Format Nota Tagihan** | **RECOMMENDATION** | Rekomendasi penyeragaman format tabel ATK dan Air Minum pada template PDF Phase 6, menunggu review stakeholder. |

---

## 9. Kesimpulan & Batasan

1. **Pemisahan Konseptual Bersih:**
   - **Phase 4:** Mengelola Bon Pemakaian Unit Kerja harian (`sales.sale_number`, `branch_id`, `work_unit_id`, snapshot dual pricing, pemotongan stok fisik).
   - **Phase 5:** Mengelola Nota Tagihan Rekapitulasi Akhir Bulan (`invoices.invoice_number` format `TLA/KSC/xxx`, agregasi multi-bon cabang, penyusunan `invoice_items` dengan relasi ke `work_units`).
   - **Phase 6:** Menerbitkan dokumen cetak PDF Nota Tagihan dan Surat Pengantar resmi (termasuk referensi rekening `045342771` dan tanda tangan Manager `HADI SOERJANTO`).
2. **Kepatuhan:** Tidak ada migration, database, model, controller, atau source code yang diubah dalam sesi koreksi dokumentasi ini.
