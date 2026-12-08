# PHASE 5 — BILLING / INVOICING DISCOVERY DOCUMENT
**Proyek:** KoperasiOps  
**Fase:** Phase 5 — Billing & Penagihan Cabang/Unit Kerja BNI  
**Peran:** Senior System Analyst, Business Analyst & Laravel Architect  
**Versi Dokumen:** 5.0.3-MVP-WHOLE-BON  
**Tanggal:** 27 November 2026  
**Status:** DRAFT FOR REVIEW (MVP PRIORITIZED — WHOLE-BON BILLING DECIDED) — MENUNGGU PERSETUJUAN TBD TERSISA SEBELUM P5.1  

---

## 1. Executive Summary

Phase 4 (**Sales & Bon Unit Kerja BNI**) telah diselesaikan hingga Milestone 4.5 dan hotfix `ONLY_FULL_GROUP_BY` pada `SaleController::index()`, dengan verifikasi **314 tests (2.093 assertions) PASS**, kompatibilitas koneksi MySQL `koperasi_ops` dalam mode `ONLY_FULL_GROUP_BY`, serta konfirmasi UAT pengguna bahwa alur Sales/Bon aman.

Menindaklanjuti arahan strategis **P5.0.2 (MVP Scope Reduction & Prioritization)**, keputusan final **P5.0.3 (Whole-Bon Billing Rule)** dari pengguna — *"Satu Bon wajib ditagihkan secara utuh dan tidak boleh dipecah ke beberapa invoice"* — serta keputusan final **P5.2.3 (`TBD-P5-B` DECIDED: Alt 3B Lock-on-Issue)**, dokumen ini memfokuskan Phase 5 secara ketat pada inti penagihan (*Core Billing MVP*): mendigitalkan proses rekap Bon utuh menjadi nota tagihan akurat per cabang, menggabungkan beberapa Bon dan multi-unit kerja dalam satu cabang, mengurangi kerja manual Bendahara, serta mencegah Bon ditagihkan dua kali melalui arsitektur final **Alt 3B (*Lock-on-Issue*)**.

Dokumen ini mempertahankan standar klasifikasi KoperasiOps (`[VERIFIED]`, `[DECIDED]`, `[ASSUMPTION]`, `[RECOMMENDATION]`, dan `[TBD]`), dan **tidak menutup satu pun aturan `TBD` secara sepihak** maupun menulis kode/migration implementasi.

---

## 2. Tujuan, Scope MVP Prioritas, dan Fitur Ditunda

### 2.1 Tujuan Utama Phase 5
Mendigitalkan proses rekap Bon (`sales` bertipe `'bon'`) menjadi nota tagihan resmi yang akurat per cabang BNI, menghilangkan penjumlahan manual Bendahara, dan mencegah penagihan ganda (*anti-double billing*) atas `sale_items`. Phase 5 **bukan** sistem keuangan atau akuntansi lengkap.

### 2.2 Fitur MVP Phase 5 — Wajib (7 Pilar Utama)
1. **Kandidat Tagihan (Level Bon Utuh):** Mengambil transaksi dengan `sales.transaction_type = 'bon'`, `sales.status = 'posted'`, dan `sales.billing_status = 'unbilled'` (seluruh `sale_items` terkait wajib `'unbilled'`); filter utama **Cabang** dan **Periode (`transaction_date`)** (serta pencarian dasar nomor Bon/PIC); menampilkan ringkasan Bon dan rincian seluruh item di dalamnya beserta nilai harga sumber.
2. **Draft Invoice (Whole-Bon Grouping):** Memilih **satu atau beberapa Bon secara utuh** dari **1 cabang yang sama** (`invoices.branch_id` tunggal); tidak diperbolehkan memilih sebagian item saja dari sebuah Bon; penggabungan banyak Bon dan banyak unit kerja dalam cabang tersebut tetap diperbolehkan (`BR-SALE-13`); mendukung simpan, lanjutkan, edit, dan hapus draft.
3. **Perhitungan Tagihan:** Memakai snapshot harga sumber; menghitung total harga penagihan, total harga koperasi bila tersedia (nullable-safe), dan Fee KOP sesuai sumber/aturan disetujui; tanpa `float`; tanpa mengubah `NULL` menjadi `0.00`; tanpa menyebut Fee KOP sebagai laba bersih.
4. **Issue Invoice:** Menerbitkan invoice dengan nomor unik (`TLA/KSC/001`–`TLA/KSC/999` sesuai keputusan final `TBD-07` — input manual 3 digit dengan keunikan tahunan bersama Surat Pengantar; membutuhkan penyesuaian additive registry & unique tahunan atas schema MVP P5.1); mengunci transaksi penerbitan secara atomik; mengubah item sumber menjadi `'billed'`; menghitung ulang agregat `sales.billing_status`; dan membekukan snapshot invoice.
5. **Anti-Double Billing:** Satu `SaleItem` tidak boleh masuk ke dua invoice `issued` aktif; dijaga bersama oleh constraint DB (`active_sale_item_id` nullable `UNIQUE` pada model **Alt 3B Lock-on-Issue**) dan validasi service; konflik dua draft ditangani dengan pesan jelas serta pembersihan item stale.
6. **Invoice Listing & Detail:** Menampilkan status `draft`, `issued`, dan `cancelled`, penerima, periode, nomor, total, status, rincian item, serta HTML preview sederhana untuk pengecekan sebelum issue.
7. **Pembatalan Invoice Minimal (Pending Konfirmasi `TBD-11`):** Hanya untuk invoice `issued` yang belum dibayar (`payment_status === 'unpaid'`); wajib alasan; histori `invoices` & `invoice_items` utuh; item sumber dikembalikan ke `'unbilled'` hanya jika seluruh validasi sumber Bon terpenuhi; menjaga Billing Guard Phase 4.

### 2.3 Fitur yang Ditunda ke Backlog / Fase Berikutnya (Bukan Scope Phase 5)
Atas arahan reduksi scope pengguna, fitur-fitur berikut **secara eksplisit ditunda dari Phase 5**:
- **Phase 6 (Document Generator):** PDF Nota Tagihan, PDF Surat Pengantar Tagihan, template/metadata cetak PDF, dan DOCX.
- **Phase 7 (Payment):** Pencatatan pembayaran, unggah bukti nota kredit bank, pembayaran parsial (`TBD-05`), dan payment gateway.
- **Backlog / Non-MVP:** Credit note kompleks, dashboard analitik lanjutan, laporan keuangan akuntansi penuh (jurnal/buku besar/neraca/laba rugi), multi-role & approval berjenjang, import Excel massal, otomatisasi penagihan terjadwal, *split quantity* pada satu baris `SaleItem`, penggabungan lintas cabang, serta mekanisme *exclusive draft reservation* yang kompleks (`Alt 3A` diganti `Alt 3B` Lock-on-Issue).

**Aturan Evaluasi Fitur Tambahan (`Scope Gate`):** Tidak ada fitur yang ditambahkan ke Phase 5 hanya karena "secara teknis memungkinkan". Setiap usulan fitur tambahan wajib membuktikan: (a) masalah stakeholder yang diselesaikan, (b) mutlak tidaknya fitur agar alur penagihan utama berjalan, (c) dampak bila ditunda, dan (d) biaya kompleksitas implementasi/pemeliharaan; jika tidak menghalangi alur utama, fitur langsung masuk backlog.

---

## 3. Audit Konsistensi: PRD Baseline vs Dokumen Phase 4 vs Source Code Aktual

Sesuai protokol kejujuran teknis, perbedaan antara PRD awal (`6 November 2026`), dokumentasi desain Phase 4, dan implementasi aktual per `27 November 2026` diinventarisasi secara eksplisit berikut ini:

