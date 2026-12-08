# PHASE 5 — BILLING / INVOICING TECHNICAL DESIGN SPECIFICATION
**Proyek:** KoperasiOps  
**Fase:** Phase 5 — Billing & Penagihan Cabang/Unit Kerja BNI  
**Peran:** Senior Laravel Architect & Database Designer  
**Versi Dokumen:** 5.0.2-MVP-TECH  
**Tanggal:** 27 November 2026  
**Status:** DESIGN SPECIFICATION FOR APPROVAL (MVP SCOPE PRIORITIZED) — BELUM ADA KODE ATAU MIGRATION YANG DIBUAT  

---

## 1. Konteks Arsitektur & Prioritas Scope MVP (P5.0.2)

Dokumen desain teknis ini dibangun di atas fondasi terverifikasi repository `C:\Projects\Projek-akhir` pasca Phase 1–4, dan telah **disederhanakan/diprioritaskan ulang sesuai arahan P5.0.2** untuk berfokus pada alur penagihan inti (tanpa *draft reservation* kompleks dan tanpa fitur Phase 6/7/akuntansi lanjutan):
- **Runtime & Framework:** PHP `8.2.12`, Laravel `12.70.2`, ekstensi `bcmath` aktif.
- **Database:** MySQL XAMPP (`koperasi_ops`, `strict => true` dengan `ONLY_FULL_GROUP_BY` aktif) dan SQLite `:memory:` untuk test suite `php tests/runner.php` (saat ini **314 tests, 2.093 assertions PASS**).
- **Standar Waktu (`TEC-26`):** `APP_TIMEZONE=Asia/Jakarta`, `DB_TIMEZONE=+07:00`, penyimpanan `DATE`/`DATETIME` mengikuti jam operasional WIB (`Asia/Jakarta`) tanpa silent fallback ke tengah malam maupun `now()`.
- **Frontend Stack (`TEC-04`):** Server-rendered Blade + Tailwind CSS 4 + Vite + Vanilla JS + Fetch API selektif (`BigInt` kalkulator preview). Tanpa Livewire, React, atau Vue.
- **Integrasi Domain Phase 4:**
  - Tabel aktual: `branches`, `work_units`, `products`, `units`, `stock_mutations`, `sale_number_sequences`, `sales`, `sale_items`.
  - Services Phase 4: `SaleDraftService`, `SalePostingService`, `SaleCancellationService`, `SaleFinancialCalculator`, `SaleNumberService`.
  - **Pelajaran Hotfix Phase 4:** Query agregasi Eloquent setelah `->withCount()` tidak boleh memanggil `->selectRaw()` secara aditif tanpa `->reorder()->select(...)`, agar tidak memicu error `SQLSTATE[42000]: 1055` di MySQL `ONLY_FULL_GROUP_BY`.

---

## 2. ERD Konseptual Phase 5 (Integrasi Phase 2 & Phase 4)

```mermaid
erDiagram
    BRANCHES ||--o{ WORK_UNITS : "memiliki unit kerja"
    BRANCHES ||--o{ SALES : "cabang pemohon Bon"
    WORK_UNITS ||--o{ SALES : "unit pemohon Bon"
    USERS ||--o{ INVOICES : "membuat / menerbitkan / membatalkan"
    BRANCHES ||--o{ INVOICES : "cabang penerima tagihan"

    SALES ||--|{ SALE_ITEMS : "memiliki rincian item"
    INVOICES ||--|{ INVOICE_ITEMS : "memiliki baris tagihan"
    SALE_ITEMS ||--o{ INVOICE_ITEMS : "sumber item historis (0..1 aktif)"

    INVOICE_NUMBER_SEQUENCES {
        bigint id PK
        string document_type "invoice"
        string period "YYYYMM atau ALL (TBD-07)"
        unsigned_int current_sequence
    }

    BRANCHES {
        bigint id PK
        string code UK
        string name UK
        boolean is_active
    }

    WORK_UNITS {
        bigint id PK
        bigint branch_id FK
        string code
        string name
        boolean is_active
    }

    SALES {
        bigint id PK
        string sale_number UK "BON-YYYYMM-XXXX"
        enum transaction_type "bon, direct"
        bigint branch_id FK
        bigint work_unit_id FK
        string pic_name
        date transaction_date
        enum status "draft, posted, cancelled"
        enum billing_status "unbilled, partially_billed, billed, non_billable"
    }

    SALE_ITEMS {
        bigint id PK
        bigint sale_id FK
        bigint product_id FK
        bigint unit_id FK
        enum item_type "goods, service"
        string item_name_snapshot
        string unit_name_snapshot
        unsigned_int quantity
        decimal selling_price
        decimal cooperative_price "nullable"
        decimal fee_amount
        decimal subtotal_selling_price
        decimal subtotal_cooperative_price "nullable"
        decimal subtotal_fee
        enum billing_status "unbilled, billed, non_billable"
    }

    INVOICES {
        bigint id PK
        string invoice_number UK "nullable on draft, mandatory on issue"
        bigint branch_id FK "mandatory NOT NULL"
        string branch_name_snapshot
        string branch_code_snapshot "nullable"
        date invoice_date
        date period_start "nullable"
        date period_end "nullable"
        string subject "nullable"
        enum status "draft, issued, cancelled"
        enum payment_status "nullable on draft, unpaid on issue"
        decimal total_selling_amount
        decimal total_cooperative_amount "nullable"
        decimal total_fee_amount
        text notes "nullable"
        bigint created_by FK
        bigint issued_by FK "nullable"
        timestamp issued_at "nullable"
        bigint cancelled_by FK "nullable"
        timestamp cancelled_at "nullable"
        text cancellation_reason "nullable"
    }

    INVOICE_ITEMS {
        bigint id PK
        bigint invoice_id FK
        bigint sale_item_id FK "histori & navigasi ke sales"
        bigint active_sale_item_id UK "nullable UNIQUE lock anti-double-billing"
        bigint work_unit_id FK "nullable fallback / relasi unit"
        string sale_number_snapshot
        date transaction_date_snapshot
        string work_unit_name_snapshot
        enum item_type "goods, service"
        string item_name_snapshot
        string item_code_snapshot "nullable"
        string unit_name_snapshot
        unsigned_int quantity
        decimal selling_price
        decimal cooperative_price "nullable"
        decimal fee_amount
        decimal subtotal_selling_price
        decimal subtotal_cooperative_price "nullable"
        decimal subtotal_fee
    }
```

---

## 3. Relasi `invoices` dan `invoice_items` dengan `sales` dan `sale_items`

1. **`invoices.branch_id` $\rightarrow$ `branches.id` (`restrictOnDelete`):**
   - Setiap invoice ditujukan kepada tepat satu Cabang BNI (`NOT NULL`, wajib aktif saat pembuatan draft maupun issue). *Catatan: Mewajibkan `branch_id` sejak pembuatan draft mencegah tercampurnya Bon lintas cabang di dalam satu keranjang draft invoice.*
2. **`invoice_items.invoice_id` $\rightarrow$ `invoices.id` (`restrictOnDelete`):**
   - Hubungan induk-anak antara header dan baris tagihan. Penghapusan paksa dilarang pada tingkat FK maupun model event untuk status `issued`/`cancelled`; penghapusan `draft` dilakukan oleh service dengan urutan children terlebih dahulu (`InvoiceDraftService::deleteDraft`).
3. **`invoice_items.sale_id` $\rightarrow$ `sales.id` (`restrictOnDelete`) & `invoice_items.sale_item_id` $\rightarrow$ `sale_items.id` (`restrictOnDelete`):**
   - **Aturan Final Whole-Bon Billing (`TBD-04` & `TBD-16` `DECIDED` P5.0.3):** Satu Bon (`sales.id`) wajib masuk dan dikeluarkan **secara utuh** (100% seluruh baris `sale_items`-nya masuk bersama ke invoice yang sama; tidak boleh dipecah antar invoice).
   - **Jalur Relasional Wajib (`BR-SALE-13` / `TEC-24`):**
     $$\text{InvoiceItem} \xrightarrow{\text{saleItem()}} \text{SaleItem} \xrightarrow{\text{sale()}} \text{Sale} \xrightarrow{\text{workUnit()}} \text{WorkUnit}$$
   - Menyimpan `sale_id` secara eksplisit di `invoice_items` (disertai guard model bahwa `invoice_items.sale_id === sale_items.sale_id`) mempercepat grouping/pelepasan per Bon utuh sekaligus menjaga keterlacakan item per baris untuk perhitungan harga & Phase 6 PDF.
4. **Kapasitas Multi-Bon & Multi-Unit dalam Satu Cabang:**
   - Satu Invoice boleh menggabungkan banyak Bon (`sales`) dan banyak unit kerja (`work_units`, contoh `FRONTLINER`, `PMC 1`, `PMC 2`) selama seluruh `sales.branch_id === invoices.branch_id`. Karena `invoices` **tidak** memiliki `work_unit_id` maupun `sale_id` tunggal di header, agregasi multi-Bon multi-unit tetap berjalan murni relasional.

---

## 4. Usulan Skema & Tipe Data Tabel Baru

