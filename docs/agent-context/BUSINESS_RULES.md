# BUSINESS RULES — Aturan Bisnis & Logika Operasional KoperasiOps

> **Status Dokumen:** Core Business Knowledge Base  
> **Terakhir Diperbarui:** 02 Desember 2026 (`TBD-07` **DECIDED** — Manual Document Numbering with Annual Uniqueness)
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
3. **Bukti Empiris Mutasi "Terjual":** Kartu persediaan asli secara empiris memuat mutasi keluar dengan uraian `Terjual` (khususnya *Pulpy Orange* di mana 100% mutasi keluar beruraian `Terjual`, serta *Teh Kotak* dan *Aqua Galon* berdampingan dengan `UMC` dan `Pembelian`). Hal ini memverifikasi bahwa pengeluaran barang fisik tidak hanya berasal dari pemakaian unit kerja BNI (Bon/UMC), namun juga aktivitas penjualan langsung / eceran.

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

### 1.6 Aturan Transaksi Penjualan & Bon Unit BNI (Phase 4 Terkonfirmasi v4.4)
1. **Dual Pricing Snapshot & Immutabilitas Satuan (BR-SALE-01):** Setiap baris rincian transaksi penjualan/bon (`sale_items`) wajib membekukan snapshot numerik harga satuan penagihan/jual (`selling_price`), harga acuan koperasi (`cooperative_price`), subtotal, fee KOP (`fee_amount`), serta nama satuan produk (`unit_name_snapshot`). Nilai nominal dan identitas transaksi masa lalu kebal terhadap perubahan harga atau master data di masa depan.
2. **Integrasi Ledger Stok Fisik vs Layanan Jasa (BR-SALE-02):**
   - Item produk bertipe `goods` (barang fisik) wajib menerbitkan mutasi persediaan di tabel `stock_mutations` dengan klasifikasi `mutation_type = 'sale'` dan `direction = 'out'`.
   - Item produk bertipe `service` (layanan jasa, misal fotocopy) dicatat dalam transaksi bon untuk ditagihkan, namun sama sekali **dilarang** membuat mutasi persediaan.
3. **Larangan Saldo Defisit & Delegasi Kronologi Ledger (BR-SALE-03):** Sistem secara mutlak menolak pembukuan (posting) bon jika kuantitas barang fisik melebihi saldo stok buku yang tersedia atau menyebabkan defisit pada titik waktu manapun dalam kronologi ledger (`StockMutationService::validateTimelineRunningBalance()`).
4. **Transaksi Atomik Terluar & Hirarki Kunci Produk ASC (BR-SALE-04):** `SalePostingService` memegang batas transaksi database terluar `DB::transaction(..., 3)` dengan auto-commit (dilarang commit manual). Seluruh produk bertipe `goods` dikunci pesimistik dengan urutan `product_id ASC` guna mencegah race condition dan deadlock. Pemanggilan `StockMutationService` bergabung ke dalam transaksi yang sama.
5. **Integritas Pembatalan Transaksi Multi-Item (BR-SALE-05):**
   - **Billing Guard:** Pembatalan ditolak keras jika terdapat satu saja item yang berstatus `'billed'` atau `'partially_billed'`.
   - **Urutan Penguncian:** Seluruh ID produk fisik yang terlibat diurutkan menaik (`product_id ASC`), dikunci pada Level 1 (`Product`), lalu Level 2 (`StockMutation`).
   - **Atomisitas:** Seluruh mutasi persediaan barang fisik dibalik secara atomik via `StockMutationService::reverseTransaction()`. Jika salah satu reversal stok gagal (misal menyebabkan defisit di masa depan), seluruh pembatalan di-rollback utuh. Nomor `sale_number` tetap dipertahankan.
6. **Kebijakan Tiga Timestamp & Konsistensi Tanggal (BR-SALE-06):**
   - `transaction_date` (`DATE`) mencatat tanggal formal untuk kebutuhan penagihan bulanan dan laporan akuntansi.
   - `transaction_at` (`DATETIME`, nullable pada draft, wajib saat posting) mencatat waktu presisi kejadian untuk urutan kronologis ledger persediaan (`transaction_at ASC, id ASC`). Komponen tanggal kalender `transaction_at` (`Y-m-d`) **wajib identik** dengan `transaction_date`. Dilarang default tengah malam (`00:00:00`) dan dilarang silent fallback `now()` untuk transaksi historis tanpa persetujuan bisnis (TBD-15).
   - `posted_at` (`TIMESTAMP`) mencatat waktu audit trail saat transaksi diposting oleh bendahara.