| No | Area | Tertulis di PRD Baseline / Dokumen Awal | Kondisi Source Code Aktual (Terverifikasi) | Implikasi Desain Phase 5 |
|---|---|---|---|---|
| **1** | **Nama Tabel Transaksi & Master** | PRD Sec 9.1–9.4 menyebut `bons`, `bon_items`, `bni_branches`, `bni_units`, `service_items`, serta FK `bon_item_id`. | Migration Phase 2 & 4 menggunakan `branches`, `work_units`, tabel katalog terpadu `products` (`type` `'goods'|'service'`), `sales` (`transaction_type` `'bon'|'direct'`), dan `sale_items`. | Skema Phase 5 **wajib** merujuk ke `sales`, `sale_items`, `branches`, dan `work_units` (`sale_item_id`, bukan `bon_item_id` dan dilarang membuat tabel `bons`/`bon_items`). |
| **2** | **Penanda Kelayakan Tagih (`is_billable` vs `billing_status`)** | PRD Sec 5.2, `FR-BON-04`, dan Sec 9.3 mencantumkan kolom boolean `is_billable` pada baris transaksi. | `sale_items` tidak memiliki kolom `is_billable`; sebagai gantinya digunakan `sale_items.billing_status` bertipe `enum('unbilled','billed','non_billable')` (nullable saat draft) dan `sales.billing_status` bertipe `enum('unbilled','partially_billed','billed','non_billable')`. | Seleksi kandidat **tidak boleh** mencari `is_billable`. Wajib memakai `sales.transaction_type = 'bon' AND sales.status = 'posted' AND sale_items.billing_status = 'unbilled'`. |
| **3** | **Jebakan `Sale::scopeUnbilled()`** | `CURRENT_STATE.md` menyebut `Sale::scopeUnbilled()` untuk kandidat Phase 5. | `Sale::scopeUnbilled()` (`app/Models/Sale.php#L177-L181`) hanya memfilter `status = 'posted'` dan `billing_status = 'unbilled'` (tanpa filter `transaction_type = 'bon'`, dan akan mengecualikan Bon berstatus `'partially_billed'` yang masih punya item `'unbilled'`). | Phase 5 **tidak boleh** mengandalkan `Sale::unbilled()` sendirian; query kandidat wajib berbasis `sale_items` join `sales`. |
| **4** | **Kolom `sales.batch_uuid`** | `docs/phase4-sales-bon-technical-design.md` Sec 2 & 3.2 mencantumkan `batch_uuid` pada `sales`. | Migration `2026_11_21_000002_create_sales_table.php` dan `SalePostingService.php` sengaja **tidak** menyertakan kolom `batch_uuid` pada tabel `sales`. Link ke mutasi berada di `sale_items.stock_mutation_id`. | Phase 5 tidak boleh mereferensikan kolom `sales.batch_uuid`. |
| **5** | **Teknologi UI (Livewire vs Blade + Vanilla JS)** | PRD Sec 13.1 menyebut `Blade + Livewire`; `OPEN_ISSUES.md` masih menandai `ISSUE-08` sebagai `OPEN (Baseline Blade+JS)`. | `composer.json` tidak memasang Livewire; seluruh UI Inventory & Sales memakai **Laravel MVC + Blade + Tailwind CSS 4 + Vanilla JS + Fetch API selektif (`TEC-04`)**. | UI Phase 5 mengikuti stack terpasang (Blade + Tailwind CSS 4 + Vanilla JS + BigInt/Fetch API selektif) tanpa menambah Livewire/React/Vue. |
| **6** | **Fee Jasa & Nullable `cooperative_price`** | PRD Sec 8.2 (`BR-PRICE-05`) & `TBD-08` menyatakan tarif/fee layanan fotocopy belum pasti sama dengan formula barang. | Skema DB `sale_items.cooperative_price` dan `subtotal_cooperative_price` bersifat `nullable`, namun `SaleFinancialCalculator`, `StoreSaleDraftRequest`, dan `SalePostingService` saat ini mewajibkan `cooperative_price >= 0` dan menolak fee negatif (`TBD-13`) untuk seluruh item Bon. | Phase 5 menggunakan nilai nominal terbeku pada `sale_items` tanpa menghitung ulang formula master, sembari tetap menyediakan kolom `cooperative_price` yang mendukung `nullable` pada struktur tabel `invoices`/`invoice_items`. |
| **7** | **Status `invoiced` vs `billed` di Docs** | `BUSINESS_RULES.md` Sec 3 item 4 masih memakai istilah `bon_items` dan status `'invoiced'`. | `BUSINESS_RULES.md` Sec 1.6 & source code memakai `sale_items` dan `'billed'`. | Phase 5 memakai istilah resmi terpasang: `sale_items` dan `'billed'`. |
| **8** | **Penanganan Draft & Autosave** | PRD Sec 6.2 (`UC-11`) & `FR-DRF-01` mendeskripsikan autosave periodik di client. | Implementasi Phase 4 (`SaleDraftService` + `draft-create.js` / `draft-edit.js`) menerapkan persistensi draft eksplisit per aksi HTTP ke database (`status = 'draft'`) agar bendahara dapat melanjutkan sesi secara andal tanpa kehilangan kontrol mutasi. | Draft Invoice pada Phase 5 mengikuti pola Phase 4: tersimpan persisten di database sebagai record `invoices.status = 'draft'` yang dapat dilanjutkan lintas sesi login. |

---

## 4. Proses As-Is dan To-Be Billing

### 4.1 Proses As-Is (Berdasarkan Bukti Stakeholder)
Merujuk `docs/references/stakeholder/invoices/` (Nota `122–125`, `127`, `129`) dan `letters/` (Surat `128`):
1. Sepanjang bulan berjalan, unit-unit BNI mengambil ATK/minuman atau menggunakan layanan fotocopy melalui lembar bon fisik harian.
2. Pada akhir bulan (terlihat tanggal 28–29 Oktober 2026), Bendahara mengumpulkan seluruh bon fisik per kantor/cabang BNI (`KCP Ngunut`, `KCP Bandung`, `KCP Trenggalek`, `KCU Tulungagung`).
3. Untuk beberapa unit dalam satu cabang (misal `FRONTLINER`, `PMC 1`, `PMC 2` pada Nota No. 127 di KCU Tulungagung), item dikumpulkan dalam satu Nota Tagihan berkolom `Keterangan` nama unit.
4. Bendahara menghitung manual qty × harga penagihan BNI, qty × harga koperasi, dan selisihnya (`FEE KOP` pada nota ATK / `KEUNTGN` pada nota air minum), menuliskan jumlah terbilang, memberi nomor tangan berurutan pada blangko `Tla./ KSC / ...`, dan melampirkan Surat Pengantar Tagihan ke rekening resmi koperasi.
5. **Kelemahan As-Is:** Rawan salah hitung penjumlahan manual, bon harian terselip belum ditagih, atau satu bon berisiko ditagihkan dua kali pada bulan berikutnya.

### 4.2 Proses To-Be Billing MVP (Phase 5 — Whole-Bon & Alt 3B Lock-on-Issue)
```mermaid
flowchart TD
    A[Bendahara buka Menu Penagihan] --> B[Halaman Kandidat Tagihan<br/>Filter Cabang, Periode, Unit, No Bon]
    B --> C{Bon memenuhi syarat utuh?<br/>bon & posted & header/all items unbilled}
    C -->|Tidak| D[Tidak muncul sebagai kandidat]
    C -->|Ya| E[Pilih Bon Utuh & Buat / Tambah ke Draft Invoice Cabang<br/>Seluruh item Bon masuk bersama;<br/>Draft TIDAK mengunci SaleItem]
    E --> F[Tinjau & Edit Draft Invoice<br/>Hapus Bon Utuh / Buang Draft / Pratinjau HTML]
    F -->|Terbitkan Invoice| G[Transaction Atomik Lock-on-Issue:<br/>Lock Invoice -> Sale ASC -> ALL SaleItem ASC -> Sequence]
    G --> H{Seluruh Bon utuh lengkap, posted, unbilled<br/>& belum diklaim active_sale_item_id?}
    H -->|Konflik / Bon Batal / Tidak Lengkap| I[Rollback & Tolak dengan Pesan Konflik Jelas<br/>Bendahara hapus Bon stale dari draft]
    I --> F
    H -->|Valid| J[Invoice status = issued<br/>active_sale_item_id = sale_item_id<br/>Seluruh sale_items.billing_status = billed<br/>sales.billing_status = billed]
    J --> K[Siap Phase 6 Cetak PDF & Phase 7 Pembayaran]
```

---

## 5. Aktor dan Use Case Phase 5

Satu-satunya aktor operasional adalah **Bendahara** (Single Role terautentikasi, `TEC-08`).

