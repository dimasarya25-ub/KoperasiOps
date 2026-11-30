# PHASE 4 — SALES & BON DISCOVERY DOCUMENT (FINAL CLOSURE 4.5)
**Proyek:** KoperasiOps  
**Fase:** Phase 4 — Sales & Bon Unit Kerja BNI  
**Peran:** Senior System Analyst & Laravel Architect  
**Versi Dokumen:** 4.5-FINAL  
**Tanggal:** 21 November 2026  
**Status:** APPROVED DISCOVERY BASELINE (VERIFIED, DECIDED, ASSUMPTION, RECOMMENDATION, TBD)  

---

## 1. Pendahuluan & Latar Belakang Bisnis

Koperasi Karyawan BNI (KoperasiOps) mengelola penyediaan barang kebutuhan operasional sehari-hari dan layanan pendukung kantor bagi unit-unit kerja PT Bank Negara Indonesia (Persero) Tbk. KCU Tulungagung dan kantor/cabang pembantu di wilayahnya.

Pada operasional eksisting (*As-Is*), transaksi pengeluaran barang untuk unit kerja dicatat melalui lembar kertas fisik yang disebut **Bon Pemakaian / Pengambilan Barang**. Di akhir bulan, lembar-lembar bon ini dikumpulkan oleh Bendahara, dihitung nilai totalnya, dicocokkan dengan kartu persediaan manual, dan direkap menjadi **Nota Tagihan BNI** serta dilampiri **Surat Pengantar Tagihan Resmi**.

Dokumen ini merupakan hasil revisi mikro dan penyelarasan referensi visual stakeholder (**v4.5-FINAL**) yang menyelaraskan seluruh batasan arsitektur, pembedaan nomor dokumen (Bon vs Nota Tagihan), bukti empiris mutasi `Terjual` pada kartu persediaan, navigasi relasional multi-unit billing, perhitungan desimal overflow, kepatuhan batas transaksi atomik, dan kebijakan penguncian multi-item sebelum pembukaan Milestone 4.2.

---

## 2. Klasifikasi Status Analisis (Epistemological Standards)

Sesuai standar kejujuran teknis KoperasiOps, setiap pernyataan dalam dokumen ini diklasifikasikan ke dalam 5 status:
1. **[VERIFIED]:** Fakta yang didukung langsung oleh dokumen bukti stakeholder asli (`docs/references/stakeholder/`) atau source code terpasang.
2. **[DECIDED]:** Keputusan arsitektur dan teknis resmi yang telah disepakati dan dikunci.
3. **[ASSUMPTION]:** Interpretasi logis yang masuk akal namun belum tertulis secara eksplisit dalam dokumen resmi.
4. **[RECOMMENDATION]:** Rekomendasi teknis arsitek untuk menjamin integritas, kinerja, dan skalabilitas sistem.
5. **[TBD]:** Ketidakpastian bisnis yang wajib dikonfirmasi lebih lanjut ke pengurus koperasi sebelum implementasi.

---

## 3. Analisis Domain Sales vs Bon Unit Kerja BNI

```
┌─────────────────────────────────────────────────────────────────────────────────┐
│                           TRANSAKSI PENJUALAN KOPERASI                          │
└────────────────────────────────────────┬────────────────────────────────────────┘
                                         │
        ┌────────────────────────────────┴────────────────────────────────┐
        ▼                                                                 ▼
┌───────────────────────────────────┐             ┌───────────────────────────────────┐
│     1. BON UNIT KERJA BNI         │             │     2. PENJUALAN LANGSUNG         │
│     (Work Unit Credit / Bon)      │             │     (Direct / Cash Sales)         │
├───────────────────────────────────┤             ├───────────────────────────────────┤
│ • Status: [VERIFIED — IN SCOPE]   │             │ • Status: [TBD-14 — OUT OF SCOPE] │
│ • Penerima: Unit Kerja BNI resmi  │             │ • Bukti Kartu: Ada `Terjual`      │
│   (Frontliner, PMC 1, PMC 2, dll) │             │ • Pembeli: Umum / Kasir / Non-Unit│
│ • Sifat: Tempo / Piutang Unit     │             │ • Status: Tunai / Non-Billable    │
│ • Harga: Dual Pricing (BNI & KOP) │             │ • Masuk Invoice BNI: TIDAK        │
│ • Status: Billable (Ditagihkan)   │             │ • Status MVP Phase 4: Ditunda     │
│ • Masuk Invoice BNI: YA (Phase 5) │             │   (Hanya disiapkan di DB Enum,   │
│ • Dokumen: sales.sale_number      │             │    tanpa UI & alur operasional)   │
└───────────────────────────────────┘             └───────────────────────────────────┘
```