7. **Single Source of Truth Status Penagihan (BR-SALE-07):** Status penagihan disimpan pada level baris rincian (`sale_items.billing_status`). Berstatus `NULL` saat draft, `'unbilled'` saat posting. Status pada header (`sales.billing_status`) merupakan status agregat terhitung (`unbilled`, `partially_billed`, `billed`, `non_billable`). Transaksi `cancelled` tidak pernah menjadi kandidat penagihan Phase 5.
8. **Integritas Penghapusan & Immutabilitas Transaksi (BR-SALE-08):** Foreign key `sale_items.sale_id` menggunakan `restrictOnDelete()`. Penghapusan data draft dikelola oleh service di dalam database transaction. Transaksi berstatus `posted` dan `cancelled` dilindungi permanen dari penghapusan (*audit trail immutability*).
9. **Penomoran Concurrency-Safe Monotonik per Type & Period (BR-SALE-09):** Penomoran resmi internal `sale_number` dialokasikan secara pesimistik pada tabel `sale_number_sequences` di dalam transaksi InnoDB yang sama dengan posting. Bergaransi collision-safe dan monotonically increasing per tipe dan periode (tanpa klaim absolut zero-gap/zero-deadlock) dengan format internal resmi `BON-YYYYMM-XXXX`. Nomor bon fisik kertas pemohon dicatat terpisah pada `physical_bon_number` (TBD-09). Nomor Nota Tagihan (`TLA/KSC/001`–`TLA/KSC/999`) dikelola pada modul Billing/Dokumen sesuai keputusan `TBD-07` (`DECIDED` 02 Desember 2026).
10. **Anti-Duplikasi Produk Baris Tunggal (BR-SALE-10):** Satu transaksi bon dilarang memuat produk yang sama pada lebih dari satu baris rincian, ditegakkan oleh database constraint `UNIQUE KEY uq_sale_items_sale_product (sale_id, product_id)`.
11. **Validasi Kondisional Data Bon (BR-SALE-11):** Saat berstatus draft, field `branch_id`, `work_unit_id`, dan `pic_name` bersifat nullable. Pada saat posting, sistem wajib memvalidasi `branch_id` aktif, `work_unit_id` aktif, relasi `work_unit.branch_id == branch.id` valid, dan `pic_name` tidak boleh kosong.
12. **Aritmatika Desimal Dinamis & Overflow Guard BCMath (BR-SALE-12):** Seluruh kalkulasi uang menggunakan pustaka `bcmath` skala 2. Setiap subtotal (`bcmul`) dan akumulasi total header (`bcadd`) divalidasi dinamis agar tidak melampaui batas maksimum kolom `DECIMAL(15,2)` yaitu `9.999.999.999.999,99` (9,99 Triliun). Dilarang keras menggunakan tipe data `float`.
13. **Resolusi Relasional Multi-Unit Penagihan Bulanan (BR-SALE-13):** Pada penagihan akhir bulan (Phase 5), transaksi bon dari berbagai unit kerja dalam cabang yang sama dapat digabung dalam satu lembar Nota Tagihan (bukti empiris: Nota Tagihan No. 127 menggabungkan Frontliner, PMC 1, PMC 2). Identitas unit kerja pada baris penagihan wajib diperoleh secara navigasi relasional:
    $$\text{invoice\_items} \longrightarrow \text{sale\_items} \longrightarrow \text{sales} \longrightarrow \text{work\_units}$$
    Sistem dilarang keras mengandalkan kolom bebas `sale_items.notes` sebagai sumber data penentuan unit kerja penagihan.