| ID | Use Case | Deskripsi Singkat | Prioritas |
|---|---|---|---|
| **UC-BILL-01** | Menjelajahi Kandidat Tagihan | Melihat daftar **Bon utuh** (`goods`/`service`) berstatus `posted` dan `billing_status = 'unbilled'`, beserta rincian seluruh baris itemnya; memfilter menurut cabang, rentang `transaction_date`, unit kerja, nomor Bon, dan PIC. | **Must** |
| **UC-BILL-02** | Membuat Draft Invoice | Memilih satu atau beberapa **Bon secara utuh** milik **satu cabang BNI yang sama** dan menyimpannya ke `invoices` berstatus `'draft'` (seluruh item milik setiap Bon otomatis masuk bersama). | **Must** |
| **UC-BILL-03** | Mengelola & Melanjutkan Draft Invoice | Membuka daftar draft invoice, memperbarui metadata (periode/subjek/catatan), menambah Bon utuh kandidat baru dari cabang yang sama, atau mengeluarkan satu Bon utuh dari draft. | **Must** |
| **UC-BILL-04** | Membuang Draft Invoice | Menghapus invoice berstatus `'draft'` beserta barisnya secara aman sehingga Bon sumber tetap bebas untuk ditagihkan. | **Must** |
| **UC-BILL-05** | Pratinjau HTML Invoice | Melihat ringkasan nota tagihan berbasis data server sebelum diterbitkan (tabel multi-unit, kolom Harga BNI, Harga KOP, Fee KOP, total). *Bukan generasi PDF Phase 6.* | **Must** |
| **UC-BILL-06** | Menerbitkan (*Issue*) Invoice | Mengonfirmasi penerbitan Invoice secara atomik: memverifikasi keutuhan setiap Bon, mengunci seluruh item sumber (`billed`), memperbarui status header seluruh Bon menjadi `sales.billing_status = 'billed'`, menerbitkan `invoice_number`, dan membekukan dokumen. | **Must** |
| **UC-BILL-07** | Melihat Daftar & Detail Invoice | Memantau seluruh Invoice (`draft`, `issued`, `cancelled`) beserta summary status, keterlacakan Bon/unit sumber, dan histori pembatalan. | **Must** |
| **UC-BILL-08** | Membatalkan / Void Invoice Issued *(Pending Konfirmasi Kebijakan `TBD-11`)* | Membatalkan Invoice `issued` yang belum memiliki pembayaran dengan alasan wajib; membebaskan klaim aktif dan mengembalikan seluruh item serta header Bon terkait ke `'unbilled'` tanpa menghapus histori dokumen. | **Should / Conditional TBD** |

---

## 6. Proses Kandidat Invoice (*Invoice Candidate Selection*)

### 6.1 Predikat Kandidat Mutlak (Whole-Bon Selection)
Seluruh query pencarian dan validasi kandidat penagihan **wajib** menegakkan syarat pada level **Bon utuh (`sales`)** dan seluruh baris `sale_items`-nya:
```sql
sales.transaction_type = 'bon'
AND sales.status = 'posted'
AND sales.billing_status = 'unbilled'
AND NOT EXISTS (
    SELECT 1 FROM sale_items si
    WHERE si.sale_id = sales.id
      AND si.billing_status <> 'unbilled'
)
```
Dengan arsitektur final **Alt 3B (Lock-on-Issue)** (`TBD-P5-B` **DECIDED**) dan aturan final **Whole-Bon Billing** (`TBD-04`/`TBD-16` **DECIDED**), query kandidat menyajikan pilihan pada level Bon (`sales`): Bon yang seluruh itemnya belum diterbitkan di invoice `'issued'` mana pun tampil sebagai kandidat utuh, dan saat terpilih seluruh `sale_items` di dalamnya ikut bersama ke dalam draft invoice.

Konsekuensi kontrak:
- Bon berstatus `draft` atau `cancelled` **tidak akan pernah muncul** di daftar kandidat.
- Transaksi `direct` (`TBD-14`) maupun item berstatus `non_billable` atau `billed` **tidak akan pernah muncul**.
- Item bertipe `goods` maupun `service` sama-sama berhak menjadi kandidat selama induk Bon-nya memenuhi predikat di atas.

### 6.2 Dimensi Filter MVP & Aturan Bisnis
1. **Cabang BNI (`branch_id` — Filter Utama MVP):** Menentukan penerima tunggal invoice (`1 Invoice = 1 Cabang`).
2. **Periode / Rentang Tanggal (`date_from`, `date_to` — Filter Utama MVP):**
   - Wajib memfilter kolom `sales.transaction_date` (`DATE`, format eksplisit `YYYY-MM-DD`), bukan `created_at` dan bukan `posted_at`.
   - Karena `config('app.timezone') = 'Asia/Jakarta'` dan `DB_TIMEZONE = '+07:00'` (`TEC-26`), `sales.transaction_date` merepresentasikan tanggal bisnis WIB murni tanpa pergeseran hari akibat konversi UTC.
   - Periode pada form filter menggunakan validasi string kalender eksplisit ala `ParsesStrictSaleDates` (`Y-m-d`).
3. **Filter Pendukung Ringan:** Pencarian nomor Bon (`sale_number` / `physical_bon_number`), nama PIC (`pic_name`), serta filter opsional Unit Kerja (`work_unit_id`) — khusus sebagai filter pencarian, **bukan** pengunci identitas tunggal invoice karena satu invoice cabang dapat menampung beberapa unit kerja (`BR-SALE-13` / Nota 127). Filter analitik lanjutan ditunda ke backlog.

### 6.3 Informasi yang Ditampilkan & Kompatibilitas MySQL `ONLY_FULL_GROUP_BY`
Setiap baris kandidat minimal menampilkan: Identitas Item (`item_name_snapshot`, `item_code_snapshot`), Nomor Bon (`sales.sale_number`, `physical_bon_number`), Tanggal Transaksi (`transaction_date`), Cabang & Unit Kerja (`branches.name`, `work_units.name` via relasi), PIC (`sales.pic_name`), Kuantitas & Satuan (`quantity`, `unit_name_snapshot`), Harga Penagihan BNI & Subtotal, Harga Koperasi & Subtotal, serta Fee KOP & Subtotal.

**Standar Query & Agregasi MySQL:**
- Mengacu langsung pada pelajaran hotfix `SaleController::index()`: seluruh query agregasi ringkasan (`COUNT(*)`, `SUM(...)`) pada halaman kandidat dan daftar invoice **wajib** mengkloning query, membersihkan kolom warisan (`->reorder()->selectRaw(...)`), dan hanya memasukkan kolom non-agregat yang benar-benar ada di klausa `GROUP BY` agar 100% kompatibel dengan `ONLY_FULL_GROUP_BY` di MySQL `koperasi_ops`.
- Pagination server-side (misal `paginate(25)->withQueryString()`) dilakukan pada level header Bon (`sales`) disertai *eager loading* relasi (`branch`, `workUnit`, `items`) agar satu Bon selalu tampil sebagai satu unit pemilihan utuh tanpa terpecah halaman.

---

## 7. Proses Draft dan Issuance Invoice

1. **Draft Invoice (`status = 'draft'`):**
   - Bendahara memilih cabang penerima (`branch_id` wajib; tidak boleh campur cabang), rentang periode label (`period_start`, `period_end` opsional/terisi otomatis atau manual), catatan/subjek, serta **satu atau beberapa Bon kandidat secara utuh** dari cabang tersebut (seluruh `sale_items` milik setiap Bon terpilih otomatis disalin sebagai snapshot baris `invoice_items`).
   - `invoice_number` bernilai `NULL` selama masih `draft`.
   - `sale_items.billing_status` **tetap `'unbilled'`** selama invoice masih `draft` (sesuai aturan bahwa item baru dianggap `billed` saat invoice resmi diterbitkan).
   - Bendahara dapat menutup browser, login ulang, dan melanjutkan pengeditan draft, menambah/menghapus item dari cabang yang sama, atau membuang draft secara permanen.
2. **Pratinjau HTML (`preview`):**
   - Sebelum menekan tombol terbit, Bendahara dapat membuka tampilan HTML pratinjau Nota Tagihan untuk memeriksa pengelompokan unit kerja, nominal satuan/subtotal BNI, Harga Koperasi, Fee KOP, dan total akhir.