### 3.1 Domain Bon Unit Kerja BNI (Inti Kebutuhan Bisnis Phase 4)
- **[VERIFIED — Bukti: `docs/references/stakeholder/invoices/`, `letters/`] Pihak Pemohon:** Transaksi ditujukan kepada Kantor/Cabang BNI tertentu (`branches`, misal: BNI KCU Tulungagung) dan dialokasikan ke Unit Kerja tertentu (`work_units`, misal: Frontliner, PMC 1, PMC 2).
- **[DECIDED] Validasi Kondisional Data Bon (Conditional Bon Validation):**
  - **Fase Draft:** Data `branch_id`, `work_unit_id`, dan `pic_name` bersifat opsional/nullable untuk memfasilitasi penyimpanan sementara progres kerja oleh bendahara.
  - **Fase Posting:** Sistem secara ketat memvalidasi bahwa `branch_id` aktif, `work_unit_id` aktif, relasi `work_unit.branch_id == branch.id` benar, dan `pic_name` terisi (string non-empty).
- **[VERIFIED — Bukti: Lembar Bon Fisik & PRD Sec 7.4] Penanggung Jawab Unit:** Lembar bon fisik memuat nama pemohon / pengambil barang dari unit kerja (`pic_name`).
- **[VERIFIED — Bukti: Nota Tagihan Air & ATK] Struktur Dual Pricing & Fee KOP:**
  - Setiap item transaksi memiliki **Harga Penagihan BNI** (`selling_price`) dan **Harga Acuan Koperasi** (`cooperative_price`).
  - Selisih harga tersebut merupakan komisi/pendapatan koperasi yang disebut **Fee KOP**:
    $$\text{Fee KOP per Unit} = \text{Harga Penagihan BNI} - \text{Harga Koperasi}$$
    $$\text{Subtotal Fee KOP} = \text{Subtotal Penagihan BNI} - \text{Subtotal Koperasi}$$
- **[VERIFIED — Bukti: PRD Sec 1.1, 7.6] Sifat Penagihan:** Transaksi bon bersifat tempo/piutang dan berhak ditagihkan kepada BNI (`billing_status = 'unbilled'` setelah diposting). Transaksi ini menjadi bahan baku penarikan data ke dalam **Nota Tagihan Bulanan (Phase 5)**.
- **[DECIDED] Ketiadaan Multi-Level Approval Digital:** Mengingat peran pengguna MVP adalah Bendahara tunggal (*Single Role*), sistem tidak menerapkan approval berjenjang digital. Pencatatan sistem dilakukan oleh Bendahara saat lembar bon fisik diserahkan ke koperasi.
- **[DECIDED] Pemisahan Identitas Nomor & Alokasi saat Posting:**
  - `sale_number`: Diterbitkan secara sekuensial melalui sequence generator **tepat saat status berubah menjadi `posted` di dalam transaksi database yang sama** (format internal resmi: `BON-YYYYMM-XXXX`). Pada fase `draft`, kolom `sale_number` bernilai `NULL`.
  - `physical_bon_number`: Nomor fisik eksternal dari lembar bon bila tertera (opsional/nullable), dapat diisi sejak pembuatan draft (TBD-09).
- **[VERIFIED & DECIDED] Pembedaan Tegas Nomor Bon vs Nomor Nota Tagihan:**
  - Dokumen stakeholder dengan nomor `Tla./ KSC / 122`, `123`, `124`, `125`, `126`, `127`, `128`, `129` dan `TLA/KSC/ 128` secara visual terbukti merupakan **Nota Tagihan Rekapitulasi Akhir Bulan** (`invoices.invoice_number` pada Phase 5).
  - Kolom `sales.sale_number` murni menjadi nomor transaksi internal Bon Phase 4 (`BON-YYYYMM-XXXX`). Dilarang menyamakan nomor Nota Tagihan akhir bulan dengan nomor Bon harian. Kebutuhan pencatatan nomor seri kertas manual pemohon pada `sales.physical_bon_number` tetap berstatus **TBD-09**.