### 4.1 Tabel `invoice_number_sequences`

| Kolom | Tipe Data | Nullable | Default / Constraint | Keterangan |
|---|---|---|---|---|
| `id` | `bigint unsigned` | No | PK | ID baris sequence |
| `document_type` | `varchar(30)` | No | `'invoice'`, Unique Composite (1) | Tipe dokumen (`'invoice'`; mendukung perluasan misal `'cover_letter'` di Phase 6 jika disetujui) |
| `period` | `varchar(10)` | No | Unique Composite (2) | Periode sequence (`'YYYYMM'`, `'YYYY'`, atau `'GLOBAL'` sesuai keputusan `TBD-07`) |
| `current_sequence` | `int unsigned` | No | `0` | Angka urut terakhir yang dialokasikan |
| `created_at`, `updated_at` | `timestamp` | Yes | - | Timestamps standar Laravel |

### 4.2 Tabel `invoices`

| Kolom | Tipe Data | Nullable | Default / Constraint | Keterangan |
|---|---|---|---|---|
| `id` | `bigint unsigned` | No | PK | ID internal invoice |
| `invoice_number` | `varchar(50)` | **Yes** | **Unique Index** | `NULL` pada draft; diterbitkan atomik saat `issued` (`TBD-07`) |
| `branch_id` | `bigint unsigned` | No | FK `branches.id`, `restrictOnDelete`, Index | Cabang penerima tagihan (1 Invoice = 1 Cabang) |
| `branch_name_snapshot` | `varchar(150)` | No | - | Snapshot nama cabang saat dibuat/diterbitkan |
| `branch_code_snapshot` | `varchar(30)` | Yes | - | Snapshot kode cabang |
| `invoice_date` | `date` | No | Index | Tanggal dokumen tagihan (`YYYY-MM-DD`, WIB) |
| `period_start` | `date` | Yes | Index | Tanggal awal periode Bon yang dicakup (opsional/filter dokumen) |
| `period_end` | `date` | Yes | Index | Tanggal akhir periode Bon yang dicakup |
| `subject` | `varchar(200)` | Yes | - | Perihal ringkas tagihan (misal: ATK & Minuman Oktober 2026) |
| `status` | `enum('draft','issued','cancelled')` | No | `'draft'`, Index | Siklus hidup invoice |
| `payment_status` | `enum('unpaid','partially_paid','paid')` | **Yes** | `NULL` (default), Index | `NULL` selama `draft` dan `cancelled`; diset `'unpaid'` saat `issued`. Belum ada fitur pembayaran di Phase 5; dicadangkan untuk Phase 7 (`Payment`). |
| `total_selling_amount` | `decimal(15,2)` | No | `'0.00'` | $\sum \text{subtotal\_selling\_price}$ (BCMath) |
| `total_cooperative_amount` | `decimal(15,2)` | **Yes** | **`NULL` (tanpa default `0.00`)** | $\sum \text{subtotal\_cooperative\_price}$ untuk item non-null; tetap `NULL` bila seluruh item bernilai `NULL` (`TBD-08`). |
| `total_fee_amount` | `decimal(15,2)` | No | `'0.00'` | $\sum \text{subtotal\_fee}$ |
| `notes` | `text` | Yes | - | Catatan operasional tagihan |
| `created_by` | `bigint unsigned` | No | FK `users.id`, `restrictOnDelete` | Bendahara pembuat |
| `issued_by` | `bigint unsigned` | Yes | FK `users.id`, `nullOnDelete` | Bendahara penerbit |
| `issued_at` | `timestamp` | Yes | - | Timestamp audit penerbitan |
| `cancelled_by` | `bigint unsigned` | Yes | FK `users.id`, `nullOnDelete` | Bendahara pembatal |
| `cancelled_at` | `timestamp` | Yes | - | Timestamp audit pembatalan |
| `cancellation_reason` | `text` | Yes | - | Alasan wajib pembatalan / void |
| `created_at`, `updated_at` | `timestamp` | Yes | - | Timestamps standar |

### 4.3 Tabel `invoice_items`

| Kolom | Tipe Data | Nullable | Default / Constraint | Keterangan |
|---|---|---|---|---|
| `id` | `bigint unsigned` | No | PK | ID baris item tagihan |
| `invoice_id` | `bigint unsigned` | No | FK `invoices.id`, `restrictOnDelete`, Unique (1), Index (1) | Header invoice induk |
| `sale_id` | `bigint unsigned` | No | FK `sales.id`, `restrictOnDelete`, Index (2) | Induk Bon sumber (seluruh `sale_items` dari `sale_id` ini wajib masuk utuh dalam satu invoice) |
| `sale_item_id` | `bigint unsigned` | No | FK `sale_items.id`, `restrictOnDelete`, Unique (2) | Baris item Bon sumber (permanen untuk audit trail; wajib identik induk `sale_id`-nya) |
| `active_sale_item_id` | `bigint unsigned` | **Yes** | **Unique Index** `uq_invoice_items_active_sale_item` | Penjaga anti-double-billing DB-level (`Alt 3B Lock-on-Issue` — **`TBD-P5-B` DECIDED P5.2.3**): draft tidak memiliki klaim aktif (`NULL`), klaim dibuat atomik saat `issued` (`= sale_item_id` pada seluruh item Bon), konflik menyebabkan rollback penuh, dan klaim hanya dilepaskan melalui mekanisme cancellation yang nantinya disetujui (`TBD-11`). |
| `work_unit_id` | `bigint unsigned` | No | FK `work_units.id`, `restrictOnDelete`, Index | Referensi unit kerja sumber dari `sales.work_unit_id` untuk agregasi/grouping cepat |
| `sale_number_snapshot` | `varchar(50)` | No | - | Snapshot `sales.sale_number` |
| `transaction_date_snapshot` | `date` | No | - | Snapshot `sales.transaction_date` |
| `work_unit_name_snapshot` | `varchar(100)` | No | - | Snapshot `work_units.name` saat dibekukan |
| `item_type` | `enum('goods','service')` | No | - | Snapshot `sale_items.item_type` |
| `item_name_snapshot` | `varchar(255)` | No | - | Snapshot `sale_items.item_name_snapshot` |
| `item_code_snapshot` | `varchar(50)` | Yes | - | Snapshot `sale_items.item_code_snapshot` |
| `unit_name_snapshot` | `varchar(50)` | No | - | Snapshot `sale_items.unit_name_snapshot` |
| `quantity` | `int unsigned` | No | - | Snapshot `sale_items.quantity` ($\ge 1$ utuh) |
| `selling_price` | `decimal(15,2)` | No | - | Snapshot harga penagihan BNI satuan |
| `cooperative_price` | `decimal(15,2)` | Yes | - | Snapshot harga koperasi satuan |
| `fee_amount` | `decimal(15,2)` | No | `'0.00'` | Snapshot Fee KOP satuan |
| `subtotal_selling_price` | `decimal(15,2)` | No | - | Snapshot subtotal penagihan BNI |
| `subtotal_cooperative_price` | `decimal(15,2)` | Yes | - | Snapshot subtotal koperasi |
| `subtotal_fee` | `decimal(15,2)` | No | `'0.00'` | Snapshot subtotal Fee KOP |
| `notes` | `text` | Yes | - | Catatan baris opsional |
| `created_at`, `updated_at` | `timestamp` | Yes | - | Timestamps standar |

> [!NOTE]
> `invoices` dan `invoice_items` **tidak** menggunakan `SoftDeletes`. Draft dihapus permanen via `deleteDraft()` sebelum bernomor; dokumen `issued` dan `cancelled` bersifat abadi (*immutable historical ledger*), terlindungi FK `restrictOnDelete()` dan model `deleting` guard.

---

## 5. Foreign Key, Unique Constraints, dan Index

| Tabel | Nama Constraint / Index | Kolom | Tujuan |
|---|---|---|---|
| `invoice_number_sequences` | `uq_invoice_sequences_type_period` (`UNIQUE`) | `(document_type, period)` | Menjamin tepat 1 baris counter per tipe & periode untuk `lockForUpdate()`. |
| `invoices` | `invoices_invoice_number_unique` (`UNIQUE`) | `(invoice_number)` | Mencegah duplikasi nomor tagihan resmi; memperbolehkan banyak `NULL` saat `draft`. |
| `invoices` | `idx_invoices_branch_status_date` (`INDEX`) | `(branch_id, status, invoice_date)` | Performa filter daftar invoice & summary count. |
| `invoices` | `idx_invoices_status_payment` (`INDEX`) | `(status, payment_status)` | Persiapan filter penagihan belum dibayar (Phase 7). |
| `invoice_items` | `uq_invoice_items_invoice_sale_item` (`UNIQUE`) | `(invoice_id, sale_item_id)` | Mencegah `sale_item` yang sama masuk dua baris di invoice yang sama. |
| `invoice_items` | **`uq_invoice_items_active_sale_item` (`UNIQUE`)** | **`(active_sale_item_id)`** | **Benteng anti-double-billing DB-level per item** pada invoice `issued` sambil membolehkan `NULL` pada `draft` dan histori `cancelled`. |
| `invoice_items` | `idx_invoice_items_invoice_sale` (`INDEX`) | `(invoice_id, sale_id)` | Mempercepat verifikasi kelengkapan Whole-Bon dan pelepasan Bon utuh dari draft/void. |
| `invoice_items` | `idx_invoice_items_sale` (`INDEX`) | `(sale_id)` | Mempercepat penelusuran histori invoice dari suatu Bon (`sales`). |
| `invoice_items` | `idx_invoice_items_sale_item` (`INDEX`) | `(sale_item_id)` | Mempercepat penelusuran histori invoice dari suatu item Bon. |
| `invoice_items` | `idx_invoice_items_invoice_work_unit` (`INDEX`) | `(invoice_id, work_unit_id, id)` | Mengelompokkan item per Unit Kerja secara deterministik untuk HTML Preview & Phase 6 PDF (pola Nota 127). |