3. **Penerbitan Resmi (*Issuance*, `status = 'issued'`):**
   - Dilakukan dalam satu `DB::transaction(..., 3)` atomik terluar.
   - Memverifikasi minimal ada 1 item, seluruh item berasal dari Bon berstatus `posted` dengan `billing_status = 'unbilled'` milik `branch_id` yang sama.
   - Menghitung ulang seluruh total header via BCMath (`DECIMAL(15,2)` overflow check).
   - Mendaftarkan nomor dokumen manual 3 digit (`TLA/KSC/001`–`TLA/KSC/999`) secara atomik pada shared annual registry per tahun kalender `invoice_date` (`TBD-07 DECIDED` — menggantikan model auto-increment `document_number_sequences` pada implementasi lanjutan; detail dampak ada di `docs/tbd-07-impact-analysis.md`).
   - Memverifikasi keutuhan seluruh item pada setiap Bon (`count(invoice_items per sale_id) === count(seluruh sale_items milik sale_id)`), mengubah seluruh `sale_items.billing_status = 'billed'`, dan memproyeksikan `sales.billing_status = 'billed'` untuk setiap induk Bon yang terlibat.
   - Membekukan dokumen: setelah `issued`, nomor, header, dan item **immutable** (dilarang diedit diam-diam, diubah, digunakan ulang, maupun dihapus).

---

## 8. Aturan Anti-Duplikasi dan Analisis Siklus Hidup (`sale_items` ↔ `invoice_items`)

### 8.1 Kelemahan Pendekatan Naif `UNIQUE(sale_item_id)`
Pada PRD Sec 9.4 disarankan constraint `invoice_items.sale_item_id UNIQUE`. Jika diterapkan apa adanya tanpa analisis siklus hidup, timbul **konflik desain kritis**:
- **Konflik Pembatalan & Penagihan Ulang:** Jika Invoice #1 (`issued`) memuat `sale_item #10`, lalu Invoice #1 dibatalkan (`cancelled`) dan baris histori Invoice #1 harus tetap disimpan untuk audit trail (`PRD BR-BILL-04`, `NFR-SEC-07`), maka kolom `sale_item_id = 10` masih berada di tabel `invoice_items`. Akibatnya, `UNIQUE(sale_item_id)` akan **memblokir** pembuatan Invoice #2 untuk `sale_item #10` meskipun statusnya sudah kembali `'unbilled'`!
- **Konflik Multi-Draft:** Jika `UNIQUE(sale_item_id)` tidak berlaku pada draft atau jika sistem tidak mengklaim item saat draft dibuat, dua draft invoice dapat memilih `sale_item #10` secara bersamaan lalu bentrok saat salah satunya diterbitkan.

### 8.2 Evaluasi Alternatif Arsitektur Anti-Duplikasi (Diperbarui P5.0.2: Alt 3B Lock-on-Issue)

| Alternatif | Mekanisme Database | Kelebihan | Kekurangan / Konflik | Penilaian P5.0.2 |
|---|---|---|---|---|
| **Alt 1: `UNIQUE(sale_item_id)` Tunggal + Hapus Baris Saat Void** | `sale_item_id` unik; saat invoice void, `invoice_items` dihapus. | Sederhana secara skema. | **Merusak audit trail:** Rincian invoice yang pernah diterbitkan lalu dibatalkan hilang dari tabel relasional. | **Ditolak** |
| **Alt 2: Validasi Aplikasi + `sale_items.billing_status` Saja** | Tanpa constraint unik aktif di `invoice_items`; mengandalkan `billing_status` & lock. | Tidak menghalangi histori void. | Tidak memiliki jaring pengaman DB-level apabila terjadi race/bug saat penerbitan paralel. | **Kurang Kuat** |
| **Alt 3A: Exclusive Draft Reservation (`active_sale_item_id` terisi sejak Draft)** | `active_sale_item_id = sale_item_id` diisi saat `draft` maupun `issued`. | Dua draft tidak bisa memilih item sama sejak awal. | Menambah kompleksitas reservasi draft, lock antar-draft, dan menyembunyikan item dari draft lain meski belum resmi diterbitkan. | **Diturunkan dari MVP (Over-engineered untuk MVP)** |
| **Alt 3B (`[DECIDED — P5.2.3]`): Lock-on-Issue dengan `active_sale_item_id` (`NULL`able `UNIQUE`)** | Selama `draft`, `active_sale_item_id = NULL` (draft tidak memiliki klaim aktif atas `SaleItem`). Tepat saat `issue`, transaksi atomik mengunci `Sale -> SaleItem` secara deterministik dan mengisi `active_sale_item_id = sale_item_id`; konflik menyebabkan rollback penuh. Klaim hanya dilepaskan melalui mekanisme pembatalan (`cancelled` -> `active_sale_item_id = NULL`) yang nantinya disetujui (`TBD-11`) tanpa menghapus baris histori. | 1. **Paling ramping & sederhana untuk MVP** tanpa mekanisme reservation draft.<br>2. Perlindungan anti-double billing DB-level via `UNIQUE(active_sale_item_id)` untuk seluruh invoice `issued` aktif.<br>3. Histori invoice `cancelled` tetap utuh 100% dan mendukung re-billing. | Jika dua draft memuat item yang sama, hanya draft pertama yang berhasil issue; draft kedua tertolak dengan rollback penuh & pesan konflik yang jelas agar dapat menghapus Bon stale. | **DECIDED (`TBD-P5-B` Final MVP)** |

### 8.3 Matriks Siklus Hidup Bon & Item Sumber (`Whole-Bon Billing` + `Alt 3B Lock-on-Issue`)

Matriks berikut menggunakan aturan final **Whole-Bon Billing (`TBD-04/16 DECIDED`)**, keputusan final **Alt 3B (`Lock-on-Issue`) (`TBD-P5-B DECIDED`)**, dan **kontrak ketat Phase 4**:

| Kondisi Bon (`sales`) & `invoice` | `sales.status` | `sales.billing_status` / `sale_items.billing_status` | `invoice.status` | `invoice_items.active_sale_item_id` | Boleh Dipilih Draft Lain? | Boleh Bon Sumber Dibatalkan (`SaleCancellationService`)? |
|---|---|---|---|---|---|---|
| **1. Belum pernah dipilih** | `posted` | `'unbilled'` / semua `'unbilled'` | *(tidak ada)* | *(tidak ada)* | **YA** *(sebagai Bon utuh)* | **YA** |
| **2. Sedang ada di Draft Invoice A** | `posted` | `'unbilled'` / semua `'unbilled'` *(draft tidak mengunci)* | `draft` | **`NULL`** *(draft tidak mengunci `SaleItem`)* | **YA pada fase draft** *(hanya satu yang boleh berhasil saat `issue`)* | **YA secara teknis Phase 4** (karena masih `unbilled`). *Perilaku wajib Phase 5:* Draft invoice **tidak otomatis issued**, `issueInvoice()` memvalidasi ulang status `Sale` (`posted`), kelengkapan seluruh item Bon, & `SaleItem` (`unbilled`), dan Bon yang konflik/batal ditolak dengan pesan jelas agar dapat dikeluarkan utuh dari draft. |
| **3. Bon Dikeluarkan dari Draft / Draft Dibuang** | `posted` | `'unbilled'` / semua `'unbilled'` | *(baris Bon dihapus utuh)* | *(baris dihapus)* | **YA** | **YA** |
| **4. Invoice A Diterbitkan (`issued`)** | `posted` | **`'billed'`** / seluruh item **`'billed'`** | `issued` | **`= sale_item_id`** *(pada seluruh item Bon tersebut)* | **TIDAK** (seluruh Bon hilang dari kandidat; Draft B yang terlanjur memuat Bon/item ini ditolak saat `issue` dengan pesan konflik jelas agar dapat dihapus dari draft) | **TIDAK** (`SaleCancellationService` menolak keras dengan `CannotCancelBilledSaleException` / HTTP 409) |
| **5. Invoice A Dibatalkan / Void (`cancelled`)** *(bila `TBD-11` disetujui)* | `posted` | **`'unbilled'`** / seluruh item **`'unbilled'`** *(dipulihkan utuh jika kondisi sumber valid)* | `cancelled` *(histori utuh)* | **`NULL`** *(klaim aktif seluruh item Bon dilepas)* | **YA** *(seluruh Bon dapat ditagihkan kembali secara utuh pada invoice baru)* | **YA** (karena seluruh item Bon kembali `'unbilled'`) |