### 3.2 Penegasan Bukti Visual & Scope Penjualan Langsung (Direct Sales)
- **[VERIFIED — Bukti: `docs/references/stakeholder/inventory/`] Bukti Empiris Transaksi `Terjual`:**
  - Kartu persediaan asli secara faktual mencatat banyak mutasi keluar dengan uraian `Terjual` (pada kartu *Pulpy Orange*, 100% mutasi keluar beruraian `Terjual`, keluar 1–2 pcs; pada kartu *Teh Kotak* dan *Aqua Galon*, terdapat mutasi `Terjual` berdampingan dengan `UMC` dan `Pembelian`).
- **[ASSUMPTION] Interpretasi Logis Penjualan Langsung:**
  - Uraian `Terjual` ini diasumsikan merepresentasikan aktivitas penjualan langsung / tunai (direct retail sales) kepada pembeli umum / non-unit kerja BNI yang tidak melalui alur penagihan bulanan.
- **[DECIDED & TBD-14] Status Scope MVP Phase 4:**
  Direct Sales **BELUM MASUK RUANG LINGKUP MVP PHASE 4**.
  - Nilai `'direct'` hanya diakomodasi pada kolom enum `transaction_type` di tingkat basis data untuk kompatibilitas masa depan (*future-compatible*).
  - Pada Phase 4 **TIDAK ADA antarmuka operasional (UI)** untuk Direct Sales.
  - **TIDAK ADA rute posting**, tidak ada alur penerimaan kas, dan tidak ada alur pembatalan operasional untuk penjualan tunai.
  - Implementasi Direct Sales ditunda hingga keputusan pencatatan kas/arus kas dan rekening (TBD-14) disetujui stakeholder.

---

## 4. Analisis Kebijakan Tiga Timestamp & Konsistensi Tanggal

Ledger persediaan (Phase 3) menuntut kronologi deterministik `transaction_at ASC, id ASC`. Sistem membedakan secara tegas tiga atribut waktu:

1. **`transaction_date` (`DATE`, Wajib) [VERIFIED]:**
   - **Peran:** Tanggal faktual transaksi bon yang tertera pada lembar fisik untuk kebutuhan akuntansi, filter laporan periode, dan pengelompokan invoice bulanan pada Phase 5 (Billing).
2. **`transaction_at` (`DATETIME`, Nullable pada draft, Wajib saat posting) [DECIDED]:**
   - **Peran:** Waktu kejadian fisik presisi yang diteruskan langsung ke `stock_mutations.transaction_at` untuk menentukan posisi urutan mutasi pada kartu persediaan.
   - **Konsistensi Tanggal:** Komponen tanggal kalender dari `transaction_at` (`Y-m-d`) **wajib identik** dengan `transaction_date` (`sale.transaction_date == sale.transaction_at->toDateString()`).
   - **Ketentuan Ketat:** Sistem **dilarang keras mengonversi tanggal secara otomatis menjadi jam tengah malam (`00:00:00`)**. Konversi tengah malam dapat menyebabkan mutasi bon berada sebelum transaksi pembelian (`purchase`) di hari yang sama, memicu kegagalan saldo negatif palsu.
   - **Larangan Silent Fallback:** Sistem dilarang menggunakan *silent fallback* `now()` pada transaksi historis / backdated tanpa persetujuan aturan bisnis (TBD-15).
3. **`posted_at` (`TIMESTAMP`, Nullable pada draft, Terisi saat posting) [DECIDED]:**
   - **Peran:** Waktu audit trail sistem saat tombol "Posting / Bukukan" dieksekusi oleh bendahara.

---

## 5. Analisis Transaksi Terluar & Integrasi `StockMutationService`

- **[DECIDED] Pemilik Batas Transaksi Terluar (Transaction Boundary):**
  `SalePostingService` memegang kendali batas transaksi database terluar:
  `return DB::transaction(function () use (...) { ... }, 3);`
  - Menggunakan commit otomatis saat closure sukses. Dilarang memanggil `DB::commit()` manual.
  - Pemanggilan `StockMutationService::postSingleMutation()` berpartisipasi di dalam transaksi yang sama tanpa benturan retry loop bersarang.
  - Deteksi deadlock MySQL (Error 1213) ditangani di batas terluar dengan retry hingga 3 kali percobaan.
- **[DECIDED] Prosedur Penguncian Pembatalan Multi-Item (Cancellation Locking Sequence):**
  `SaleCancellationService` menjalankan pembatalan Bon berstatus `posted` dengan urutan penguncian:
  1. Validasi bahwa seluruh item masih berstatus `unbilled`.
  2. Ekstrak seluruh `product_id` unik dari item barang fisik dan urutkan menaik (`product_id ASC`).
  3. Kunci entitas `Product` secara pesimistik (Level 1 Lock).
  4. Kunci record `StockMutation` terkait (Level 2 Lock).
  5. Eksekusi pembalikan per mutasi melalui `StockMutationService::reverseTransaction()`.
  6. Jika salah satu mutasi tandingan gagal, seluruh proses dibatalkan (*all-or-nothing rollback*).