### 1.7 Aturan Anti-Double Billing Phase 5 (`TBD-P5-B` — `DECIDED` P5.2.3)
1. **Alt 3B — Lock-on-Issue (`BR-BILL-LOCK-01`):**
   - Selama invoice berstatus `draft`, `invoice_items.active_sale_item_id` bernilai `NULL` (draft **tidak** memiliki klaim aktif atas `SaleItem`).
   - Klaim aktif dibuat secara atomik hanya saat issuance (`active_sale_item_id = sale_item_id`) setelah penguncian deterministik `Invoice -> InvoiceItem -> Sale -> ALL SaleItem` serta validasi Whole-Bon Billing.
   - Unique constraint database `uq_invoice_items_active_sale_item` (`UNIQUE(active_sale_item_id)`) menjadi perlindungan tingkat database terhadap double billing.
   - Setiap konflik issuance (two-draft overlap, item sudah diklaim, atau sumber tidak memenuhi syarat) menyebabkan **rollback penuh** seluruh transaksi.
   - Klaim aktif pada `active_sale_item_id` **hanya** dapat dilepaskan melalui mekanisme pembatalan/void invoice yang nantinya disetujui (`TBD-11`).

### 1.8 Aturan Penomoran Dokumen Penagihan & Surat Pengantar (`TBD-07` — `DECIDED & IMPLEMENTED` 02 Desember 2026)
1. **Manual Document Numbering with Annual Uniqueness (`BR-DOC-NUM-01`):**
   - **Format & Prefix Resmi:** `TLA/KSC/` diikuti tepat 3 digit nomor urut (`001`–`999`), contoh `TLA/KSC/001`, `TLA/KSC/002`, `TLA/KSC/005`, `TLA/KSC/008`.
   - **Pengisian Manual oleh Bendahara:** Nomor diisi manual saat penerbitan dokumen (tidak dipaksa otomatis berurutan; nomor belum terpakai boleh melompat melewati nomor sebelumnya). Tahun penggunaan operasional **2027** dapat dimulai langsung dari `001`.
   - **Shared Annual Group (`Januari–Desember`):** Nota Tagihan dan Surat Pengantar berbagi satu kelompok penomoran tahunan berdasarkan tahun dokumen (`YEAR(invoice_date)` / `letter_date`) di tabel `document_number_registries`. Satu nomor hanya boleh digunakan satu kali dalam satu tahun untuk seluruh jenis dokumen (`UNIQUE(document_year, sequence_number)`).
   - **Immutabilitas & Reset Tahunan:** Nomor yang sudah diterbitkan tidak boleh diubah atau digunakan kembali (termasuk jika dokumen kelak dibatalkan), sedangkan tahun kalender berikutnya (`2027`, `2028`, dst.) boleh mengulang mulai dari `001` tanpa reset/hapus registry. Data historis (`122–125, 127–129` tahun 2026) tercatat aman di registry tanpa menyentuh nomor `126` yang belum terverifikasi.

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
| **TBD-04** | **Partial Billing (Pencicilan Tagihan)** | Apakah satu lembar bon pemakaian dapat ditagihkan sebagian (sebagian item bulan ini, sebagian bulan depan), atau selalu ditagihkan utuh per bon? | Desain relasi tabel `sale_items` dan `invoice_items` | **DECIDED (Whole-Bon Billing — P5.0.3): Satu Bon wajib ditagihkan secara utuh dalam satu invoice (tidak boleh dipecah)** |
| **TBD-05** | **Partial Payment (Pembayaran Parsial)** | Apakah pihak BNI dapat membayar tagihan secara mencicil / bertahap, atau pelunasan selalu 100% per invoice? | Desain tabel pembayaran (`payments`) | **TBD** |
| **TBD-06** | **Barang Pemberian & Pemakaian Sendiri** | Bagaimana perlakuan biaya untuk uraian "Pemberian" dan "Pemakaian Sendiri" yang mengurangi stok namun non-billable? Apakah dicatat beban koperasi? | Laporan rekapitulasi beban non-tagihan | **TBD** |
| **TBD-07** | **Format Dokumen Penagihan & Surat (Phase 5–6)** | Bagaimana format baku nomor Nota Tagihan, Surat Pengantar, metode pengisian, dan periode resetnya? | Template penomoran dan registry bersama Nota Tagihan & Surat Pengantar | **DECIDED (02 Des 2026): Prefix `TLA/KSC/`, 3 digit manual (`001`–`999`), boleh melompat, periode `Januari–Desember`, shared tahunan lintas Nota & Surat Pengantar, tidak boleh diubah/dipakai kembali, reset `001` di tahun berikutnya (`BR-DOC-NUM-01`)** |
| **TBD-08** | **Fee KOP pada Jasa Fotocopy** | Apakah layanan fotocopy menggunakan struktur fee yang sama (Harga BNI - Harga Koperasi), atau memakai komisi flat / persentase bagi hasil mesin? | Kalkulasi subtotal tagihan fotocopy | **TBD** |
| **TBD-09** | **Nomor Lembar Bon Kertas Fisik Eksternal** | Apakah lembar bon pemakaian unit BNI memiliki nomor seri tercetak dari buku fisik manual pemohon, atau hanya berupa formulir tanpa nomor seri? (Catatan: `sales.sale_number` digenerate otomatis oleh sistem; `physical_bon_number` hanya mencatat nomor seri kertas fisik pemohon bila ada). | Pengisian manual kolom opsional `sales.physical_bon_number` | **TBD** |
| **TBD-10** | **Harga Standar Acuan Master Produk** | Apakah form input bon memerlukan harga default/acuan dari master produk di masa depan, atau selalu diinput manual per transaksi? | Validasi input form bon dan model `Product` | **TBD** |
| **TBD-11** | **Kebijakan Retur / Pengembalian Bon** | Apakah pengembalian barang dari unit BNI dicatat via modul retur terpisah, atau cukup lewat pembatalan bon? | Desain skema retur penjualan | **TBD** |
| **TBD-12** | **Plafond / Limit Anggaran Unit Kerja** | Apakah unit kerja BNI memiliki batasan pagu kredit bulanan pengambilan barang di koperasi? | Logika validasi batas transaksi bon | **TBD** |
| **TBD-13** | **Batas Minimum Fee KOP** | Apakah Harga Penagihan BNI boleh lebih rendah dari Harga Koperasi ($\text{Fee KOP} < 0$, misal subsidi)? | Validasi nominal di FormRequest/Service | **TBD** |
| **TBD-14** | **Kebutuhan Direct Sales & Kas** | Apakah transaksi penjualan umum/kasir tunai memang dibutuhkan pada MVP, dan bagaimana pencatatan kasnya? (Catatan: Uraian `Terjual` terverifikasi nyata pada kartu persediaan asli, namun operasional kas & antarmuka ditunda dari MVP Phase 4). | Cakupan rute dan antarmuka Phase 4 | **TBD** |
| **TBD-15** | **Waktu Jam Kejadian Bon** | Apakah bon fisik mencatat jam pengambilan barang, atau hanya tanggal kalender? | Form input `transaction_at` | **TBD** |
| **TBD-16** | **Kebijakan Partial Billing per Item** | Apakah satu lembar bon boleh ditagihkan sebagian itemnya pada invoice bulan berbeda? | Logika seleksi item Phase 5 (Billing) | **DECIDED (Whole-Bon Billing — P5.0.3): Dilarang memecah item dalam satu Bon ke invoice berbeda; seluruh item Bon wajib masuk utuh** |
| **TBD-17** | **Nomor Rekening Koperasi BNI** | Apakah No. Rekening BNI `045342771` a.n. Koperasi Pegawai Swadharma BNI bersifat statis atau dapat berubah? | Rekomendasi: Simpan di pengaturan/config, jangan hardcode | **TBD** |
| **TBD-18** | **Pejabat Penandatangan Dokumen** | Mengapa surat pengantar ditandatangani `HADI SOERJANTO / MGR`, sedangkan nota tagihan ATK oleh `Bendahara`? Siapa penandatangan resmi? | Rekomendasi: Simpan profil penandatangan di config/database | **TBD** |
| **TBD-19** | **Standarisasi Format Nota Tagihan** | Mengapa nota ATK dan nota Minuman berbeda urutan kolom dan label (`FEE KOP` vs `KEUNTGN`)? Apakah boleh distandarisasi? | Rekomendasi: Standarisasi format penagihan pada Phase 5–6 | **TBD** |
| **TBD-P5-B** | **Strategi Klaim Anti-Double Billing (Alt 3B vs Alt 3A)** | Apakah klaim `active_sale_item_id` dilakukan sejak draft (Alt 3A) atau saat issuance (Alt 3B)? | Mekanisme concurrency & locking Phase 5 (`invoice_items.active_sale_item_id`) | **DECIDED (Alt 3B Lock-on-Issue — P5.2.3): Draft tanpa klaim aktif; klaim atomik saat issuance (`active_sale_item_id = sale_item_id`); unique constraint mencegah double billing; konflik rollback penuh; pelepasan hanya via cancellation yang disetujui (`TBD-11`)** |