> [!IMPORTANT]
> Kebijakan **Whole-Bon Billing** (`TBD-04` & `TBD-16` — **P5.0.3**) dan mekanisme anti-double billing **Alt 3B (Lock-on-Issue)** (`TBD-P5-B` — **P5.2.3**) telah berstatus **`[DECIDED]`** untuk MVP Phase 5: draft tidak memiliki klaim aktif (`active_sale_item_id = NULL`), klaim dibuat atomik saat issuance (`active_sale_item_id = sale_item_id`), unique constraint `active_sale_item_id` menjadi perlindungan anti-double billing, konflik issuance menyebabkan rollback penuh, dan klaim hanya dilepaskan melalui mekanisme cancellation yang nantinya disetujui (`TBD-11`).

---

## 9. Multi-Unit Billing (Relasi Cabang dan Unit Kerja)

Berdasarkan bukti **Nota Tagihan No. 127** (`docs/references/stakeholder/invoices/WhatsApp Image 2026-11-01 at 07.26.30 (1).jpeg`) dan keputusan arsitektur `BR-SALE-13` / `TEC-24`:
1. **Satu Cabang per Invoice (`branches.id`):** Seluruh bukti nota (`122`, `123`, `124`, `125`, `127`, `129`) dan surat pengantar (`128`) selalu ditujukan kepada **satu kantor/cabang penerima** (`KCP Ngunut`, `KCP Bandung Tulungagung`, `KCP Trenggalek`, `KCU Tulungagung`). Tidak ada bukti penggabungan beberapa cabang ke dalam satu nota. Oleh karena itu `invoices.branch_id` bersifat **wajib tunggal**, dan seluruh item dalam satu invoice wajib memenuhi `sale_items -> sales -> branch_id == invoices.branch_id`. *(Penggabungan lintas cabang tidak diizinkan kecuali diusulkan & disetujui terpisah).*
2. **Multi-Unit dalam Satu Cabang (`work_units.id`):** Nota 127 membuktikan unit `FRONTLINER`, `PMC 1`, dan `PMC 2` berada dalam satu Nota Tagihan milik KCU Tulungagung. Karena itu tabel `invoices` **tidak** membatasi `work_unit_id` tunggal di header.
3. **Navigasi Relasional Wajib:** Identitas unit kerja per baris tagihan wajib ditarik dari relasi:
   $$\text{invoice\_items} \longrightarrow \text{sale\_items} \longrightarrow \text{sales} \longrightarrow \text{work\_units}$$
   dan **dilarang** mengambil nama unit dari teks bebas `sale_items.notes`. Untuk menjamin immutabilitas tampilan nota masa lalu apabila `work_units.name` kelak diganti di Master Data, `invoice_items` juga menyimpan snapshot baca `work_unit_id` (FK `restrictOnDelete`) dan `work_unit_name_snapshot` saat item dibekukan, dengan sumber kebenaran relasional tetap via rantai FK `sale_item_id`.

---

## 10. Partial Billing dan Invoice Correction / Cancellation

### 10.1 Keputusan Final Whole-Bon Billing (`TBD-04` & `TBD-16` — `DECIDED` P5.0.3)

Berdasarkan keputusan bisnis final pengguna pada **P5.0.3**, **satu Bon wajib ditagihkan secara utuh dan tidak boleh dipecah ke beberapa invoice** (baik pemecahan per subset baris `sale_items` maupun pemecahan sebagian kuantitas):

| Dimensi | Whole-Bon Billing (**`[DECIDED]` Final MVP Phase 5**) | Jenis 1: Partial per Item dalam 1 Bon *(Ditolak)* | Jenis 2: Partial per Kuantitas Baris *(Ditolak)* |
|---|---|---|---|
| **Aturan Operasional** | Seluruh baris `sale_items` dalam 1 Bon (`sales.id`) wajib masuk bersama ke 1 invoice cabang yang sama. Satu invoice boleh menggabungkan banyak Bon dan multi-unit kerja dalam cabang tersebut. | Memilih sebagian baris `sale_items` di Bon ke Invoice A dan sisanya ke Invoice B. **Dilarang.** | Menagihkan sebagian kuantitas 1 baris `sale_items`. **Dilarang.** |
| **Alur UI & Service** | Bendahara memilih/menghapus **Bon utuh**; backend mewajibkan 100% `sale_items` milik Bon hadir saat `issueInvoice()`. | Tidak disediakan di UI maupun service; pemilihan parsial ditolak dengan domain exception. | Tidak didukung di UI maupun skema. |
| **Dampak ke Skema & Kontrak Phase 4 (`partially_billed`)** | Pada alur normal MVP Phase 5, `sales.billing_status` hanya bertransisi `'unbilled' <-> 'billed'`. **Nilai enum `'partially_billed'` pada skema & model Phase 4 tetap dipertahankan (tidak diubah/dihapus)** demi menjaga keutuhan migrasi & kontrak Phase 4 yang sudah selesai; validator Whole-Bon menolak pemecahan sehingga status `'partially_billed'` tidak diproduksi dalam operasi normal. | Ditolak — tidak ada alur yang memicu transisi menuju `'partially_billed'`. | Ditolak penuh. |

**Aturan Bisnis Whole-Bon yang Mengikat Phase 5:**
1. Satu Bon hanya boleh ditagihkan ke satu invoice.
2. Seluruh item dalam Bon tersebut harus masuk bersama dalam invoice yang sama.
3. Tidak diperbolehkan memilih sebagian item dari Bon untuk ditagihkan terlebih dahulu.
4. Satu invoice boleh menggabungkan beberapa Bon dari cabang yang sama.
5. Penggabungan beberapa unit kerja dalam satu cabang tetap diperbolehkan (`BR-SALE-13`).
6. Bon yang sudah ditagihkan tidak boleh ditagihkan kembali.
7. Apabila invoice dibatalkan sesuai kebijakan yang nantinya disetujui (`TBD-11`), seluruh item Bon yang terkait dilepaskan secara bersamaan (`unbilled`).

### 10.2 Kebijakan Pembatalan (*Void*) dan Koreksi Invoice
- **Prinsip Immutabilitas (`PRD BR-BILL-04`):** Invoice berstatus `'issued'` **tidak pernah boleh diedit** nominal, cabang, atau daftar itemnya secara diam-diam.
- **Bagaimana jika ada kesalahan setelah Invoice terbit (`TBD-11`)?**
  - *Opsi A (Void & Terbit Ulang — `[RECOMMENDATION]`):* Invoice `'issued'` hanya dapat dibatalkan apabila belum menerima pembayaran (`payment_status === 'unpaid'`). Pembatalan mewajibkan alasan (`cancellation_reason`), mempertahankan seluruh histori `invoices` dan `invoice_items` dengan status `'cancelled'`, melepas klaim (`active_sale_item_id = NULL`), serta **hanya mengembalikan item sumber yang memenuhi kondisi valid** ke `sale_items.billing_status = 'unbilled'` lalu menghitung ulang header `sales.billing_status` untuk re-billing apabila sumber Bon masih valid (`posted`, `bon`, cabang sesuai).
  - *Opsi B (Credit Note / Adjustment Invoice Terpisah):* Membutuhkan modul akuntansi nota kredit terpisah dan jurnal kompensasi — terlalu kompleks untuk MVP KoperasiOps yang mengecualikan akuntansi penuh (`PRD Sec 4.2`).
  - **Konsistensi dengan Billing Guard Phase 4:** Pembatalan Invoice di Phase 5 akan mengembalikan status `sale_items` ke `'unbilled'`; barulah setelah itu (jika seluruh item Bon sudah kembali `'unbilled'`) `SaleCancellationService::cancelSale()` di Phase 4 mengizinkan pembatalan Bon asal. Alur dua arah ini selaras 100% dengan pesan error eksplisit yang sudah tertanam di `SaleCancellationService.php#L234`.

---

## 11. Perhitungan Harga, Fee KOP, dan Evaluasi `cooperative_price` Nullable

1. **Sumber Nilai (`Snapshot Inheritance`):**
   - `invoice_items` menyalin langsung nilai snapshot beku dari `sale_items` (`quantity`, `selling_price`, `cooperative_price`, `fee_amount`, `subtotal_selling_price`, `subtotal_cooperative_price`, `subtotal_fee`).
   - Billing **dilarang** membaca harga dari master `products`, menghitung ulang HPP FIFO/Moving Average (`TBD-01`), atau menghitung ulang stok fisik.