---

## 6. Aritmatika Desimal Aman & Pencegahan Overflow

- **[CRITICAL CORRECTION] Evaluasi Kapasitas `DECIMAL(15,2)`:**
  - Kapasitas kolom `DECIMAL(15,2)` adalah maksimum 13 digit bulat dan 2 digit desimal: **`9,999,999,999,999.99`** (9,99 Triliun).
  - Jika kuantitas dibatasi `1.000.000` dan harga satuan ditulis `9.999.999.999,99`, hasil perkalian mencapai `9.999.999.999.990.000,00` (~9,99 Kuadriliun), yang menyebabkan database overflow error.
- **[DECIDED] Strategi Validasi Dinamis BCMath:**
  1. Validasi FormRequest: `quantity >= 1`, `selling_price > 0`, `cooperative_price >= 0`, masing-masing unit price divalidasi `<= 9999999999999.99`.
  2. Subtotal Dinamis per Item via `bcmul`: Dihitung dengan `bcmul($qty, $unitPrice, 2)`. Ditolak jika `bccomp($subtotal, '9999999999999.99', 2) > 0`.
  3. Akumulasi Total Header via `bcadd`: Akumulasi `total_selling_amount`, `total_cooperative_amount`, dan `total_fee_amount` dihitung dengan `bcadd()`. Ditolak jika hasil akumulasi melebihi `'9999999999999.99'`.
  4. Larangan mutlak konversi `float` biner IEEE 754 pada kalkulasi nominal keuangan.

---

## 7. Analisis Proyeksi Status Penagihan & Resolusi Multi-Unit Billing

### 7.1 Siklus Hidup Status Penagihan (Billing Status Lifecycle)
- **[DECIDED] Status Nullable pada Draft:**
  Pada saat berstatus `draft`, baik `sale_items.billing_status` maupun `sales.billing_status` bernilai **`NULL`**.
- **[DECIDED] Inisialisasi saat Posting:**
  Saat transaksi berhasil diposting, `sale_items.billing_status` diisi `'unbilled'` (untuk Bon) atau `'non_billable'` (untuk Direct Sales). Header `sales.billing_status` diproyeksikan ke status yang sama.
- **[DECIDED] Query Seleksi Penagihan Phase 5:**
  Query pemilihan kandidat invoice pada Phase 5 **selalu mensyaratkan**:
  `sales.status = 'posted'` DAN `sale_items.billing_status = 'unbilled'`.
- **[DECIDED] Transaksi Batal (Cancelled):**
  Transaksi yang berstatus `cancelled` **tidak pernah** menjadi kandidat penagihan invoice. Bon yang sebagian atau seluruh itemnya telah berstatus `'billed'` dilarang dibatalkan sebelum invoicenya dibatalkan terlebih dahulu pada Phase 5.

### 7.2 Resolusi Relasional Multi-Unit pada Penagihan Bulanan (Multi-Unit Billing)
- **[VERIFIED — Bukti: Nota Tagihan No. 127] Multi-Unit dalam Satu Nota Cabang:**
  Bukti nota tagihan menunjukkan bahwa beberapa unit kerja (Frontliner, PMC 1, PMC 2) dari cabang yang sama (BNI KCU Tulungagung) dapat ditagihkan bersamaan dalam satu lembar Nota Tagihan.
- **[DECIDED] Resolusi Identitas Unit via Eloquent Relations:**
  Pada saat agregasi penagihan bulanan di Phase 5, identitas unit kerja pemohon pada setiap baris tagihan **wajib diselesaikan secara relasional**:
  $$\text{invoice\_items} \longrightarrow \text{sale\_items} \longrightarrow \text{sales} \longrightarrow \text{work\_units}$$
- **[DECIDED] Larangan Penggunaan Catatan Bebas:**
  Sistem **dilarang keras** mengandalkan kolom teks bebas `sale_items.notes` sebagai sumber data identitas unit kerja penagihan. Kolom `notes` murni berupa catatan deskriptif operasional.

---

## 8. Identifikasi Ketidakpastian Bisnis Terkini (TBD Registry)