### 5.1 Audit Constraint Database Whole-Bon (`uq_invoice_items_active_sale_item` vs Pemecahan Bon)

**Pertanyaan Audit:** Apakah `uq_invoice_items_active_sale_item` (`UNIQUE(active_sale_item_id)`) **sendirian** sudah cukup mencegah 1 Bon dipecah ke dua invoice di level SQL mentah?

**Jawaban Jujur:** **Tidak cukup sendirian pada level SQL mentah.** `UNIQUE(active_sale_item_id)` secara ketat mencegah *satu baris `sale_item_id` yang sama* ditagihkan aktif oleh dua invoice berbeda, tetapi pada level DDL murni ia **tidak mencegah** skenario teoretis di mana Invoice A menagih `sale_item #10` (milik `Sale #5`) sementara Invoice B menagih `sale_item #11` (juga milik `Sale #5`).

**Keputusan Arsitektural 3 Tabel + 4 Lapisan Pertahanan Whole-Bon (MVP Phase 5):**
Untuk menjaga struktur tetap ramping dengan **3 tabel inti (`invoice_number_sequences`, `invoices`, `invoice_items`)** tanpa menambah tabel pivot ke-4 (`invoice_sales`), keutuhan satu Bon dijaga oleh gabungan **4 lapisan pertahanan berikut**:
1. **Kolom Relasional `invoice_items.sale_id` (`FK -> sales.id`):** Setiap baris item invoice terikat eksplisit ke header Bon sumber (dengan model guard `InvoiceItem::saving` yang memaksa `$invoiceItem->sale_id === $saleItem->sale_id`).
2. **Kandidat & Draft Level Bon Utuh (`InvoiceCandidateQueryService` & `InvoiceDraftService`):** UI dan service hanya mengizinkan penambahan/penghapusan **per `sale_id` utuh** (`sales.billing_status === 'unbilled'` dengan seluruh `sale_items` `'unbilled'`), sehingga 100% item Bon disalin bersama ke draft.
3. **Row Lock Header `Sale` + Validasi Kelengkapan 100% Saat `issueInvoice()`:** Pada batas transaksi atomik, `InvoiceIssuanceService` mengunci `Sale (id ASC)` dan **SELURUH `SaleItem` milik setiap `$sale`** (`SaleItem::whereIn('sale_id', $saleIds)->orderBy('id', 'asc')->lockForUpdate()->get()`), lalu memverifikasi:
   - `$sale->billing_status === 'unbilled'` dan `$sale->status === 'posted'`;
   - **Kelengkapan 100%:** himpunan `sale_item_id` untuk `$sale->id` di draft **wajib identik dan sama jumlahnya** dengan himpunan seluruh `sale_items` aktual milik `$sale->id` (menolak keras `IncompleteBonSelectionException` bila sebagian item tertinggal atau ada mismatch).
4. **Mutasi Atomik Serempak:** Karena seluruh baris `Sale` parent terkunci eksklusif sebelum status diubah ke `sales.billing_status = 'billed'` dan seluruh `active_sale_item_id` diklaim bersamaan, transaksi paralel kedua pada Bon yang sama akan tertolak bersih.

> [!NOTE]
> **Trade-off Terbuka:** Apabila kelak dibutuhkan constraint DB DDL murni di level `(sale_id)` agar manipulasi SQL manual langsung pun mustahil memecah 1 Bon tanpa melalui service, opsi perluasannya adalah menambah tabel pivot ke-4 `invoice_sales` dengan `active_sale_id UNIQUE`. Untuk MVP Phase 5 yang menuntut arsitektur 3 tabel sederhana dan seluruh mutasi terenkapsulasi di Domain Services, pendekatan 3 tabel + `invoice_items.sale_id` + lock `Sale` & validasi kelengkapan 100% ini dinilai cukup kuat dan bersih.

---

## 6. Strategi Teknis Mencegah Duplicate & Partial Selection (**Whole-Bon** + **Alt 3B `DECIDED`**)

Sesuai penyederhanaan MVP **P5.0.2**, keputusan final **P5.0.3 (Whole-Bon Billing `DECIDED`)**, dan keputusan final **P5.2.3 (`TBD-P5-B` DECIDED: Alt 3B Lock-on-Issue)**, perlindungan dilakukan melalui tiga lapis pengaman:

1. **Lapisan 1 — Query Kandidat & Manajemen Draft Level Bon (`InvoiceCandidateQueryService` & `InvoiceDraftService`):**
   - Memfilter Bon utuh (`sales.transaction_type = 'bon' AND sales.status = 'posted' AND sales.billing_status = 'unbilled'` serta `NOT EXISTS` baris `sale_items` non-`'unbilled'`).
   - Penambahan maupun pengeluaran di draft dilakukan per **Bon utuh (`sale_id`)**, bukan memilih subset baris `sale_items`. Draft tidak mengunci `Sale` / `SaleItem` (`active_sale_item_id = NULL`), sehingga Bendahara leluasa menyusun rancangan draft.
2. **Lapisan 2 — Row-Level Locking, Re-Validasi Whole-Bon & Atomik Saat `issueInvoice()` (`InvoiceIssuanceService`):**
   - Pada saat penerbitan, service mengunci **`Invoice -> InvoiceItem (id ASC) -> Sale (id ASC) -> ALL SaleItem (id ASC)`** via `lockForUpdate()`.
   - Memverifikasi ulang setiap `$sale`: `$sale->status === 'posted'`, `$sale->transaction_type === 'bon'`, `$sale->branch_id === $invoice->branch_id`, `$sale->billing_status === 'unbilled'`, **100% seluruh `sale_items` milik `$sale` tercakup dalam `$invoiceItems`**, dan seluruh item tersebut masih `'unbilled'` tanpa klaim `active_sale_item_id`.
   - Jika Draft A sudah lebih dahulu terbit atas Bon yang sama, Bon dibatalkan di Phase 4, atau item Bon tidak lengkap 100%, Draft B ditolak secara atomik dengan `SaleItemAlreadyClaimedException` (`409`), `StaleInvoiceCandidateException` (`422`), atau `IncompleteBonSelectionException` (`422`) beserta nomor Bon konflik agar Bendahara dapat mengeluarkan Bon stale tersebut secara utuh dari Draft B.
3. **Lapisan 3 — Database Engine Unique Constraint (`uq_invoice_items_active_sale_item`):**
   - Saat `issueInvoice()` berhasil memvalidasi, `invoice_items.active_sale_item_id` diisi nilai `sale_item_id` pada seluruh item Bon terkait di dalam transaksi yang sama. Apabila terjadi race condition antar-transaksi, MySQL InnoDB dan SQLite langsung menggagalkan transaksi kedua melalui `UNIQUE KEY` (`1062 Duplicate entry`) dan melakukan rollback utuh.
   - Pada model `InvoiceItem::booted()`, guard `saving` menegakkan: `sale_id === saleItem->sale_id`, serta jika parent `Invoice` berstatus `draft` atau `cancelled`, `active_sale_item_id` **wajib `null`**; jika parent `Invoice` berstatus `issued`, `active_sale_item_id` **wajib** sama dengan `sale_item_id`.

---

## 7. Invoice Draft Lifecycle (Whole-Bon Billing)

```mermaid
stateDiagram-v2
    [*] --> Draft : InvoiceDraftService::createDraft()<br/>(Pilih 1+ Bon utuh, active_sale_item_id = NULL,<br/>draft TIDAK mengunci SaleItem)

    Draft --> Draft : updateDraft() / addSales() / removeSale()<br/>(Wajib per Bon utuh, rekalkulasi BCMath, hapus Bon stale)
    Draft --> [*] : deleteDraft()<br/>(Hapus invoice_items dulu lalu invoices)

    Draft --> Issued : InvoiceIssuanceService::issueInvoice()<br/>(DB::transaction 3: Lock Invoice -> Sale ASC -> ALL SaleItem ASC<br/>-> Validasi 100% keutuhan setiap Bon<br/>-> Claim active_sale_item_id = sale_item_id<br/>-> Alloc invoice_number -> ALL sale_items='billed'<br/>-> sales.billing_status='billed' -> payment_status='unpaid')

    Issued --> Cancelled : InvoiceCancellationService::cancelInvoice()<br/>(Hanya bila payment_status=='unpaid' & TBD-11 disetujui:<br/>active_sale_item_id=NULL -> ALL sale_items='unbilled'<br/>-> sales.billing_status='unbilled' -> histori row utuh)
```