2. **Evaluasi Kritis `cooperative_price` Nullable (Audit Schema & `SaleFinancialCalculator`):**
   - **Fakta Schema Aktual:** Pada migration `2026_11_21_000003_create_sale_items_table.php`, `sale_items.cooperative_price` dan `sale_items.subtotal_cooperative_price` bertipe **`DECIMAL(15,2) NULL`**, dan pada `2026_11_21_000002_create_sales_table.php`, `sales.total_cooperative_amount` juga bertipe **`DECIMAL(15,2) NULL`** (sedangkan `fee_amount` dan `subtotal_fee` bertipe `DECIMAL(15,2) NOT NULL DEFAULT 0.00`).
   - **Fakta Service Phase 4:** `SaleFinancialCalculator::extractItemInputs()` dan `normalizeCooperativePrice()` saat ini mewajibkan `cooperative_price` non-null dan `>= 0` pada setiap item Bon (baik `goods` maupun `service`), sehingga seluruh item Bon yang diposting via Phase 4 saat ini memiliki nilai angka konkret.
   - **Aturan Ketat Konsistensi Phase 5 (`TBD-08` Safeguard):**
     - `invoice_items.cooperative_price`, `invoice_items.subtotal_cooperative_price`, dan `invoices.total_cooperative_amount` wajib tetap **`nullable`** agar konsisten 100% dengan snapshot sumber `sale_items` dan `sales`.
     - **Dilarang keras mengubah `null` menjadi `0.00`** pada `invoice_items.cooperative_price` maupun `invoice_items.subtotal_cooperative_price` (jika sumber `null`, target wajib tetap `null`).
     - **Kebutuhan Khusus Jasa (`TBD-08`):** Bukti Surat Pengantar No. 128 untuk layanan fotocopy hanya menunjukkan total tagihan BNI (`Rp1.021.500`) tanpa rincian harga koperasi maupun formula Fee KOP. Phase 5 **tidak boleh mengarang aturan Fee KOP** untuk layanan jasa maupun memaksakan `fee = selling_price - 0.00` jika suatu item jasa kelak memiliki `cooperative_price = NULL`. Apabila seluruh item pada invoice memiliki `subtotal_cooperative_price === NULL`, maka `invoices.total_cooperative_amount` tetap **`NULL`**; apabila ada campuran item ber-harga koperasi dan item bernilai `NULL`, baris `NULL` tetap dipertahankan `NULL` (tidak dianggap `0.00`) serta hanya item non-null yang dijumlahkan sambil menandai ketidaklengkapan rincian koperasi hingga `TBD-08` diputuskan.
3. **BCMath & Overflow Guard:**
   - Mengikuti pola `SaleFinancialCalculator` (`TEC-18`), seluruh penjumlahan total header invoice (`total_selling_amount`, `total_cooperative_amount` bila non-null, `total_fee_amount`) wajib menggunakan `bcadd(..., 2)` dan divalidasi `<= '9999999999999.99'` (`DECIMAL(15,2)`). Dilarang keras memakai `float`.
   - Frontend preview HTML/JS memakai `BigInt` minor units (`decimal-calculator.js` pattern) untuk tampilan responsif tanpa pernah dipercaya server sebagai nilai final (`NFR / PRD Sec 17.3`).
   - **Terminologi UI:** Jangan pernah menamai `Fee KOP` / `total_fee_amount` sebagai *"Laba Bersih"* atau *"Profit Bersih"* (`PRD BR-PRICE-04`, Sec 17.6). Gunakan label **"Fee KOP"** sesuai dokumen stakeholder.

---

## 12. Penomoran Invoice (`TBD-07` — **`DECIDED` 02 Desember 2026**)

1. **Pemisahan Mutlak dari Nomor Bon Phase 4:**
   - `sales.sale_number` memakai `BON-YYYYMM-XXXX`. Nomor tersebut **tidak boleh** digunakan ulang sebagai `invoices.invoice_number`.
2. **Keputusan Final `TBD-07` (`DECIDED` — Manual Document Numbering with Annual Uniqueness):**
   - **Prefix & Format Resmi:** `TLA/KSC/` + 3 digit nomor (`001`–`999`), contoh `TLA/KSC/001`, `TLA/KSC/002`, `TLA/KSC/005`, `TLA/KSC/008`.
   - **Pengisian Manual & Boleh Melompat:** Nomor diisi secara manual oleh Bendahara saat penerbitan dan **tidak** dipaksa berurutan.
   - **Shared Annual Pool (`Januari–Desember`):** Nota Tagihan dan Surat Pengantar berbagi satu kelompok penomoran berdasarkan tahun dokumen (`invoice_date` / `letter_date`). Nomor hanya boleh dipakai 1 kali dalam satu tahun untuk seluruh jenis dokumen, tidak boleh diubah atau digunakan kembali, dan tahun berikutnya boleh mengulang mulai `001`.