| ID | Topik Aturan | Pertanyaan Kritis yang Belum Terjawab | Bukti Stakeholder / Konteks | Dampak Jika Salah Asumsi | Status |
|---|---|---|---|---|---|
| **TBD-07** | **Format Dokumen Penagihan & Surat (Phase 5)** | Bagaimana format baku nomor Nota Tagihan BNI (`invoices.invoice_number`, misal: `Tla./ KSC / [nomor]`) dan nomor Surat Pengantar Tagihan (`.../KOP-BNI/X/2026`)? (Catatan: Format nomor Bon internal Phase 4 telah dikunci sebagai `BON-YYYYMM-XXXX`). | Bukti Nota Tagihan: `Tla./ KSC / 122` s.d. `129`; Surat Pengantar: `.../KOP-BNI/X/2026` | Template dan generator nomor dokumen penagihan Phase 5 | **TBD** |
| **TBD-09** | **Nomor Seri Bon Kertas Fisik Pemohon** | Apakah lembar bon fisik pemohon memiliki nomor seri buku fisik cetak manual yang harus dicatat, atau hanya berupa formulir tanpa nomor seri? (Catatan: `sales.sale_number` dibuat otomatis sistem; `physical_bon_number` mencatat nomor kertas pemohon bila ada). | Bukti nota `122-129` adalah Nota Akhir Bulan, bukan Bon harian. | Pengisian manual kolom opsional `sales.physical_bon_number` | **TBD** |
| **TBD-10** | **Harga Default Master Produk** | Apakah form input bon memerlukan harga acuan otomatis dari master produk, atau selalu diketik manual? | Master data Phase 2 belum memiliki kolom harga acuan | Form UI dan skema tabel `products` | **TBD** |
| **TBD-11** | **Kebijakan Retur Barang** | Apakah pengembalian barang unit BNI memerlukan modul Retur terpisah, atau cukup lewat pembatalan bon? | Pengembalian barang bon yang sudah diposting | Desain skema retur penjualan | **TBD** |
| **TBD-12** | **Limit Anggaran Unit Kerja** | Apakah unit kerja BNI memiliki batasan pagu kredit bulanan pengambilan barang di koperasi? | Pengambilan barang oleh unit kerja | Validasi transaksi bon di backend | **TBD** |
| **TBD-13** | **Batas Minimum Fee KOP** | Apakah Harga Penagihan BNI boleh lebih rendah dari Harga Koperasi ($\text{Fee KOP} < 0$, misal subsidi)? | Nota tagihan selalu menunjukkan fee positif | Validasi nominal di FormRequest/Service | **TBD** |
| **TBD-14** | **Direct Sales & Catatan Kas** | Apakah penjualan umum/kasir tunai memang dibutuhkan pada MVP, dan bagaimana pencatatan buku kasnya? | Uraian `Terjual` terverifikasi nyata pada kartu persediaan asli | Cakupan rute dan antarmuka Phase 4 | **TBD** |
| **TBD-15** | **Waktu Jam Kejadian Bon** | Apakah bon fisik mencatat jam pengambilan barang, atau hanya tanggal kalender? | Menghindari defisit stok palsu pada transaksi historis | Form input `transaction_at` | **TBD** |
| **TBD-16** | **Kebijakan Partial Billing per Item** | Apakah satu lembar bon boleh ditagihkan sebagian itemnya pada invoice bulan berbeda? | Desain relasi tabel `bon_items` dan `invoice_items` | Logika seleksi item Phase 5 (Billing) | **TBD** |
| **TBD-17** | **Nomor Rekening Koperasi BNI** | Apakah No. Rekening BNI `045342771` a.n. Koperasi Pegawai Swadharma BNI bersifat statis atau dapat berubah? | Tertera pada surat pengantar resmi tagihan | Rekomendasi: Simpan di pengaturan/config, jangan hardcode | **TBD** |
| **TBD-18** | **Pejabat Penandatangan Dokumen** | Mengapa surat pengantar ditandatangani `HADI SOERJANTO / MGR`, sedangkan nota tagihan ATK oleh `Bendahara`? Siapa penandatangan resmi? | Tertera pada footer surat pengantar dan nota | Rekomendasi: Simpan profil penandatangan di config/database | **TBD** |
| **TBD-19** | **Standarisasi Format Nota Tagihan** | Mengapa nota ATK dan nota Minuman berbeda urutan kolom dan label (`FEE KOP` vs `KEUNTGN`)? Apakah boleh distandarisasi? | Terlihat jelas pada foto nota tagihan stakeholder | Rekomendasi: Standarisasi format penagihan pada Phase 5–6 | **TBD** |