**Penanganan Stale Bon & Keutuhan Draft (`Conflict`, `Cancelled Bon`, `Whole-Bon Guard`):**
Karena draft tidak mengunci `SaleItem` (`Alt 3B`):
1. **Tidak Ada Auto-Issuance:** Draft tidak pernah otomatis berubah menjadi `issued`.
2. **Manajemen Per Bon Utuh:** Menambah atau menghapus dari draft selalu bekerja pada seluruh baris milik satu `sale_id` (`addSales()` / `removeSale()`); menghapus satu baris `sale_item` secara terpisah tidak diizinkan karena akan memecah Bon.
3. **Deteksi Stale Bon di UI Draft (`show` / `edit`):** Setiap kali Draft dibuka, sistem mengecek status terkini `sales.status`, `sales.billing_status`, dan `sale_items.billing_status` untuk tiap Bon di dalamnya, lalu menandai Bon yang sudah `'billed'` (ditagihkan di invoice lain) atau `'cancelled'`.
4. **Penghapusan Bon Stale oleh Pengguna:** Pengguna mengeluarkan seluruh Bon bermasalah secara utuh via `InvoiceSaleController::destroy` (`removeSale()`) atau membuang seluruh draft via `deleteDraft()`.
5. **Hard Gate Saat `issueInvoice()`:** Jika ada satu Bon yang tidak `'posted'`, tidak `'unbilled'`, atau daftar `invoice_items`-nya tidak mencakup 100% seluruh `sale_items` milik Bon tersebut, penerbitan ditolak total dengan pesan konflik yang menyebutkan nomor Bon terkait.

---

## 8. Invoice Issuance & Cancellation Transaction Boundary

### 8.1 Alur Atomik `InvoiceIssuanceService::issueInvoice(int $invoiceId, array $payload, User $user)`
Meniru arsitektur *outermost transaction boundary* milik `SalePostingService`:

1. Buka `return DB::transaction(function () use (...) { ... }, 3);` (auto-commit, **dilarang** memanggil `DB::commit()` manual).
2. **Kunci `Invoice`:** `Invoice::lockForUpdate()->findOrFail($invoiceId)`. Pastikan `status === 'draft'` dan `payment_status === null`.
3. **Kunci `InvoiceItem`:** `$invoiceItems = $invoice->items()->orderBy('id', 'asc')->lockForUpdate()->get();`. Tolak dengan `EmptyInvoiceException` jika kosong.
4. **Kunci Induk `Sale` (`id ASC`) lalu SELURUH `SaleItem` milik Bon terkait (`id ASC`):**
   - Ambil `$saleIds = $invoiceItems->pluck('sale_id')->unique()->sort(SORT_NUMERIC)->values()->all();`.
   - Kunci `Sale::whereIn('id', $saleIds)->orderBy('id', 'asc')->lockForUpdate()->get()->keyBy('id')`, lalu kunci **seluruh** baris `SaleItem` milik Bon-Bon tersebut (`SaleItem::whereIn('sale_id', $saleIds)->orderBy('id', 'asc')->lockForUpdate()->get()`), bukan hanya subset `sale_item_id` yang ada di draft.
   - Verifikasi keutuhan Whole-Bon: untuk setiap `$saleId`, himpunan `sale_item_id` dalam `$invoiceItems` wajib **sama persis (100% lengkap)** dengan seluruh `SaleItem` aktual milik `$saleId`. Tolak dengan `IncompleteBonSelectionException` (`422`) bila ada item Bon yang hilang/tertinggal.
   - Baru kunci `SaleItem::whereIn('id', $saleItemIds)->orderBy('id', 'asc')->lockForUpdate()->get()->keyBy('id')`.
   - *Safety check:* Pastikan setiap `$saleItem->sale_id` benar-benar berada di dalam `$lockedSales` (jika tidak, lempar `InvalidInvoiceStateException` tanpa pernah mengunci di luar urutan).
5. **Validasi Kontrak Phase 4 & Klaim `active_sale_item_id` (`cooperative_price` Nullable-Safe):**
   - Pastikan `$branch = Branch::where('id', $invoice->branch_id)->where('is_active', true)->first()` valid aktif.
   - Untuk setiap `InvoiceItem`:
     - Tolak Bon bila `$sale->status === 'cancelled'` (`StaleInvoiceCandidateException`).
     - Tolak Bon bila `$sale->billing_status !== 'unbilled'` atau ada `$saleItem->billing_status === 'billed'` atau klaim aktif di `invoice_items` (`SaleItemAlreadyClaimedException`, HTTP `409`).
     - Pastikan `$sale->transaction_type === 'bon'`, `$sale->status === 'posted'`, `(int) $sale->branch_id === (int) $invoice->branch_id`, seluruh item Bon ini berstatus `'unbilled'`, dan seluruh item Bon hadir lengkap di `$invoiceItems`.
     - Klaim atomik DB-level: set `$invoiceItem->active_sale_item_id = $saleItem->id` (dilindungi `uq_invoice_items_active_sale_item`).
     - Salin snapshot secara **identik dengan sumber `sale_items`**: khususnya untuk `cooperative_price` dan `subtotal_cooperative_price`, **dilarang mengubah nilai `null` menjadi `'0.00'`** (`null` harus tetap `null`). Untuk item bertipe `service` dengan `cooperative_price === null` (`TBD-08`), jangan memaksakan formula Fee KOP barang (`selling_price - 0.00`).
6. **Validasi & Akumulasi Finansial (`InvoiceFinancialCalculator`):**
   - Jumlahkan `total_selling_amount` dan `total_fee_amount` dengan `bcadd(..., 2)` tanpa `float`, validasi batas `DECIMAL(15,2)` (`9999999999999.99`).
   - Untuk `total_cooperative_amount`: jika seluruh item memiliki `subtotal_cooperative_price === null`, simpan `NULL` (bukan `'0.00'`); jika ada item non-null, jumlahkan item non-null dengan `bcadd(..., 2)` tanpa mengonversi baris `null` menjadi `0.00`.
7. **Alokasi Nomor Invoice Atomik (`InvoiceNumberService`):**
   - Panggil `$invoiceNumberService->generateNextNumber('invoice', $invoiceDate)` **di dalam transaksi yang sama setelah seluruh validasi & lock item lolos**.
8. **Mutasi Status Dua Arah Atomik:**
   - Update seluruh `sale_items.billing_status = 'billed'` untuk Bon-Bon yang terkunci.
   - Untuk setiap `$sale` di `$lockedSales`: seluruh `sale_items`-nya telah diverifikasi berada dalam invoice ini secara utuh; hitung status agregat header via `SaleBillingStatusProjector`:
     - Pada alur normal MVP Whole-Bon Billing, seluruh item berstatus `'billed'` $\rightarrow$ `sales.billing_status = 'billed'`.
     - Nilai enum `'partially_billed'` pada skema & model Phase 4 **tetap dipertahankan (tidak dihapus)** demi menjaga keutuhan kontrak Phase 4, namun tidak diproduksi oleh alur normal MVP Phase 5 (ketidaksesuaian/partial status ditolak validator Whole-Bon).
   - Perbarui `invoices`: `status = 'issued'`, **`payment_status = 'unpaid'`**, `invoice_number`, `total_selling_amount`, `total_cooperative_amount`, `total_fee_amount`, `issued_by`, `issued_at = now()`.
9. Kembalikan `$invoice->fresh(['items', 'branch', 'creator', 'issuer'])`.

### 8.2 Alur Atomik `InvoiceCancellationService::cancelInvoice(int $invoiceId, string $reason, User $user)`
1. Validasi `$trimmedReason !== ''`.
2. Buka `return DB::transaction(..., 3)`.
3. **Kunci `Invoice`:** `Invoice::lockForUpdate()->findOrFail($invoiceId)`:
   - Pastikan `status === 'issued'`.
   - **Payment Guard (Phase 7 Readiness):** Pastikan `$invoice->payment_status === 'unpaid'` (tolak jika `'partially_paid'` atau `'paid'` atau memiliki record `payments` aktif kelak).
4. **Urutan Lock Searah Phase 4 (Anti-Lock-Inversion):**
   - **Kunci `InvoiceItem (id ASC)`** $\rightarrow$ ekstrak `sale_item_id` dan `sale_id` unik terurut menaik $\rightarrow$ **Kunci `Sale (id ASC)`** $\rightarrow$ **Kunci `SaleItem (id ASC)`**.
   - Urutan `Sale -> SaleItem` identik dengan `SaleCancellationService` Phase 4 sehingga tidak menimbulkan *lock inversion* / siklus AB-BA.