3. **Konsekuensi Teknis Terhadap Desain Awal (`P5.1`):**
   - Implementasi awal `P5.1` memakai `document_number_sequences` (auto-increment counter tunggal) dan `UNIQUE(invoice_number)` global pada `invoices`. Keduanya belum mendukung pengulangan `001` pada tahun kalender berbeda maupun nomor lompat manual lintas Nota & Surat Pengantar.
   - Penyesuaian teknis membutuhkan **migration additive** (`document_number_registries` + `invoices.document_year` + unique composite `(document_year, invoice_number)`) tanpa mengubah migrasi lama yang sudah `Ran` serta tanpa mengubah nomor historis. Rincian lengkap ada pada [docs/tbd-07-impact-analysis.md](file:///C:/Projects/Projek-akhir/docs/tbd-07-impact-analysis.md).

---

## 13. Klasifikasi Keputusan (`VERIFIED`, `DECIDED`, `ASSUMPTION`, `RECOMMENDATION`, `TBD`)

### 13.1 Fakta Terverifikasi & Keputusan Terkunci (`VERIFIED` & `DECIDED`)
- **`[VERIFIED]`** Phase 4 menggunakan tabel `sales` & `sale_items` dengan `sale_items.billing_status` (`unbilled`, `billed`, `non_billable`, nullable saat draft) dan `sales.billing_status` (`unbilled`, `partially_billed`, `billed`, `non_billable`) — tidak ada kolom `is_billable` maupun `sales.batch_uuid`.
- **`[VERIFIED]`** Pada schema `sale_items`, kolom `cooperative_price` dan `subtotal_cooperative_price` bertipe `DECIMAL(15,2) NULL`, sedangkan `SaleFinancialCalculator` Phase 4 saat ini mewajibkan input `cooperative_price >= 0` untuk item Bon.
- **`[VERIFIED]`** `SaleCancellationService::cancelSale()` memblokir pembatalan Bon apabila header tidak `unbilled` atau ada item yang tidak `unbilled`, dan mengunci `Sale -> SaleItem (id ASC) -> Product ASC -> StockMutation ASC`.
- **`[VERIFIED]`** Bukti Nota 127 menggabungkan multi-unit (`FRONTLINER`, `PMC 1`, `PMC 2`) dalam 1 cabang (`KCU Tulungagung`), sedangkan seluruh contoh Nota (`122–129`) masing-masing hanya ditujukan ke satu Cabang BNI.
- **`[VERIFIED]`** Runtime memakai Laravel 12.70.2, PHP 8.2.12, MySQL `ONLY_FULL_GROUP_BY` aktif, `APP_TIMEZONE=Asia/Jakarta`, `DB_TIMEZONE=+07:00`, dan Blade + Tailwind CSS 4 + Vanilla JS tanpa Livewire (`TEC-04`, `TEC-26`).
- **`[DECIDED — Kontrak Phase 4, P5.0.3 & P5.2.3]`** Seleksi kandidat wajib `sales.transaction_type = 'bon' AND sales.status = 'posted' AND sales.billing_status = 'unbilled'` serta seluruh `sale_items.billing_status = 'unbilled'` (`BR-SALE-07`); **Whole-Bon Billing (`TBD-04` & `TBD-16` DECIDED):** satu Bon wajib ditagihkan utuh ke satu invoice (tanpa pemecahan item atau kuantitas), multi-Bon dan multi-unit kerja dalam 1 cabang diperbolehkan, sedangkan nilai enum `'partially_billed'` pada Phase 4 tetap dipertahankan pada skema Phase 4 tanpa dihasilkan oleh alur normal MVP; **Alt 3B — Lock-on-Issue (`TBD-P5-B` DECIDED P5.2.3):** draft tidak memiliki klaim aktif (`active_sale_item_id = NULL`), klaim dibuat atomik saat issuance (`active_sale_item_id = sale_item_id`), unique constraint `active_sale_item_id` menjadi perlindungan anti-double billing, konflik issuance menyebabkan rollback penuh, dan klaim hanya dilepaskan melalui mekanisme cancellation yang nantinya disetujui (`TBD-11`); resolusi unit kerja wajib relasional `invoice_items -> sale_items -> sales -> work_units` (`BR-SALE-13`, `TEC-24`); aritmetika uang memakai `bcmath` skala 2 maksimal `9999999999999.99` (`BR-SALE-12`, `TEC-18`); `payment_status` bernilai `NULL` saat draft/cancelled, `'unpaid'` saat issued, tanpa fitur pembayaran di Phase 5.

### 13.2 Asumsi (`ASSUMPTION`) & Rekomendasi Desain (`RECOMMENDATION` — Belum `DECIDED`)
- **`[ASSUMPTION]`** Bendahara menyusun invoice per **satu cabang BNI** dengan mengumpulkan bon-bon belum ditagihkan untuk rentang tanggal bisnis tertentu.
- **`[RECOMMENDATION-P5-C] Invoice Grouping:`** Satu invoice hanya untuk satu cabang (`invoices.branch_id` wajib tunggal), boleh menggabungkan banyak Bon utuh dan banyak unit kerja (`work_units`) dari cabang tersebut.
- **`[RECOMMENDATION-P5-D] Multiple Invoices per Cabang/Periode:`** Satu cabang boleh memiliki lebih dari satu invoice pada periode bulanan yang sama (sesuai bukti Nota 125, 127, 129 di KCU Tulungagung Oktober 2026). **Jangan membuat unique constraint `branch_id + period`**. *(Masih membutuhkan konfirmasi `TBD-P5-A`, bukan `DECIDED`).*
- **`[RECOMMENDATION-P5-E] Invoice Void Minimal & Re-Billing:`** Invoice `issued` hanya dapat dibatalkan jika belum menerima pembayaran (`payment_status === 'unpaid'`). Pembatalan memerlukan alasan wajib (`cancellation_reason`), mempertahankan histori `invoices`/`invoice_items`, dan melepaskan klaim aktif (`active_sale_item_id = NULL`) sehingga **seluruh item Bon terkait secara bersamaan** dikembalikan ke `'unbilled'` untuk re-billing apabila sumber Bon masih `posted`. *(Masih membutuhkan konfirmasi `TBD-11`, bukan `DECIDED`).*
- **`[RECOMMENDATION-P5-F] Lock Hierarchy Lintas Fase:`** Gunakan urutan kunci **`Invoice -> InvoiceItem (id ASC) -> Sale (id ASC) -> SaleItem (id ASC) -> InvoiceNumberSequence`** di dalam `DB::transaction(..., 3)` agar selaras searah dengan `SaleCancellationService` Phase 4 dan mencegah AB-BA lock inversion.

### 13.3 Registri `TBD` Lengkap (Dampak Phase 5, 6, 7 — Tidak Ditutup Sepihak)

| ID | Topik / Pertanyaan Bisnis | Bukti Stakeholder | Dampak Desain Phase 5 | Alternatif Opsi | Rekomendasi / Keputusan Terkini | Status |
|---|---|---|---|---|---|---|
| **TBD-01** | Metode valuasi persediaan (FIFO vs Average vs Pembelian Terakhir) | Kartu stok Pulpy/Aqua/Teh | Tidak berdampak ke angka tagihan (Billing memakai snapshot `sale_items`). | Tetap ditunda ke laporan akuntansi stok. | Billing tidak menghitung HPP/valuasi stok. | **TBD** *(Non-blocking P5.1)* |
| **TBD-02** | Arti operasional istilah `UMC` | Kartu stok Teh Kotak & Aqua | Tidak memengaruhi Phase 5 karena Bon memakai `transaction_type = 'bon'`. | Tetap label historis Inventory. | Tidak memblokir Phase 5. | **TBD** *(Non-blocking P5.1)* |
| **TBD-03** | Definisi Harga Koperasi vs HPP | Nota 122–129 & Kartu Pulpy | Label & makna kolom `cooperative_price` pada invoice. | Disamakan HPP atau harga transfer koperasi. | Pertahankan istilah **"Harga Koperasi"** & **"Fee KOP"** tanpa klaim "Laba Bersih". | **TBD** *(Konfirmasi definisi)* |
| **TBD-04 & TBD-16** | **Partial Billing vs Whole-Bon Billing:** Bolehkah 1 Bon dipecah ke beberapa invoice? | PRD `BR-BILL-03`; Keputusan final pengguna P5.0.3 | Kandidat & Draft dikelola per **Bon utuh (`sales`)**; `issueInvoice()` mewajibkan 100% item Bon masuk bersama; enum `partially_billed` Phase 4 tetap dipertahankan namun tidak diproduksi dalam alur normal MVP. | **(B — Terpilih Final):** Satu Bon wajib ditagihkan utuh ke satu invoice; multi-Bon & multi-unit dalam cabang sama diperbolehkan. | **Whole-Bon Billing (Final P5.0.3)** | **DECIDED (Whole-Bon Billing — P5.0.3)** |
| **TBD-05** | **Partial Payment (Cicilan Pembayaran Invoice)** | Surat 128 & PRD `BR-PAY-02` | Menentukan enum `payment_status` kesiapan Phase 7 di `invoices` (`unpaid \| partially_paid \| paid`) dan guard `cancelInvoice()`. | **(A)** Izinkan `partially_paid`; **(B)** Pelunasan 100% saja. | Sediakan enum `'unpaid'`, `'partially_paid'`, `'paid'` (`NULL` saat draft/cancelled, `'unpaid'` saat issued) dan tolak pembatalan invoice bila status bukan `'unpaid'`. | **TBD** *(Finalisasi di Phase 7)* |
| **TBD-06** | Perlakuan beban non-billable (`Pemberian` & `internal_use`) | Kartu Aqua (`Koperasi`) & Teh Kotak | Tidak masuk Phase 5 (`stock_mutations` non-sale tidak ada di `sales`/`sale_items`). | Tetap terisolasi di Inventory. | Dikecualikan mutlak dari kandidat invoice. | **TBD** *(Non-blocking P5.1)* |
| **TBD-07** | **Format Baku Nomor Invoice & Counter Awal** | Nota `122..129`, Surat `128`, & Keputusan Final `02 Des 2026` | Prefix `TLA/KSC/`, nomor manual 3 digit (`001`–`999`), boleh melompat, shared tahunan Jan–Des lintas Nota & Surat Pengantar, operasional 2027 mulai `001`, reset tiap tahun kalender. Terimplementasi melalui `document_number_registries` + `invoices.document_year`. | **FINAL (`02 Des 2026`):** Shared annual manual registry (`TLA/KSC/001`–`999`). | **Registry Tahunan Bersama + Unique DB `(document_year, sequence_number)` (`docs/tbd-07-impact-analysis.md`)** | **DECIDED & IMPLEMENTED (`02 Des 2026`)** |
| **TBD-08** | **Fee KOP pada Layanan Jasa (Fotocopy)** | Surat 128 (`Rp1.021.500` tanpa rincian KOP/Fee) | Apakah jasa fotocopy boleh memiliki `cooperative_price = NULL` (tanpa Fee KOP) atau tetap mengikuti struktur barang. | **(A)** Tetap ikuti snapshot `sale_items` Phase 4; **(B)** Izinkan `NULL` dan tampilan khusus jasa tanpa Fee KOP. | Pertahankan kolom `cooperative_price` nullable; **jangan ubah `null` menjadi `0.00`** dan jangan mengarang formula Fee KOP jasa. | **TBD** *(Wajib persetujuan sebelum UI/Preview jasa)* |
| **TBD-11** | **Invoice Cancellation Minimal & Re-Billing** | PRD Sec 15.2 & `BR-BILL-04` | Mekanisme koreksi invoice `issued`: aksi Void minimal + re-billing seluruh Bon terkait secara bersamaan vs menolak pembatalan / Credit Note (backlog). | **(A)** Void minimal dengan alasan jika `unpaid`, pulihkan seluruh item Bon terkait ke `'unbilled'` secara bersamaan; **(B)** Tanpa pembatalan / Credit Note ditunda. | `[RECOMMENDATION-P5-E]`: Void minimal `issued` (`unpaid`) dengan alasan & histori utuh; pelepasan item seluruh Bon secara bersamaan. | **TBD** *(Wajib persetujuan sebelum `InvoiceCancellationService`)* |
| **TBD-13** | Batas Minimum Fee KOP (boleh negatif atau >= 0) | Nota 122–129 semuanya positif | Phase 4 menolak fee negatif; Phase 5 mewarisi snapshot `sale_items`. | Tetap validasi konsistensi. | Pertahankan konsistensi `bccomp(fee) >= 0`. | **TBD** *(Non-blocking P5.1)* |
| **TBD-14** | Direct Sales / Kasir Tunai | Kartu `Pulpy` & `Teh Kotak` | Dikecualikan dari Phase 5 (`transaction_type = 'bon'` saja). | Tetap ditunda. | Jangan diaktifkan di Phase 5. | **TBD** *(Non-blocking P5.1)* |
| **TBD-17 & TBD-18** | Nomor Rekening Koperasi & Pejabat Penandatangan | Surat 128 (`[rekening privat]`, `[pejabat manager]`) vs Nota ATK (`Bendahara`) | Konfigurasi identitas penerbit untuk Phase 6 (Document Generator PDF). | Config file vs tabel `settings`. | Simpan di konfigurasi privat tanpa hardcode di kode/fixture/test. | **TBD** *(Non-blocking P5.1; wajib Phase 6)* |
| **TBD-19** | Standarisasi Format Nota ATK vs Air Minum | Nota 122–127 vs Nota 129 (`FEE KOP` vs `KEUNTGN`) | Urutan kolom pratinjau HTML & template PDF Phase 6. | Standar seragam format ATK. | Pratinjau HTML Phase 5 mengikuti urutan standar ATK (BNI -> Koperasi -> Fee KOP). | **TBD** *(Konfirmasi untuk Phase 6)* |
| **TBD-P5-A** | **Multiple Invoice per Cabang & Periode:** Bolehkah 1 cabang punya >1 invoice pada bulan yang sama? | Nota 125, 127, 129 (KCU Tulungagung Okt 2026) | Ada/tidaknya pembatasan unik `(branch_id, period)` pada tabel `invoices`. | **(A)** Izinkan >1 invoice per cabang/bulan; **(B)** Batasi 1 invoice/cabang/bulan. | `[RECOMMENDATION-P5-D]`: Izinkan multiple invoice per cabang/bulan; jangan buat unique constraint `branch + period`. | **TBD** *(Wajib persetujuan sebelum P5.1)* |
| **TBD-P5-B** | **Strategi Klaim Item Draft vs Issue:** Alt 3B (*Lock-on-Issue*) vs Alt 3A (*Exclusive Draft Reservation*). | PRD `BR-BILL-02` & Arahan MVP P5.0.2; Keputusan final P5.2.3 | Draft tidak memiliki klaim aktif (`active_sale_item_id = NULL`); klaim dibuat atomik saat `issue`; unique constraint `active_sale_item_id` mencegah double billing; konflik menyebabkan rollback penuh; pelepasan hanya via cancellation yang disetujui (`TBD-11`). | **Alt 3B (Lock-on-Issue)** *(Terpilih Final)* vs Alt 3A. | **Alt 3B — Lock-on-Issue (Final P5.2.3)** | **DECIDED (Alt 3B Lock-on-Issue — P5.2.3)** |

---

## 14. Risiko dan Dependensi Phase 6 & Phase 7

1. **Dependensi ke Phase 6 (Document Generator):**
   - Phase 6 membutuhkan data invoice yang **sudah dibekukan snapshotnya** (`branch_name_snapshot`, `work_unit_name_snapshot`, `item_name_snapshot`, `unit_name_snapshot`, `quantity`, `selling_price`, `cooperative_price`, `fee_amount`, serta referensi sumber `sales.sale_number`, `transaction_date`).
   - Phase 6 akan menghasilkan PDF Nota Tagihan (`Nota 122–129`) dan PDF Surat Pengantar (`Surat 128`), termasuk informasi terbilang, rekening tujuan, dan pejabat penandatangan dari konfigurasi privat (`TBD-17`, `TBD-18`).
2. **Dependensi ke Phase 7 (Payment):**
   - Phase 7 akan menambahkan tabel `payments` & `payment_attachments` yang merujuk `invoices.id` (`restrictOnDelete()`).
   - Oleh karena itu tabel `invoices` Phase 5 perlu memiliki kolom `payment_status` (`enum('unpaid','partially_paid','paid') nullable`, bernilai `NULL` saat `draft`/`cancelled` dan `'unpaid'` saat `issued`) sebagai batas integrasi yang jelas agar `InvoiceCancellationService` menolak pembatalan invoice yang sudah terbayar (`payment_status !== 'unpaid'`).
3. **Risiko Two-Draft Overlap & Cross-Phase Race Condition:**
   - Pada model **Alt 3B (`Lock-on-Issue`)**, dua draft dapat berisi Bon yang sama; draft kedua yang mencoba `issue` setelah draft pertama terbit (atau jika Bon sumber batal) harus tertolak bersih pada `InvoiceIssuanceService` dengan pesan konflik terjelaskan dan penghapusan Bon stale dari draft. Lock order searah `Invoice -> InvoiceItem -> Sale ASC -> SaleItem ASC` mencegah deadlock inversion dengan Phase 4 `SaleCancellationService`.

---

## 15. Acceptance Criteria MVP Phase 5 (Setelah Implementasi Disetujui)

1. Seluruh halaman/endpoint Billing dilindungi middleware `auth`.
2. Halaman Kandidat Tagihan hanya menampilkan Bon utuh dari transaksi dengan `transaction_type = 'bon'`, `status = 'posted'`, dan `sales.billing_status = 'unbilled'` (seluruh item `'unbilled'`).
3. Filter cabang, rentang tanggal (`sales.transaction_date` WIB), serta pencarian/filter dasar berfungsi dan seluruh query summary/agregasi berjalan tanpa error pada MySQL `ONLY_FULL_GROUP_BY`.
4. Satu Invoice hanya untuk satu `branch_id`, dapat menggabungkan beberapa **Bon secara utuh** dan beberapa `work_units` pada cabang tersebut secara relasional (`invoice_items -> sale_items -> sales -> work_units`), dan satu cabang diperbolehkan memiliki >1 invoice pada periode bulan yang sama (menunggu konfirmasi akhir `TBD-P5-A`).
5. Satu Bon **tidak dapat dipecah** ke beberapa invoice (pemilihan parsial maupun penerbitan dengan item Bon tidak lengkap wajib ditolak); tidak ada Bon/SaleItem yang dapat masuk ke dua invoice `issued` aktif sekaligus (dijamin constraint `uq_invoice_items_active_sale_item`, row lock `Sale -> ALL SaleItem`, dan validasi kelengkapan Whole-Bon pada `InvoiceIssuanceService`).
6. Saat Invoice diterbitkan: `invoice_number` unik diterbitkan atomik (`TBD-07`), seluruh `invoice_items` mengisi `active_sale_item_id = sale_item_id`, seluruh `sale_items.billing_status` berubah menjadi `'billed'`, `sales.billing_status` berubah menjadi `'billed'` (tanpa memproduksi `'partially_billed'` di alur normal MVP dan tanpa menghapus enum `'partially_billed'` Phase 4), `payment_status = 'unpaid'`, dan seluruh total dihitung server via BCMath `DECIMAL(15,2)` tanpa mengubah `cooperative_price = NULL` menjadi `0.00`.
7. `SaleCancellationService` Phase 4 otomatis menolak pembatalan Bon yang berstatus `'billed'` atau `'partially_billed'`.
8. Invoice `'issued'` immutable; bila void minimal disetujui (`TBD-11`), pembatalan hanya diizinkan pada `payment_status = 'unpaid'` dengan alasan wajib, melepas `active_sale_item_id = NULL`, mengembalikan **seluruh item dan header Bon terkait secara bersamaan** ke `'unbilled'`, dan mempertahankan histori invoice batal.