5. **Validasi Ulang Status Sumber & Pengembalian Selektif:**
   - Di bawah row lock `Sale (id ASC)` dan **seluruh `SaleItem` milik setiap `$sale` terkait (`id ASC`)**, verifikasi keutuhan Whole-Bon dan kondisi valid:
     - `(int) $invoiceItem->active_sale_item_id === (int) $saleItem->id`
     - `$sale->transaction_type === 'bon'`, `$sale->status === 'posted'`, dan `$sale->billing_status === 'billed'`
     - Seluruh `sale_items` milik `$sale` berstatus `'billed'` dan seluruhnya terdaftar sebagai klaim aktif di `invoice_items` milik invoice ini (**100% utuh**, tidak ada item Bon yang ditagihkan ke invoice aktif lain).
   - Jika ditemukan korupsi integritas struktural (misal `sale_item` bernilai `'non_billable'`, ada item Bon tanpa klaim aktif di invoice ini, atau active claim tidak cocok dengan invoice ini), batalkan seluruh transaksi (*rollback*) agar tidak merusak integritas Bon.
   - **Lepaskan seluruh item Bon terkait secara bersamaan:** set `$invoiceItem->active_sale_item_id = null` (tanpa menghapus baris `invoice_items`!) dan kembalikan seluruh `$saleItem->billing_status = 'unbilled'`.
6. **Hitung Ulang Header Billing Status:** Untuk setiap `$lockedSales`, hitung ulang `sales.billing_status` melalui `SaleBillingStatusProjector` berdasarkan seluruh baris `sale_items` pada Bon tersebut sehingga seluruh Bon terkait kembali ke **`'unbilled'`** secara bersamaan untuk re-billing (tanpa menghapus enum `'partially_billed'` Phase 4).
7. **Finalisasi Status Invoice:** Update `invoices`: `status = 'cancelled'`, `payment_status = null`, `cancelled_by`, `cancelled_at = now()`, `cancellation_reason = $trimmedReason`. Histori header & item invoice tetap tersimpan permanen.

---

## 9. Urutan Row Locking dan Concurrency

Untuk mencegah **AB-BA Lock Inversion** terhadap Phase 4 (`SalePostingService` dan `SaleCancellationService`):

```text
Phase 4 — SalePostingService:
  Sale (by id) -> Product (ASC) -> SaleNumberSequence -> StockMutation

Phase 4 — SaleCancellationService:
  Sale (by id) -> SaleItem (id ASC) -> Product (ASC) -> StockMutation (ASC)

Phase 5 — Semua Operasi Mutasi (Draft / Issue / Cancel):
  Invoice -> InvoiceItem (id ASC) -> Sale (id ASC) -> SaleItem (id ASC) -> InvoiceNumberSequence
```

**Analisis Keamanan Lock Graph:**
- **Arah Kritis Terjaga:** Baik Phase 4 (`SaleCancellationService`) maupun seluruh service Phase 5 selalu mengunci **`Sale` lebih dahulu sebelum `SaleItem`**, dan di dalam masing-masing tabel selalu mengunci menurut **`id ASC`**.
- **Tidak Ada Siklus Lintas-Fase:** Phase 4 tidak pernah mengunci `invoices`/`invoice_items`; Phase 5 tidak pernah mengunci `products`/`stock_mutations`. Graph penguncian bersifat *Directed Acyclic* (`Invoice -> InvoiceItem -> Sale -> SaleItem`).
- **Two-Draft Overlap Handling (Alt 3B Lock-on-Issue):** Karena draft tidak mengklaim `active_sale_item_id`, dua draft dapat menyimpan `sale_item_id` yang sama tanpa mengunci tabel sumber. Saat kedua draft mencoba `issueInvoice()` secara bersamaan, transaksi diurutkan `Sale ASC -> SaleItem ASC`; transaksi pertama mengklaim `active_sale_item_id = sale_item_id` dan berhasil, sedangkan transaksi kedua gagal secara deterministik pada validasi atau `UNIQUE KEY uq_invoice_items_active_sale_item` dan me-rollback penuh.
- **Kejujuran Concurrency:** Meskipun hierarki deterministik menekan risiko deadlock secara signifikan, sistem **tidak mengklaim zero-deadlock absolut**. Transaksi menggunakan `DB::transaction(..., 3)` untuk retry otomatis atas MySQL deadlock (`1213`) / lock wait timeout bila terjadi tabrakan skenario kompleks, dengan rollback all-or-nothing.

---

## 10. Billing Status Transition Matrix (`Whole-Bon Billing` + `Alt 3B Lock-on-Issue` — `DECIDED`)

| # | Aksi Sistem | `Invoice.status` (Sebelum $\rightarrow$ Sesudah) | `Invoice.payment_status` | `invoice_items.active_sale_item_id` | `SaleItem.billing_status` (Sebelum $\rightarrow$ Sesudah) | `Sale.billing_status` (Agregat) | Diizinkan? |
|---|---|---|---|---|---|---|---|
| 1 | Posting Bon (Phase 4) | `-` | `-` | `-` | `NULL` $\rightarrow$ `'unbilled'` | `NULL` $\rightarrow$ `'unbilled'` | **YA** |
| 2 | Buat Draft Invoice / Tambah Bon Utuh (`Alt 3B`) | `NULL` $\rightarrow$ `'draft'` | `NULL` | **`NULL`** *(tidak mengunci item)* | `'unbilled'` $\rightarrow$ `'unbilled'` | `'unbilled'` *(tidak berubah)* | **YA** |
| 3 | Keluarkan Bon Utuh dari Draft / Hapus Draft Invoice | `'draft'` $\rightarrow$ *(deleted)* | `NULL` | *(row deleted)* | `'unbilled'` $\rightarrow$ `'unbilled'` | `'unbilled'` *(tidak berubah)* | **YA** |
| 4 | Draft B ikut memilih Bon yang ada di Draft A | `NULL` $\rightarrow$ `'draft'` | `NULL` | **`NULL`** pada kedua draft | `'unbilled'` | `'unbilled'` *(tidak berubah)* | **YA saat draft** *(hanya satu yang boleh issue)* |
| 5 | Issue Invoice (100% seluruh item tiap Bon masuk) | `'draft'` $\rightarrow$ `'issued'` | `NULL` $\rightarrow$ `'unpaid'` | `NULL` $\rightarrow$ **`= sale_item_id`** *(seluruh item Bon)* | `'unbilled'` $\rightarrow$ `'billed'` | `'unbilled'` $\rightarrow$ **`'billed'`** | **YA** |
| 6 | Tambah / Issue hanya sebagian baris `sale_items` dalam 1 Bon | `'draft'` tetap `'draft'` | `NULL` | `NULL` | `'unbilled'` | `'unbilled'` | **DITOLAK MUTLAK (`422` / `IncompleteBonSelectionException`) — `TBD-04`/`16` DECIDED** |
| 7 | Issue Draft B padahal Bon sudah diklaim Draft A (`issued`) atau Bon dibatalkan | `'draft'` tetap `'draft'` | `NULL` | `NULL` | `'billed'` (di A) / `'unbilled'` (Bon `cancelled`) | - | **DITOLAK (409 / 422)** — *Keluarkan Bon stale secara utuh dari Draft B* |
| 8 | Batalkan Bon di Phase 4 padahal sudah `'billed'` | `'issued'` tetap `'issued'` | `'unpaid'` | `= sale_item_id` | `'billed'` | `'billed'` | **DITOLAK (`409` Phase 4)** |
| 9 | Edit / Hapus Invoice `'issued'` | `'issued'` | `'unpaid'` | `= sale_item_id` | `'billed'` | `'billed'` | **DITOLAK MUTLAK (409 / Model Guard)** |
| 10 | Void / Cancel Invoice `'issued'` (belum bayar) | `'issued'` $\rightarrow$ `'cancelled'` | `'unpaid'` $\rightarrow$ `NULL` | `= sale_item_id` $\rightarrow$ **`NULL`** *(seluruh item Bon)* | `'billed'` $\rightarrow$ **`'unbilled'`** | `'billed'` $\rightarrow$ **`'unbilled'`** | **YA (jika `TBD-11` disetujui)** |
| 11 | Void / Cancel Invoice yang sudah ada pembayaran (Phase 7) | `'issued'` | `'partially_paid'` / `'paid'` | `= sale_item_id` | `'billed'` | `'billed'` | **DITOLAK (`409` Payment Guard)** |

---

## 11. Document Number Registry Design (`TBD-07` — **`DECIDED` 02 Desember 2026**)

> [!IMPORTANT]
> **Pembaruan Desain (`02 Desember 2026`):** Desain & implementasi awal `P5.1` menggunakan counter otomatis `document_number_sequences` di bawah ini dan constraint global `invoices.invoice_number UNIQUE`. Berdasarkan keputusan final **`TBD-07`**, mekanisme counter tunggal tersebut **digantikan secara arsitektural** oleh **Shared Annual Manual Number Registry (`document_number_registries`)** + `invoices.document_year` melalui migration additive (lihat [docs/tbd-07-impact-analysis.md](file:///C:/Projects/Projek-akhir/docs/tbd-07-impact-analysis.md)).

*(Referensi historis rancangan sequence awal P5.1):* Mengadopsi mekanisme `SaleNumberService` yang telah teruji konkurensi nyata pada MySQL InnoDB:

```php
// Wajib dipanggil di dalam DB::transaction(..., 3) aktif pada InvoiceIssuanceService::issueInvoice()
// 1. Tentukan period key sesuai aturan TBD-07 (misal '202611' untuk bulanan, '2026' tahunan, atau 'ALL' kontinu)
$sequence = DB::table('invoice_number_sequences')
    ->where('document_type', $documentType)
    ->where('period', $periodKey)
    ->lockForUpdate()
    ->first();

if ($sequence === null) {
    DB::table('invoice_number_sequences')->insertOrIgnore([
        'document_type'    => $documentType,
        'period'           => $periodKey,
        'current_sequence' => $configuredInitialSeedOffset, // default 0
        'created_at'       => now(),
        'updated_at'       => now(),
    ]);

    $sequence = DB::table('invoice_number_sequences')
        ->where('document_type', $documentType)
        ->where('period', $periodKey)
        ->lockForUpdate()
        ->first();
}

$nextNumber = (int) $sequence->current_sequence + 1;
DB::table('invoice_number_sequences')
    ->where('id', $sequence->id)
    ->update(['current_sequence' => $nextNumber, 'updated_at' => now()]);
```

**Keputusan Final `TBD-07` (`DECIDED` — 02 Desember 2026):**
- **Format & Prefix Resmi:** `TLA/KSC/` + 3 digit manual (`001`–`999`), mis. `TLA/KSC/001`, `TLA/KSC/005`, `TLA/KSC/008`. Nomor diisi manual oleh Bendahara saat penerbitan dan boleh melompat (tidak wajib berurutan).
- **Shared Annual Uniqueness (`Januari–Desember`):** Nota Tagihan dan Surat Pengantar berbagi satu registry tahunan berdasarkan tahun dokumen (`invoice_date` / `letter_date`). Satu nomor hanya boleh dipakai sekali per tahun untuk seluruh jenis dokumen, tidak boleh diubah/dipakai kembali, dan tahun berikutnya boleh mengulang mulai `001`.
- **Konsekuensi Migration Additive:** Ganti constraint global `invoices_invoice_number_unique` menjadi `UNIQUE(document_year, invoice_number)` serta tambahkan `document_number_registries` (`UNIQUE(document_year, sequence_number)`) tanpa mengubah migrasi `P5.1` yang sudah `Ran` maupun data historis.

---

## 12. Service / Action Boundaries (`app/Services/`)

Mempertahankan standar arsitektur Domain Services Phase 3 & 4 (`TEC-11`):

1. **`InvoiceCandidateQueryService` (Read-Only Query Builder):**
   - Menyatukan query kandidat level **Bon utuh (`sales`)** dengan predikat strict `('bon', 'posted', 'unbilled')` dan `NOT EXISTS` item non-`'unbilled'`, filter (`branch_id`, `work_unit_id`, `date_from`, `date_to`, `sale_number`, `pic_name`, `item_type`), pagination per header `sales` dengan eager loading relasi item, serta summary aggregation yang bebas dari error `ONLY_FULL_GROUP_BY`.
2. **`InvoiceFinancialCalculator` (BCMath Scale 2):**
   - Menjumlahkan `total_selling_amount` dan `total_fee_amount` dari kumpulan seluruh item Bon terbeku via `bcadd` dengan batas `<= 9999999999999.99` (`DecimalOverflowException`).
   - Mempertahankan konsistensi nullable `cooperative_price` / `subtotal_cooperative_price` (**dilarang mengubah `null` menjadi `'0.00'`**): apabila seluruh item memiliki `subtotal_cooperative_price === null`, mengembalikan `total_cooperative_amount = null`; apabila terdapat nilai non-null, hanya menjumlahkan baris non-null tanpa mengarang Fee KOP pada item jasa ber-`cooperative_price = null` (`TBD-08`).
3. **`InvoiceNumberService`:**
   - Memerlukan transaksi database aktif (`ActiveTransactionRequiredException`), menjalankan sequence row-locking `invoice_number_sequences`.
4. **`SaleBillingStatusProjector` (Domain Helper):**
   - Helper terdedikasi yang menerima `$sale` terkunci, memuat seluruh `sale_items`-nya, dan memproyeksikan nilai kanonikal `sales.billing_status` (`unbilled`, `partially_billed`, `billed`, `non_billable`). Dalam alur normal MVP Whole-Bon Billing, transisi hanya bergerak **`'unbilled' <-> 'billed'`**. Nilai enum `'partially_billed'` tetap dipertahankan di skema & model Phase 4 demi kompatibilitas kontrak Phase 4 (tidak dihapus), tetapi validator Whole-Bon pada `InvoiceIssuanceService`/`InvoiceCancellationService` menolak kondisi parsial pada alur normal MVP. Dipanggil oleh Issuance & Cancellation service sehingga **tidak ada** penulisan manual `sales.billing_status` yang tersebar di tempat lain.
5. **`InvoiceDraftService` (Whole-Bon Tanpa Draft Reservation):**
   - `createDraft`, `updateDraft`, `addSales`, `removeSale`, `removeStaleSales` (pembersihan cepat per Bon `billed`/`cancelled`), dan `deleteDraft`. Selalu menyalin/menghapus 100% seluruh `sale_items` milik setiap `sale_id`; menolak input item satuan parsial; tidak mengisi `active_sale_item_id` (tetap `NULL`), tidak mengunci `Sale`/`SaleItem` antar-draft; memvalidasi kecocokan `branch_id` dan mencegah duplikasi di draft yang sama (`uq_invoice_items_invoice_sale_item`).
6. **`InvoiceIssuanceService` (Owner Batas Transaksi Terluar):**
   - `issueInvoice()` membuka `DB::transaction(..., 3)`, mengunci `Invoice -> InvoiceItem (ASC) -> Sale (ASC) -> ALL SaleItem milik $saleIds (ASC)`, memvalidasi ulang status `bon`/`posted`/`unbilled`, memverifikasi kelengkapan 100% item setiap Bon (`IncompleteBonSelectionException` bila tidak lengkap), mengklaim **`active_sale_item_id = sale_item_id`** (**Alt 3B Lock-on-Issue — `TBD-P5-B` DECIDED**) secara atomik pada seluruh item Bon terkait (konflik issuance menyebabkan rollback penuh), mengalokasikan nomor invoice (`TBD-07`), menandai seluruh `sale_items = 'billed'`, memproyeksikan `sales.billing_status = 'billed'`, dan menyetel `payment_status = 'unpaid'`. Klaim hanya dilepaskan melalui mekanisme pembatalan yang disetujui (`TBD-11`).
7. **`InvoiceCancellationService` (Minimal Void Whole-Bon):**
   - `cancelInvoice()` sebagai pemilik batas `DB::transaction(..., 3)` terluar saat pembatalan/void invoice `issued` yang masih `unpaid`: mengunci `Invoice -> InvoiceItem -> Sale -> ALL SaleItem`, memverifikasi keutuhan Whole-Bon tiap `$sale`, melepaskan `active_sale_item_id = NULL`, mengembalikan seluruh `sale_items` Bon terkait ke `'unbilled'` secara bersamaan, dan memproyeksikan `sales.billing_status = 'unbilled'`.

**Domain Exceptions Baru yang Direncanakan (`app/Exceptions/`):**
- `EmptyInvoiceException`
- `InvalidInvoiceStateException`
- `IncompleteBonSelectionException` (ketika sebagian item dari suatu Bon tidak lengkap 100% pada draft/issuance atau terdeteksi mismatch Whole-Bon)
- `SaleItemAlreadyClaimedException` (ketika dua draft memilih Bon sama dan salah satunya sudah lebih dulu `issued`)
- `StaleInvoiceCandidateException` (ketika sumber Bon sudah `cancelled` di Phase 4)
- `InvoiceBranchMismatchException`
- `CannotCancelPaidInvoiceException` (Phase 7 Payment Guard)

---

## 13. Controller, FormRequest, Route, dan UI Boundaries

### 13.1 HTTP Layer (`app/Http/Controllers/Billing/` & `app/Http/Requests/Billing/`)
- **`BaseBillingController`:** Pemetaan deterministik domain exceptions ke HTTP (`404`, `409`, `422`, `500` tanpa menyembunyikan error program) + `expectsJson()` + `safeOldInput()` whitelist (identik standar `BaseSalesController`).
- **`BillingCandidateController`:** `GET /billing/candidates` (HTML & JSON read-only daftar Bon kandidat utuh + rincian itemnya).
- **`InvoiceController`:** `index` (dengan query `statusCounts` `ONLY_FULL_GROUP_BY`-safe), `create`, `store` (menerima `sale_ids[]` per Bon utuh), `show`, `preview` (HTML preview siap baca), `edit`, `update`, `destroy` (khusus `draft`).
- **`InvoiceSaleController`:** `store` (tambah satu/beberapa Bon utuh ke draft via `sale_ids[]`), `destroy` (keluarkan satu Bon utuh dari draft beserta seluruh baris itemnya; tidak ada endpoint hapus item satuan).
- **`InvoiceIssuanceController`:** `store` (`POST /billing/invoices/{invoice}/issue`).
- **`InvoiceCancellationController`:** `store` (`POST /billing/invoices/{invoice}/cancel`).
- **FormRequests (`Billing/*Request`):** Seluruh field nominal total (`total_*`), `invoice_number`, `status`, `payment_status`, `created_by`, `issued_*`, `cancelled_*`, dan snapshot harga diproteksi dengan rule `prohibited` (nominal dan item baris selalu diturunkan server dari `sales` + `sale_items`, never trust browser totals or partial item arrays!).

### 13.2 Routes (`routes/web.php`)
Di dalam grup `Route::middleware('auth')` dengan prefix `billing.` / `/billing`:
- `billing.candidates.index` (`GET /billing/candidates`)
- `billing.invoices.index` (`GET /billing/invoices`)
- `billing.invoices.create` (`GET /billing/invoices/create`)
- `billing.invoices.store` (`POST /billing/invoices`)
- `billing.invoices.show` (`GET /billing/invoices/{invoice}` + `whereNumber('invoice')`)
- `billing.invoices.preview` (`GET /billing/invoices/{invoice}/preview` + `whereNumber('invoice')`)
- `billing.invoices.edit` (`GET /billing/invoices/{invoice}/edit` + `whereNumber('invoice')`)
- `billing.invoices.update` (`PUT|PATCH /billing/invoices/{invoice}` + `whereNumber('invoice')`)
- `billing.invoices.destroy` (`DELETE /billing/invoices/{invoice}` + `whereNumber('invoice')`)
- `billing.invoices.sales.store` (`POST /billing/invoices/{invoice}/sales` + `whereNumber('invoice')`)
- `billing.invoices.sales.destroy` (`DELETE /billing/invoices/{invoice}/sales/{sale}` + `whereNumber(['invoice', 'sale'])`)
- `billing.invoices.issue` (`POST /billing/invoices/{invoice}/issue`)
- `billing.invoices.cancel` (`POST /billing/invoices/{invoice}/cancel`)

### 13.3 UI Boundaries (Blade + Tailwind CSS 4 + Vanilla JS)
- Menggunakan layout [app.blade.php](file:///c:/Projects/Projek-akhir/resources/views/layouts/app.blade.php), mengaktifkan menu **Penagihan (Tahap 5)** pada sidebar, dan tetap mempertahankan blokir non-aktif pada **Laporan PDF (Tahap 6)**.
- **Scope UI MVP Ketat:** Pemilihan dan penghapusan dilakukan per **Bon utuh** (tidak ada checkbox/hapus per item tunggal di dalam Bon); tidak ada ekspor PDF/DOCX (Phase 6), pencatatan pembayaran/nota kredit (Phase 7), maupun analitik lanjutan; halaman `preview` berupa pratinjau HTML internal dengan grouping per unit kerja dan format Rupiah tanpa `float` (`getRawOriginal()` + `BigInt` JS).

---

## 14. Rencana Automated Test (Setelah Implementasi Disetujui)

1. **`InvoiceSchemaTest`:** Verifikasi tabel, tipe `DECIMAL(15,2)`, FK `invoice_items.sale_id -> sales.id` (`restrictOnDelete`), nullable `cooperative_price`/`total_cooperative_amount` tanpa default `0.00`, `uq_invoice_items_active_sale_item` (mengizinkan multiple `NULL` saat `draft` dan `cancelled`, menolak duplikat saat `issued`), serta model guard `sale_id === saleItem->sale_id` & anti-hapus invoice non-draft.
2. **`InvoiceCandidateQueryTest`:** Verifikasi mutlak kandidat Bon utuh hanya (`bon`, `posted`, `unbilled` 100% seluruh item), pengecualian `draft`/`cancelled`/`direct`/`billed`/`partially_billed`/`non_billable`, filter periode `transaction_date` WIB & cabang, dan kompatibilitas **MySQL `ONLY_FULL_GROUP_BY`**.
3. **`InvoiceFinancialCalculatorTest` (Unit):** Verifikasi `bcadd` total BNI/KOP/Fee, penolakan `float`, overflow `9999999999999.99`, serta pelestarian `null` (tidak diubah ke `'0.00'`) pada `cooperative_price` nullable.
4. **`InvoiceNumberServiceTest` & Real MySQL Concurrency Test:** Verifikasi `ActiveTransactionRequiredException`, rollback sequence bila issue gagal, dan zero duplicate nomor pada eksekusi paralel InnoDB.
5. **`InvoiceLifecycleServiceTest`:** Draft create/update/addSales/removeSale/deleteDraft per Bon utuh tanpa mengunci `SaleItem`, penolakan keras pemecahan sebagian item Bon (`IncompleteBonSelectionException` pada `addSales` maupun saat `issue` bila ada selisih item DB), konflik **two-draft overlap** saat `issue` (hanya draft pertama berhasil `issued`, draft kedua tertolak `409` dengan pesan jelas & Bon stale bisa dikeluarkan utuh), stale cancelled Bon rejection `422`, seluruh `sale_items = 'billed'` & `sales.billing_status = 'billed'` (membuktikan alur normal MVP tidak menghasilkan `'partially_billed'` sementara enum Phase 4 tetap ada), immutability post-issue, minimal void (`unpaid`) melepas seluruh item Bon terkait bersamaan ke `'unbilled'` dengan histori utuh, serta Payment Guard rejection.
6. **`CrossPhaseBillingConcurrencyTest`:** Interaksi antara `SaleCancellationService::cancelSale()` dan `InvoiceIssuanceService::issueInvoice()` (verifikasi `CannotCancelBilledSaleException` dan ketiadaan deadlock inversion).
7. **`BillingHttpAndUiTest`:** Auth guard `401`/redirect, FormRequest `prohibited` lifecycle/total tampering, cross-Invoice Bon isolation `404`, endpoint `/sales` tidak menyediakan pemecahan item parsial, HTML render Kandidat (Bon utuh + multi-Bon/multi-unit 1 cabang), Listing, Detail, Preview, Issue Modal, Void Modal, dan Delete Draft Modal.

---

## 15. Strategi Migrasi yang Aman

1. **Additive Migrations Only:** Seluruh perubahan skema Phase 5 menggunakan file migrasi baru (`create_invoice_number_sequences_table`, `create_invoices_table`, `create_invoice_items_table`) **tanpa mengubah, meng-alter, atau me-rollback** 13 migrasi Phase 1–4 yang sudah berstatus `Ran` di MySQL `koperasi_ops` (termasuk membiarkan enum `'partially_billed'` pada `sales.billing_status` Phase 4 tetap utuh).
2. **Urutan Pembuatan Tabel:**
   1. `invoice_number_sequences` (mandiri)
   2. `invoices` (bergantung pada `branches`, `users`)
   3. `invoice_items` (bergantung pada `invoices`, `sales`, `sale_items`, `work_units`)
3. **Zero Data Mutation:** Migrasi hanya membuat struktur tabel baru tanpa menyentuh tabel operasional `sales`, `sale_items`, `stock_mutations`, atau `products`.

---

## 16. Risiko dan Trade-Off (`Whole-Bon` + `Alt 3B — Lock-on-Issue` `DECIDED`)

| No | Risiko / Trade-Off | Analisis Teknis | Mitigasi |
|---|---|---|---|
| 1 | **Two-Draft Overlap Saat Draft Belum Diterbitkan (Trade-off Alt 3B)** | Karena draft tidak mengunci `SaleItem`, dua draft dapat memilih Bon yang sama; draft kedua baru tertolak ketika mencoba `issue` setelah draft pertama terbit. | `InvoiceIssuanceService` menolak dengan pesan konflik spesifik (menyebut nomor Bon yang sudah terklaim), UI draft menandai Bon stale (`billed`/`cancelled`), dan pengguna bisa langsung mengeluarkan Bon tersebut via `removeSale()`. |
| 2 | **Bon sumber dibatalkan di Phase 4 saat berada di Draft Invoice** | Karena `sales.billing_status = 'unbilled'` selama invoice masih `draft`, `SaleCancellationService` tetap diizinkan membatalkan Bon. | `InvoiceIssuanceService` memvalidasi ulang `$sale->status === 'posted'` dan `$sale->billing_status === 'unbilled'` di bawah row lock dan menolak dengan `StaleInvoiceCandidateException` (`422`) tanpa menerbitkan nomor invoice. |
| 3 | **Inkonsistensi tipe kembalian SQLite `:memory:` vs MySQL `DECIMAL(15,2)`** | SQLite mengembalikan angka/float pada `getRawOriginal()` dan mengalami presisi 64-bit `REAL` di >14 digit signifikan, sedangkan MySQL mengembalikan string exact. | Wajib selalu memakai `bcmath` di PHP, `BigInt` di JS, dan `getRawOriginal()` / formatter string di Blade; sertakan verifikasi query langsung ke MySQL `koperasi_ops` seperti pada hotfix `/sales`. |
| 4 | **Ketiadaan Constraint DB Level `UNIQUE(active_sale_id)` pada Skema 3-Tabel** | `uq_invoice_items_active_sale_item` hanya mengunci `sale_item_id`, sehingga secara DDL murni belum mengikat keutuhan Bon bila ada manipulasi SQL manual di luar aplikasi. | Enkapsulasi mutlak melalui Domain Services (`InvoiceDraftService`, `InvoiceIssuanceService`, `InvoiceCancellationService`), kolom `invoice_items.sale_id` + guard model, row lock `Sale ASC -> ALL SaleItem ASC`, dan validasi kelengkapan 100% item Bon saat `issueInvoice()`. |
| 5 | **Skala tampilan kandidat & HTML Preview untuk ratusan item** | Satu bulan cabang besar bisa memiliki puluhan Bon dan ratusan baris item. | Paginasi server-side `25` Bon pada kandidat & `25` invoice pada daftar invoice, serta eager load terukur (`with(['branch', 'workUnit'])`) pada HTML Preview tanpa N+1 query. |

---

## 17. Daftar Persetujuan & Rekomendasi Sebelum Coding (`P5.1` Gate)

> [!IMPORTANT]
> Status klasifikasi berikut diperbarui pasca keputusan final **`TBD-07` (`02 Desember 2026`)**: **`TBD-04 & TBD-16` (Whole-Bon Billing — P5.0.3)**, **`TBD-P5-B` (Alt 3B — Lock-on-Issue — P5.2.3)**, dan **`TBD-07` (Manual Document Numbering with Annual Uniqueness — 02 Des 2026)** berstatus **`[DECIDED]`**, sedangkan **`TBD-08`**, **`TBD-11`**, dan **`TBD-P5-A`** masih berstatus **`[TBD]` / `[RECOMMENDATION]`**.

### 17.1 Klasifikasi Ringkas
- **`[VERIFIED]`:** Skema Phase 4 menggunakan `sales`, `sale_items` (`cooperative_price` nullable; `billing_status` tanpa `is_billable`), `branches`, dan `work_units`; `SaleFinancialCalculator` mewajibkan `cooperative_price` non-null pada item Bon Phase 4 saat ini; MySQL `ONLY_FULL_GROUP_BY` aktif.
- **`[DECIDED]`:**
  1. Kontrak kandidat (`bon`, `posted`, `unbilled`), resolusi relasional unit (`BR-SALE-13`), BCMath skala 2 (`TEC-18`), stack Blade+Vanilla JS (`TEC-04`), `APP_TIMEZONE=Asia/Jakarta` (`TEC-26`), dan `payment_status` (`NULL` saat draft/cancelled, `'unpaid'` saat issued, tanpa fitur pembayaran di Phase 5).
  2. **Whole-Bon Billing (`TBD-04` & `TBD-16` — P5.0.3):** Satu Bon wajib ditagihkan secara utuh ke satu invoice dan tidak boleh dipecah; seluruh item dalam Bon masuk bersama dan dilepaskan bersamaan bila void; penggabungan multi-Bon dan multi-unit dalam 1 cabang diperbolehkan; enum `'partially_billed'` Phase 4 tetap dipertahankan tanpa diproduksi oleh alur normal MVP.
  3. **Alt 3B — Lock-on-Issue (`TBD-P5-B` — P5.2.3):** Draft tidak memiliki klaim aktif (`active_sale_item_id = NULL`); klaim dibuat atomik saat issuance (`active_sale_item_id = sale_item_id`); unique constraint `active_sale_item_id` menjadi perlindungan anti-double billing; konflik issuance menyebabkan rollback penuh; klaim hanya dilepaskan melalui mekanisme cancellation yang nantinya disetujui (`TBD-11`).
  4. **Manual Document Numbering with Annual Uniqueness (`TBD-07` — 02 Des 2026):** Format resmi `TLA/KSC/001`–`TLA/KSC/999`, diisi manual oleh Bendahara, boleh melompat, shared tahunan (`Januari–Desember`) lintas Nota Tagihan & Surat Pengantar, tidak boleh diubah/dipakai kembali, dan reset `001` di tahun berikutnya (memerlukan migration additive registry bersama & unique tahunan atas schema `P5.1`; detail di `docs/tbd-07-impact-analysis.md`).
- **`[ASSUMPTION]`:** Bendahara menyusun tagihan per satu cabang penerima untuk rentang tanggal tertentu.
- **`[RECOMMENDATION]` (Belum `DECIDED`):**
  1. **Invoice Grouping:** 1 Invoice = 1 Cabang (`branch_id` wajib tunggal), multi-Bon & multi-unit kerja diperbolehkan.
  2. **Multiple Invoices (`TBD-P5-A`):** 1 Cabang boleh memiliki >1 invoice pada bulan yang sama (tanpa `UNIQUE (branch_id, period)`).
  3. **Invoice Void Minimal (`TBD-11`):** `issued` hanya dapat dibatalkan jika `payment_status === 'unpaid'`, alasan wajib, histori utuh, mengembalikan seluruh item dan header Bon terkait ke `'unbilled'` secara bersamaan.

### 17.2 Checklist Keputusan yang Sudah Final & yang Masih Membutuhkan Persetujuan Pengguna

| ID | Topik Keputusan | Pilihan / Status Terkini | Status |
|---|---|---|---|
| **TBD-04 & TBD-16** | **Whole-Bon Billing vs Partial Billing** | **FINAL (P5.0.3):** Satu Bon wajib ditagihkan utuh ke satu invoice; dilarang memecah sebagian item/kuantitas Bon; multi-Bon & multi-unit dalam 1 cabang diperbolehkan; enum `'partially_billed'` Phase 4 dipertahankan tanpa dipakai di alur normal MVP. | **DECIDED (Whole-Bon Billing — P5.0.3)** |
| **TBD-P5-B** | **Alt 3B vs Alt 3A (Anti-Double Billing)** | **FINAL (P5.2.3):** **Alt 3B (*Lock-on-Issue*)** — draft tidak memiliki klaim aktif (`active_sale_item_id = NULL`), klaim dibuat atomik saat issuance (`active_sale_item_id = sale_item_id`), unique constraint `active_sale_item_id` melindungi anti-double billing, konflik menyebabkan rollback penuh, pelepasan hanya via cancellation yang disetujui (`TBD-11`). | **DECIDED (Alt 3B Lock-on-Issue — P5.2.3)** |
| **TBD-07** | **Penomoran Dokumen Resmi (`TLA/KSC/001`)** | **FINAL & TERIMPLEMENTASI (`02 Des 2026`):** Prefix `TLA/KSC/`, nomor manual 3 digit (`001`–`999`), boleh melompat, unik per tahun kalender (`Januari–Desember`) bersama lintas Nota Tagihan & Surat Pengantar (`document_number_registries`), operasional 2027 mulai `001`, reset tiap tahun baru, immutable (`invoices.document_year` + `uq_invoices_year_number`). | **DECIDED & IMPLEMENTED (`02 Des 2026`)** |
| **TBD-P5-A** | **Multiple Invoice per Branch/Period** | Mengizinkan >1 invoice per cabang/bulan (`[RECOMMENDATION]`: ya, tanpa unique constraint `branch + period`) vs 1 invoice/cabang/bulan. | **TBD** |
| **TBD-11** | **Invoice Cancellation Minimal & Re-Billing** | Void invoice `issued` (`unpaid`) dengan alasan & histori utuh untuk melepaskan seluruh item & header Bon terkait ke `'unbilled'` (`[RECOMMENDATION]`: ya) vs menolak void / menunda ke fase berikutnya. | **TBD** |
| **TBD-08** | **Fee KOP pada Layanan Jasa (Fotocopy)** | Mengikuti snapshot `sale_items` Phase 4 vs memperbolehkan item jasa tanpa Fee KOP / `cooperative_price = NULL` pada Nota Tagihan. | **TBD** |

---

## 18. Pembagian Implementasi Ramping MVP (`P5.1` – `P5.5`)

1. **P5.1 — Additive Migrations & Eloquent Models:** `invoice_number_sequences`, `invoices`, `invoice_items` (termasuk `sale_id` FK), models + relasi + Whole-Bon/active-claim guards (`InvoiceSchemaTest`).
2. **P5.2 — Core Billing Domain Services:** `InvoiceCandidateQueryService`, `InvoiceFinancialCalculator`, `InvoiceNumberService`, `SaleBillingStatusProjector`, `InvoiceDraftService` (Whole-Bon), `InvoiceIssuanceService` (Whole-Bon + Alt 3B), `InvoiceCancellationService` (minimal void Whole-Bon) + unit, MySQL concurrency, & cross-phase tests.
3. **P5.3 — HTTP Layer:** FormRequests, Controllers (`BillingCandidateController`, `InvoiceController`, `InvoiceSaleController`, `InvoiceIssuanceController`, `InvoiceCancellationController`), dan Routes `/billing/*`.
4. **P5.4 — MVP Billing UI:** Kandidat Tagihan (level Bon utuh), Invoice Listing & Detail, Create/Edit Draft, HTML Preview sederhana, Modals Issue, Void Minimal, dan Delete Draft (Blade + Tailwind CSS 4 + Vanilla JS `BigInt`/Fetch, tanpa PDF/Payment).
5. **P5.5 — Integration Acceptance & Final Audit:** End-to-end acceptance suite, verifikasi MySQL `ONLY_FULL_GROUP_BY`, security audit, dan kesiapan UAT sebelum Phase 6.
