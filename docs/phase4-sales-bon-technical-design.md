# PHASE 4 — SALES & BON TECHNICAL DESIGN SPECIFICATION
**Proyek:** KoperasiOps  
**Fase:** Phase 4 — Sales & Bon Unit Kerja BNI  
**Peran:** Senior System Analyst & Laravel Architect  
**Versi Dokumen:** 4.5-FINAL  
**Tanggal:** 21 November 2026  
**Status:** FINAL DESIGN CLOSURE APPROVED FOR IMPLEMENTATION (MICRO-REVISION 4.5 — STAKEHOLDER REFERENCE ALIGNMENT)  

---

## 1. Prinsip Arsitektur Utama (v4.4-FINAL)

1. **Concurrency-Safe Sequence Generator (`sale_number_sequences`):**
   - Menghindari *race condition* dan *number collision* menggunakan tabel dedicated `sale_number_sequences` dengan baris unik per `(transaction_type, period)`.
   - Penguncian pesimistik row-level (`lockForUpdate()`) dan penambahan nomor urut (*increment*) dieksekusi **di dalam transaksi InnoDB yang sama** dengan pembukuan (*posting*) Bon.
   - Sifat penomoran dijamin *collision-safe* dan *monotonically increasing* per tipe transaksi dan periode. Jika transaksi posting gagal atau di-rollback, nomor urut ikut dibatalkan (tidak ada partial commit).
   - Dokumen tidak menjanjikan klaim absolut *zero-gap* atau *zero-deadlock*. Deadlock InnoDB ditangani melalui batas transaksi terluar dengan mekanisme retry otomatis (`DB::transaction(..., 3)`).
2. **Pemisahan Identitas Nomor Transaksi:**
   - `sale_number` (`varchar(50)`, `nullable` pada draft, `unique`): Nomor referensi resmi internal sistem terstruktur (format: `BON-YYYYMM-XXXX`). Diterbitkan **hanya saat status beralih menjadi `posted`**.
   - `physical_bon_number` (`varchar(100)`, `nullable`): Nomor dokumen eksternal lembar kertas fisik bila dicatat manual oleh unit kerja BNI pemohon (TBD-09).
   - **Klarifikasi Pemetaan Dokumen:** Dokumen stakeholder dengan nomor `Tla./ KSC / 122` s.d. `129` dan `TLA/KSC/ 128` secara visual terbukti merupakan nomor **Nota Tagihan Rekapitulasi Akhir Bulan** (`invoices.invoice_number` pada Phase 5, diatur pada TBD-07), BUKAN nomor Bon harian. Kolom `sales.sale_number` murni menjadi identitas internal Bon harian (`BON-YYYYMM-XXXX`). Keberadaan nomor seri pada lembar bon kertas fisik pemohon tetap berstatus TBD-09.
3. **Kebijakan Tiga Timestamp Transaksi & Konsistensi Tanggal:**
   - `transaction_date` (`DATE`, wajib): Tanggal formal transaksi bisnis untuk pembukuan akuntansi, laporan periode, dan filter penagihan bulanan BNI (Billing Phase 5).
   - `transaction_at` (`DATETIME`, `nullable` pada draft, wajib saat posting): Waktu kejadian presisi yang diteruskan langsung ke `stock_mutations.transaction_at` guna menjamin urutan kronologis deterministik buku besar persediaan (`transaction_at ASC, id ASC`).
   - **Konsistensi Tanggal:** Komponen tanggal kalender dari `transaction_at` (`Y-m-d`) **wajib identik** dengan `transaction_date` (`sale.transaction_date == sale.transaction_at->toDateString()`), kecuali aturan bisnis stakeholder di kemudian hari secara eksplisit mengizinkan deviasi waktu serah-terima lintas hari.
   - **Larangan Default Sembarangan:** Sistem dilarang mengonversi tanggal menjadi jam tengah malam (`00:00:00`) secara otomatis, dan dilarang menggunakan *silent fallback* `now()` pada transaksi historis / backdated tanpa persetujuan aturan bisnis (TBD-15).
   - `posted_at` (`TIMESTAMP`, `nullable` pada draft, terisi saat posting): Jejak audit sistem saat tombol posting dieksekusi oleh bendahara.
4. **Validasi Kondisional Data Bon (Conditional Bon Validation):**
   - Pada saat berstatus `draft`: Field `branch_id`, `work_unit_id`, dan `pic_name` bersifat opsional/nullable untuk mengakomodasi penyimpanan progres parsial oleh bendahara.
   - Pada saat aksi `posting`: Sistem melakukan validasi ketat:
     - `branch_id` wajib valid, ada di basis data, dan berstatus aktif (`branches.is_active = true`).
     - `work_unit_id` wajib valid, ada di basis data, dan berstatus aktif (`work_units.is_active = true`).
     - Relasi relasional wajib valid: `work_units.branch_id == sales.branch_id` (unit kerja harus terdaftar di bawah cabang yang dipilih).
     - `pic_name` wajib terisi (string non-empty) sebagai penanggung jawab penyerahan barang di unit kerja BNI.
5. **Dynamic Decimal Arithmetic Preflight & BCMath Overflow Prevention:**
   - **Analisis Kapasitas Kolom:** Kolom `DECIMAL(15,2)` memiliki kapasitas maksimum 13 digit sebelum koma dan 2 digit pecahan: **`9,999,999,999,999.99`** (9,99 Triliun).
   - **Koreksi Risiko Overflow:** Jika kuantitas maksimum bernilai `1.000.000` dan harga satuan mencapai `9.999.999.999,99`, maka hasil perkalian mencapai `9.999.999.999.990.000,00` (9,99 Kuadriliun), yang melampaui kapasitas kolom basis data.
   - **Strategi Validasi Dinamis BCMath:**
     1. Batas Input FormRequest: `quantity >= 1`, `selling_price > 0`, `cooperative_price >= 0`. Masing-masing harga satuan divalidasi `<= 9999999999999.99`.
     2. Subtotal Dinamis per Item: Dihitung menggunakan `bcmul($qty, $unitPrice, 2)`. Sistem secara dinamis menolak item jika `bccomp($subtotal, '9999999999999.99', 2) > 0`. Pemeriksaan berlaku untuk `subtotal_selling_price`, `subtotal_cooperative_price`, dan `subtotal_fee`.
     3. Total Header Dinamis: Akumulasi seluruh subtotal dihitung menggunakan `bcadd($currentTotal, $subtotal, 2)`. Sistem menolak transaksi jika akumulasi `total_selling_amount`, `total_cooperative_amount`, atau `total_fee_amount` melebihi `'9999999999999.99'`.
     4. Seluruh perhitungan uang menggunakan representasi string desimal dengan pustaka `bcmath` skala 2. Dilarang keras menggunakan tipe data `float` biner IEEE 754.
6. **Transaction Boundary Terluar pada `SalePostingService`:**
   - `SalePostingService` memegang kendali penuh sebagai pemilik batas transaksi database terluar (*outermost transaction boundary*):
     `return DB::transaction(function () use (...) { ... }, 3);`
   - Menggunakan mekanisme *automatic commit* bawaan Laravel saat *callback* selesai. **Dilarang memanggil `DB::commit()` manual** di dalam callback.
   - Integrasi `StockMutationService`: Pemanggilan `StockMutationService::postSingleMutation()` berpartisipasi di dalam transaksi yang sama (transaksi bersarang di-handle oleh Laravel melalui *savepoint*).
   - Seluruh kegagalan validasi, saldo defisit (`StockInsufficientException`), maupun deteksi *deadlock* MySQL (Error 1213) ditangkap pada batas terluar `SalePostingService` yang secara otomatis melakukan *rollback* total dan *retry* hingga 3 kali percobaan.
7. **Prosedur Penguncian Pembatalan Multi-Item (Cancellation Locking Sequence):**
   - Pembatalan transaksi Bon berstatus `posted` dikelola oleh `SaleCancellationService` di dalam `DB::transaction(..., 3)`.
   - **Aturan Penagihan (Billing Guard):** Wajib memeriksa bahwa seluruh baris rincian berstatus `sale_items.billing_status === 'unbilled'`. Jika terdapat satu saja item yang berstatus `'billed'` atau `'partially_billed'`, pembatalan ditolak keras (*domain exception*).
   - **Hirarki Penguncian Konsisten (Lock Hierarchy):**
     1. Ambil seluruh record mutasi barang fisik (`StockMutation`) yang terikat pada Bon melalui `sale_items.stock_mutation_id`.
     2. Ekstrak seluruh `product_id` unik dari item-item tersebut.
     3. Urutkan ID produk secara menaik (`sort($productIds, SORT_NUMERIC)`).
     4. **Kunci Level 1 (Product ASC):** `Product::whereIn('id', $productIds)->orderBy('id', 'asc')->lockForUpdate()->get()`.
     5. **Kunci Level 2 (StockMutation ASC):** `StockMutation::whereIn('id', $mutationIds)->orderBy('id', 'asc')->lockForUpdate()->get()`.
     6. Eksekusi pembalikan per mutasi menggunakan `StockMutationService::reverseTransaction($mutationId, $reason, $user)`.
     7. Seluruh reversal berjalan di dalam transaksi atomik terluar. Jika salah satu mutasi tandingan gagal (misal menyebabkan saldo negatif kronologis), **seluruh pembatalan di-rollback utuh**.
     8. Perbarui status header `sales` menjadi `'cancelled'`, simpan audit trail `cancelled_by`, `cancelled_at`, dan `cancellation_reason`. Nomor `sale_number` tetap dipertahankan.
8. **Single Source of Truth Status Penagihan (`billing_status`):**
   - Pada fase `draft`: `sales.billing_status` dan `sale_items.billing_status` bernilai **`NULL`**.
   - Pada fase `posted`: Diinisialisasi menjadi `'unbilled'` (untuk Bon) atau `'non_billable'` (untuk Direct Sales).
   - Header `sales.billing_status` adalah proyeksi terhitung (*materialized aggregate*) dari item-itemnya (`'unbilled'`, `'partially_billed'`, `'billed'`, `'non_billable'`).
   - Query seleksi kandidat invoice Phase 5 (Billing) secara ketat memfilter:
     `sales.status = 'posted'` DAN `sale_items.billing_status = 'unbilled'`.
9. **Constraint Integritas Database Mutlak:**
   - Anti-duplikasi produk: `UNIQUE KEY uq_sale_items_sale_product (sale_id, product_id)`.
   - Foreign key integrity: Relasi `sale_items.sale_id`, `product_id`, `unit_id`, `branch_id`, `work_unit_id` menggunakan `restrictOnDelete()`. Transaksi posted/cancelled kebal terhadap cascade delete.
10. **Isolasi Direct Sales di Luar MVP Phase 4:**
    - Fakta kartu persediaan stakeholder (`docs/references/stakeholder/inventory/`) secara empiris mencatat banyak baris mutasi `Terjual` [VERIFIED], yang diasumsikan sebagai penjualan langsung eceran/kasir non-unit BNI [ASSUMPTION].
    - Nilai `'direct'` hanya disediakan pada enum basis data untuk kesiapan arsitektur masa depan. Seluruh UI, rute HTTP, alur kas, dan pembatalan kas ditunda hingga TBD-14 disetujui stakeholder.

---

## 2. Domain Model & Relasi Antar-Entitas (ERD Final)

```mermaid
erDiagram
    BRANCHES ||--o{ SALES : "memiliki transaksi"
    WORK_UNITS ||--o{ SALES : "memiliki transaksi"
    USERS ||--o{ SALES : "dibuat / diposting / dibatalkan oleh"
    
    SALES ||--|{ SALE_ITEMS : "memiliki rincian barang/jasa"
    
    PRODUCTS ||--o{ SALE_ITEMS : "dijual sebagai"
    UNITS ||--o{ SALE_ITEMS : "satuan dasar transaksi"
    
    SALE_ITEMS ||--o| STOCK_MUTATIONS : "menerbitkan mutasi stok fisik (goods)"

    SALE_NUMBER_SEQUENCES {
        bigint id PK
        enum transaction_type "bon, direct"
        string period "YYYYMM"
        unsigned_int current_sequence
    }

    SALES {
        bigint id PK
        string sale_number UK "nullable on draft, mandatory on post"
        string physical_bon_number "nullable"
        enum transaction_type "bon, direct"
        bigint branch_id FK "nullable on draft, mandatory on post"
        bigint work_unit_id FK "nullable on draft, mandatory on post"
        string pic_name "nullable on draft, mandatory on post"
        string customer_name "nullable"
        date transaction_date
        datetime transaction_at "nullable on draft, mandatory on post"
        enum status "draft, posted, cancelled"
        enum billing_status "nullable on draft, unbilled on post"
        decimal total_selling_amount
        decimal total_cooperative_amount "nullable"
        decimal total_fee_amount
        uuid batch_uuid "nullable"
        bigint created_by FK
        bigint posted_by FK "nullable"
        timestamp posted_at "nullable"
        bigint cancelled_by FK "nullable"
        timestamp cancelled_at "nullable"
        text cancellation_reason "nullable"
    }

    SALE_ITEMS {
        bigint id PK
        bigint sale_id FK
        bigint product_id FK
        bigint unit_id FK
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
        enum billing_status "nullable on draft, unbilled on post"
        bigint stock_mutation_id FK "nullable, unique"
    }
```

---

## 3. Spesifikasi Skema Database (v4.4-FINAL)

### 3.1 Tabel `sale_number_sequences` (Collision-Safe Generator)

| Nama Kolom | Tipe Data | Nullable | Index / Constraint | Penjelasan Bisnis & Teknis |
|---|---|---|---|---|
| `id` | `bigint unsigned` | No | Primary Key | Identitas internal baris sequence |
| `transaction_type` | `enum('bon','direct')` | No | Unique Composite (1) | Tipe transaksi yang memiliki counter nomor mandiri |
| `period` | `varchar(6)` | No | Unique Composite (2) | Periode bulan format `YYYYMM` (contoh: `'202611'`) |
| `current_sequence` | `int unsigned` | No | - | Counter nomor terakhir (Default: `0`) |
| `created_at`, `updated_at` | `timestamp` | Yes | - | Standard Laravel audit timestamps |

**Constraints:**
- `UNIQUE KEY uq_sale_sequences_type_period (transaction_type, period)`

---

### 3.2 Tabel `sales` (Header Transaksi Penjualan / Bon)

| Nama Kolom | Tipe Data | Nullable | Index / Constraint | Penjelasan Bisnis & Teknis |
|---|---|---|---|---|
| `id` | `bigint unsigned` | No | Primary Key | Identitas internal basis data |
| `sale_number` | `varchar(50)` | **Yes** | **Unique Index** | Nomor transaksi resmi sistem (contoh: `BON-202611-0001`). `NULL` saat draft, wajib saat posted. |
| `physical_bon_number` | `varchar(100)` | Yes | Index | Nomor bon fisik eksternal dari kertas lembar pemohon |
| `transaction_type` | `enum('bon','direct')` | No | Index | Klasifikasi transaksi (Default: `'bon'`) |
| `branch_id` | `bigint unsigned` | **Yes** | Foreign Key, Index | Cabang BNI pemohon. Nullable pada draft, **wajib saat posting**. `restrictOnDelete` |
| `work_unit_id` | `bigint unsigned` | **Yes** | Foreign Key, Index | Unit Kerja BNI pemohon. Nullable pada draft, **wajib saat posting**. `restrictOnDelete` |
| `pic_name` | `varchar(100)` | **Yes** | - | Nama penanggung jawab / pemohon unit BNI. Nullable pada draft, **wajib saat posting** |
| `customer_name` | `varchar(100)` | Yes | - | Nama pembeli langsung (opsional untuk transaksi tunai/direct masa depan) |
| `transaction_date` | `date` | No | Index | Tanggal formal bisnis untuk billing dan filter laporan |
| `transaction_at` | `datetime` | **Yes** | Index | Waktu kejadian presisi untuk mutasi stok. Nullable pada draft, **wajib saat posting**. Tanggal harus sama dengan `transaction_date` |
| `status` | `enum('draft','posted','cancelled')` | No | Index | Siklus hidup transaksi (Default: `'draft'`) |
| `billing_status` | `enum('unbilled','partially_billed','billed','non_billable')` | **Yes** | Index | Proyeksi status penagihan. **`NULL` pada draft**, diinisialisasi saat posted |
| `total_selling_amount` | `decimal(15,2)` | No | - | Total nilai penagihan / jual ($\sum \text{subtotal\_selling\_price}$) |
| `total_cooperative_amount` | `decimal(15,2)` | Yes | - | Total nilai acuan koperasi ($\sum \text{subtotal\_cooperative\_price}$) |
| `total_fee_amount` | `decimal(15,2)` | No | - | Total margin/fee KOP ($\sum \text{subtotal\_fee}$) |
| `notes` | `text` | Yes | - | Catatan operasional transaksi |
| `batch_uuid` | `char(36)` | Yes | Index | UUID untuk mengikat seluruh baris `stock_mutations` yang diterbitkan |
| `created_by` | `bigint unsigned` | No | Foreign Key | User pembuat transaksi (`users.id`). `restrictOnDelete` |
| `posted_by` | `bigint unsigned` | Yes | Foreign Key | User yang memposting transaksi. `nullOnDelete` |
| `posted_at` | `timestamp` | Yes | - | Waktu audit sistem saat transaksi diposting |
| `cancelled_by` | `bigint unsigned` | Yes | Foreign Key | User yang membatalkan transaksi. `nullOnDelete` |
| `cancelled_at` | `timestamp` | Yes | - | Waktu audit sistem saat transaksi dibatalkan |
| `cancellation_reason` | `text` | Yes | - | Alasan wajib pembatalan transaksi |
| `created_at`, `updated_at` | `timestamp` | Yes | - | Standar audit Laravel timestamps |

**Composite Indexes:**
- `idx_sales_branch_work_unit (branch_id, work_unit_id)`
- `idx_sales_date_status (transaction_date, status)`
- `idx_sales_billing (transaction_type, billing_status)`

---

### 3.3 Tabel `sale_items` (Rincian Item Barang & Jasa)

| Nama Kolom | Tipe Data | Nullable | Index / Constraint | Penjelasan Bisnis & Teknis |
|---|---|---|---|---|
| `id` | `bigint unsigned` | No | Primary Key | Identitas internal baris detail |
| `sale_id` | `bigint unsigned` | No | Foreign Key, Unique (1) | Relasi ke header `sales.id`. `restrictOnDelete` |
| `product_id` | `bigint unsigned` | No | Foreign Key, Unique (2) | Relasi ke katalog `products.id`. `restrictOnDelete` |
| `unit_id` | `bigint unsigned` | No | Foreign Key | Relasi satuan dasar produk saat transaksi (`units.id`). `restrictOnDelete` |
| `item_type` | `enum('goods','service')` | No | - | Snapshot tipe produk saat posting: fisik atau jasa |
| `item_name_snapshot` | `varchar(255)` | No | - | Snapshot nama produk saat transaksi |
| `item_code_snapshot` | `varchar(50)` | Yes | - | Snapshot kode produk saat transaksi |
| `unit_name_snapshot` | `varchar(50)` | No | - | **Snapshot nama satuan:** Menjaga dokumen lama kebal ubah master satuan |
| `quantity` | `int unsigned` | No | - | Kuantitas barang atau jasa (Wajib $\ge 1$) |
| `selling_price` | `decimal(15,2)` | No | - | Snapshot harga satuan penagihan/jual (Harga BNI pada Bon) |
| `cooperative_price` | `decimal(15,2)` | Yes | - | Snapshot harga satuan acuan koperasi (Wajib pada Bon; nullable pada Direct) |
| `fee_amount` | `decimal(15,2)` | No | - | Selisih fee per unit ($\text{selling\_price} - \text{cooperative\_price}$) |
| `subtotal_selling_price` | `decimal(15,2)` | No | - | Subtotal jual/penagihan ($\text{kuantitas} \times \text{selling\_price}$) |
| `subtotal_cooperative_price` | `decimal(15,2)` | Yes | - | Subtotal acuan koperasi ($\text{kuantitas} \times \text{cooperative\_price}$) |
| `subtotal_fee` | `decimal(15,2)` | No | - | Subtotal fee KOP ($\text{subtotal\_selling} - \text{subtotal\_cooperative}$) |
| `billing_status` | `enum('unbilled','billed','non_billable')` | **Yes** | Index | **Single Source of Truth:** `NULL` saat draft, `'unbilled'` saat posting |
| `stock_mutation_id` | `bigint unsigned` | Yes | Foreign Key, Unique | ID mutasi stok di `stock_mutations.id` (Hanya untuk `goods` status `posted`) |
| `notes` | `text` | Yes | - | Catatan per item |
| `created_at`, `updated_at` | `timestamp` | Yes | - | Standar audit Laravel timestamps |

**Constraints & Indexes:**
- `UNIQUE KEY uq_sale_items_sale_product (sale_id, product_id)` (Anti-duplikasi produk per bon di level database)
- `idx_sale_items_product (product_id)`
- `idx_sale_items_billing (billing_status)`

---

## 4. Algoritma Penomoran & Batas Transaksi InnoDB

Penerbitan nomor transaksi `sale_number` dieksekusi secara terpadu di dalam **transaksi database yang sama dengan posting** (`SalePostingService`):

```php
// Dijalankan di dalam DB::transaction(function () use (...) { ... }, 3)

$period = Carbon::parse($sale->transaction_date)->format('Ym'); // e.g. '202611'
$prefix = ($sale->transaction_type === 'bon') ? 'BON' : 'SLS';

// 1. Inisialisasi atomik idempotent jika baris periode belum terbentuk
DB::table('sale_number_sequences')->insertOrIgnore([
    'transaction_type' => $sale->transaction_type,
    'period'           => $period,
    'current_sequence' => 0,
    'created_at'       => now(),
    'updated_at'       => now(),
]);

// 2. Kunci baris sequence secara pesimistik
$seq = DB::table('sale_number_sequences')
    ->where('transaction_type', $sale->transaction_type)
    ->where('period', $period)
    ->lockForUpdate()
    ->first();

// 3. Naikkan counter urut
$nextNumber = $seq->current_sequence + 1;
DB::table('sale_number_sequences')
    ->where('id', $seq->id)
    ->update([
        'current_sequence' => $nextNumber,
        'updated_at'       => now(),
    ]);

// 4. Format nomor resmi sistem
$saleNumber = sprintf('%s-%s-%04d', $prefix, $period, $nextNumber);
```

**Karakteristik & Integritas:**
- Tidak ada commit parsial terpisah.
- Alokasi sequence terjadi di dalam unit kerja yang sama dengan penerbitan mutasi stok.
- Jika transaksi posting gagal karena alasan apapun, alokasi sequence ikut ter-rollback secara utuh.
- Deadlock retry ditangani pada batas terluar `DB::transaction(..., 3)`.

---

## 5. Lifecycle & State Machine Transaksi (v4.4-FINAL)

```mermaid
stateDiagram-v2
    [*] --> Draft : Buat Transaksi Bon (Provisional)
    note right of Draft
        - sale_number = NULL
        - billing_status = NULL
        - branch_id, work_unit_id, pic_name, transaction_at boleh parsial
    end note

    Draft --> Draft : Update / Simpan Progres (Drafting Auto-save)
    Draft --> [*] : Hapus Draft via SaleService::deleteDraft()
    
    Draft --> Posted : Post Transaksi (SalePostingService Outermost DB::transaction)
    note right of Posted
        1. Validasi kondisional Bon (branch aktif, work unit aktif, pic_name)
        2. Validasi konsistensi transaction_at == transaction_date
        3. Level 1 Lock Product (ASC)
        4. Validasi BCMath dynamic overflow (subtotal & total <= 9.99T)
        5. Alokasi sale_number via sale_number_sequences (InnoDB lockForUpdate)
        6. Terbitkan StockMutation out (goods) via StockMutationService
        7. Set sale_items.billing_status = 'unbilled'
        8. Proyeksikan sales.billing_status = 'unbilled'
    end note
    
    Posted --> Cancelled : Batalkan Transaksi (SaleCancellationService)
    note right of Cancelled
        1. Guard: Seluruh item wajib billing_status == 'unbilled'
        2. Kunci Level 1 Product (ASC) seluruh item barang
        3. Kunci Level 2 StockMutation (ASC)
        4. Reversal atomik seluruh mutasi via StockMutationService
        5. Jika 1 mutasi gagal reversal -> Rollback utuh
        6. Simpan status 'cancelled' & preserve sale_number
    end note
```

---

## 6. Alur Integrasi Atomik Posting (`SalePostingService`)

Integrasi posting dieksekusi dalam batas transaksi terluar tanpa commit manual:

```php
public function postSale(int $saleId, array $payload, User $user): Sale
{
    // Batas transaksi terluar dengan penanganan deadlock retry otomatis
    return DB::transaction(function () use ($saleId, $payload, $user) {
        // 1. Kunci baris header transaksi
        $sale = Sale::lockForUpdate()->findOrFail($saleId);
        
        if ($sale->status !== 'draft') {
            throw new InvalidSaleStateException("Hanya transaksi draft yang dapat diposting.");
        }

        // 2. Validasi Kondisional Data Bon
        if ($sale->transaction_type === 'bon') {
            $branchId   = $payload['branch_id'] ?? $sale->branch_id;
            $workUnitId = $payload['work_unit_id'] ?? $sale->work_unit_id;
            $picName    = trim((string)($payload['pic_name'] ?? $sale->pic_name));

            $branch   = Branch::where('id', $branchId)->where('is_active', true)->firstOrFail();
            $workUnit = WorkUnit::where('id', $workUnitId)->where('is_active', true)->firstOrFail();

            if ($workUnit->branch_id !== $branch->id) {
                throw new InvalidWorkUnitBranchException("Unit Kerja #{$workUnit->name} tidak terdaftar di Cabang {$branch->name}.");
            }
            if ($picName === '') {
                throw new ValidationException("Nama PIC pemohon wajib diisi saat posting Bon.");
            }

            $sale->branch_id    = $branch->id;
            $sale->work_unit_id = $workUnit->id;
            $sale->pic_name     = $picName;
        }

        // 3. Validasi Konsistensi Timestamp
        $transactionAtStr = $payload['transaction_at'] ?? $sale->transaction_at;
        if (!$transactionAtStr) {
            throw new ValidationException("Waktu kejadian transaksi (transaction_at) wajib diisi saat posting.");
        }
        $transactionAt   = Carbon::parse($transactionAtStr);
        $transactionDate = Carbon::parse($sale->transaction_date);

        if ($transactionAt->toDateString() !== $transactionDate->toDateString()) {
            throw new ValidationException("Tanggal pada transaction_at ({$transactionAt->toDateString()}) harus identik dengan transaction_date ({$transactionDate->toDateString()}).");
        }
        $sale->transaction_at = $transactionAt;

        // 4. Penguncian Pesimistik Produk Level 1 (Product ASC)
        $items = $sale->items()->get();
        if ($items->isEmpty()) {
            throw new EmptySaleException("Transaksi tidak memuat rincian barang/jasa.");
        }

        $goodsProductIds = $items->pluck('product_id')->unique()->values()->all();
        sort($goodsProductIds, SORT_NUMERIC);

        $lockedProducts = Product::withTrashed()
            ->whereIn('id', $goodsProductIds)
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        // 5. Validasi Dynamic BCMath & Snapshot Pembekuan
        $maxDecimal = '9999999999999.99';
        $totalSelling = '0.00';
        $totalCoop    = '0.00';
        $totalFee     = '0.00';

        foreach ($items as $item) {
            $product = $lockedProducts[$item->product_id] ?? null;
            if (!$product || $product->trashed() || !$product->is_active) {
                throw new InactiveProductException("Produk [{$item->product_id}] tidak aktif atau telah dihapus.");
            }

            $qtyStr     = (string)$item->quantity;
            $sellStr    = (string)$item->selling_price;
            $coopStr    = (string)($item->cooperative_price ?? '0.00');
            $feeUnitStr = bcsub($sellStr, $coopStr, 2);

            // Validasi fee non-negatif
            if (bccomp($feeUnitStr, '0.00', 2) < 0) {
                throw new NegativeFeeNotAllowedException("Harga penagihan BNI tidak boleh lebih rendah dari harga koperasi.");
            }

            // Hitung subtotal dinamis
            $subSelling = bcmul($qtyStr, $sellStr, 2);
            $subCoop    = bcmul($qtyStr, $coopStr, 2);
            $subFee     = bcmul($qtyStr, $feeUnitStr, 2);

            // Evaluasi batas kapasitas kolom DECIMAL(15,2)
            if (bccomp($subSelling, $maxDecimal, 2) > 0 ||
                bccomp($subCoop, $maxDecimal, 2) > 0 ||
                bccomp($subFee, $maxDecimal, 2) > 0) {
                throw new DecimalOverflowException("Subtotal item melebihi kapasitas maksimum Rp 9.999.999.999.999,99.");
            }

            // Akumulasi total header
            $totalSelling = bcadd($totalSelling, $subSelling, 2);
            $totalCoop    = bcadd($totalCoop, $subCoop, 2);
            $totalFee     = bcadd($totalFee, $subFee, 2);

            if (bccomp($totalSelling, $maxDecimal, 2) > 0 ||
                bccomp($totalCoop, $maxDecimal, 2) > 0 ||
                bccomp($totalFee, $maxDecimal, 2) > 0) {
                throw new DecimalOverflowException("Total akumulasi transaksi melebihi kapasitas maksimum Rp 9.999.999.999.999,99.");
            }

            // Bekukan snapshot
            $item->item_type                   = $product->type;
            $item->item_name_snapshot          = $product->name;
            $item->item_code_snapshot          = $product->code;
            $item->unit_id                     = $product->unit_id;
            $item->unit_name_snapshot          = $product->unit->name;
            $item->fee_amount                  = $feeUnitStr;
            $item->subtotal_selling_price      = $subSelling;
            $item->subtotal_cooperative_price  = $subCoop;
            $item->subtotal_fee                = $subFee;
            $item->billing_status              = ($sale->transaction_type === 'bon') ? 'unbilled' : 'non_billable';
            $item->save();
        }

        // 6. Alokasi Nomor Resmi Concurrency-Safe
        $sale->sale_number = $this->saleNumberService->generateNextNumber($sale->transaction_type, $sale->transaction_date);

        // 7. Terbitkan Mutasi Stok Fisik (Goods Only) via StockMutationService
        $batchUuid = (string) Str::uuid();
        foreach ($items as $item) {
            if ($item->item_type === 'goods') {
                $mutation = $this->stockMutationService->postSingleMutation([
                    'product_id'       => $item->product_id,
                    'direction'        => 'out',
                    'mutation_type'    => 'sale',
                    'quantity'         => $item->quantity,
                    'reference_number' => $sale->sale_number,
                    'transaction_at'   => $sale->transaction_at,
                    'notes'            => "Bon Unit BNI: {$sale->sale_number} - Item: {$item->item_name_snapshot}",
                ], $user);

                $item->stock_mutation_id = $mutation->id;
                $item->save();
            }
        }

        // 8. Finalisasi Header Transaksi
        $sale->batch_uuid               = $batchUuid;
        $sale->total_selling_amount     = $totalSelling;
        $sale->total_cooperative_amount = $totalCoop;
        $sale->total_fee_amount         = $totalFee;
        $sale->status                   = 'posted';
        $sale->billing_status           = ($sale->transaction_type === 'bon') ? 'unbilled' : 'non_billable';
        $sale->posted_at                = now();
        $sale->posted_by                = $user->id;
        $sale->save();

        return $sale;
    }, 3); // Otomatis commit jika sukses, otomatis rollback & retry jika deadlock
}
```

---

## 7. Prosedur Pembatalan Transaksi Bon (`SaleCancellationService`)

Pembatalan transaksi Bon yang telah diposting menerapkan urutan penguncian ketat:

```php
public function cancelSale(int $saleId, string $reason, User $user): Sale
{
    $trimmedReason = trim($reason);
    if ($trimmedReason === '') {
        throw new InvalidArgumentException("Alasan pembatalan transaksi wajib diisi.");
    }

    return DB::transaction(function () use ($saleId, $trimmedReason, $user) {
        $sale = Sale::lockForUpdate()->findOrFail($saleId);

        if ($sale->status !== 'posted') {
            throw new InvalidSaleStateException("Hanya transaksi berstatus 'posted' yang dapat dibatalkan.");
        }

        // 1. Guard Status Penagihan: Tolak keras jika ada item yang sudah ditagihkan
        $billedItemsExist = $sale->items()
            ->whereIn('billing_status', ['billed', 'partially_billed'])
            ->exists();

        if ($billedItemsExist) {
            throw new CannotCancelBilledSaleException(
                "Transaksi Bon {$sale->sale_number} tidak dapat dibatalkan karena satu atau lebih item " .
                "telah masuk ke dalam Nota Tagihan resmi. Batalkan tagihan di modul Billing terlebih dahulu."
            );
        }

        // 2. Hirarki Penguncian: Ekstrak seluruh produk barang fisik & urutkan ASC
        $itemsWithMutation = $sale->items()
            ->whereNotNull('stock_mutation_id')
            ->get();

        $productIds = $itemsWithMutation->pluck('product_id')->unique()->values()->all();
        sort($productIds, SORT_NUMERIC);

        // Kunci Level 1: Product ASC
        Product::whereIn('id', $productIds)
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        // Kunci Level 2: StockMutation ASC
        $mutationIds = $itemsWithMutation->pluck('stock_mutation_id')->all();
        sort($mutationIds, SORT_NUMERIC);
        StockMutation::whereIn('id', $mutationIds)
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        // 3. Eksekusi Reversal per Mutasi Fisik
        foreach ($itemsWithMutation as $item) {
            $this->stockMutationService->reverseTransaction(
                $item->stock_mutation_id,
                "Pembatalan Bon {$sale->sale_number}: {$trimmedReason}",
                $user
            );
        }

        // 4. Perbarui Status Transaksi
        $sale->status              = 'cancelled';
        $sale->cancelled_at        = now();
        $sale->cancelled_by        = $user->id;
        $sale->cancellation_reason = $trimmedReason;
        $sale->save();

        return $sale;
    }, 3);
}
```

### 7.1 Resolusi Relasional Multi-Unit pada Penagihan Bulanan (Multi-Unit Billing Relational Navigation)

Pada operasional stakeholder (terbukti pada Nota Tagihan No. 127), satu Nota Tagihan akhir bulan dapat menggabungkan transaksi bon dari berbagai unit kerja dalam satu cabang yang sama (misal Frontliner, PMC 1, PMC 2).

Ketentuan arsitektural untuk agregasi penagihan bulanan pada Phase 5:
1. **Navigasi Relasional Terstruktur:** Identitas unit kerja pada setiap baris item Nota Tagihan wajib diperoleh secara navigasi relasional melalui Eloquent:
   $$\text{invoice\_items} \longrightarrow \text{sale\_items} \longrightarrow \text{sales} \longrightarrow \text{work\_units}$$
2. **Larangan Penggunaan Catatan Bebas:** Dilarang keras mengandalkan kolom bebas `sale_items.notes` untuk menentukan unit kerja penagihan. Kolom `notes` murni untuk catatan operasional.
3. **Penyelarasan Pengaturan Dokumen:** Informasi dokumen stakeholder seperti Nomor Rekening Koperasi BNI (`045342771`), Manajer Penandatangan (`HADI SOERJANTO / MGR`), dan tata letak nota dikelola melalui konfigurasi aplikasi dinamis (TBD-17, TBD-18, TBD-19), bukan di-hardcode di kode program.

---

## 8. Analisis Risiko Teknis & Strategi Mitigasi (v4.5-FINAL)

| No | Risiko Teknis | Dampak Potensial | Strategi Mitigasi Arsitektural |
|---|---|---|---|
| 1 | Overflow aritmatika pada perkalian kuantitas dan harga | Nilai terpotong atau database insert error | **Dynamic BCMath Bounds:** Validasi dinamis `bcmul` dan `bcadd` dengan batas kolom `9999999999999.99` pada subtotal dan total transaksi. |
| 2 | Nested transaction retry conflict antara Service | Transaksi savepoint deadlock atau double rollback | **Outer Boundary Control:** `SalePostingService` memegang kendali `DB::transaction(..., 3)` terluar dengan commit otomatis. |
| 3 | Distorsi kronologi saldo stok akibat default midnight | Mutasi pengeluaran bon mendahului pembelian di hari yang sama | **Timestamp Separation & Consistency:** `transaction_at` presisi, dilarang default `00:00:00`, tanggal wajib cocok dengan `transaction_date`. |
| 4 | Deadlock saat pembatalan transaksi multi-item | Request pembatalan freeze atau timeout | **Lock Hierarchy Multi-Item:** Kunci `Product` secara berurutan `product_id ASC` sebelum mengeksekusi reversal mutasi. |
| 5 | Duplikasi produk dalam satu lembar bon | Perhitungan kuantitas dan harga menjadi rancu | **Database Unique Key:** `UNIQUE KEY uq_sale_items_sale_product (sale_id, product_id)`. |
| 6 | Perubahan nama satuan master mengubah bon historis | Dokumen audit masa lalu tidak akurat | **Unit Name Snapshot:** Membekukan `unit_name_snapshot` pada saat posting. |
| 7 | Bon yang sudah ditagihkan dibatalkan sepihak | Selisih piutang antara invoice resmi BNI dan buku koperasi | **Billing Guard:** Pengecekan `billing_status === 'unbilled'` wajib lolos sebelum pembatalan diizinkan. |
| 8 | Kesalahan pemetaan nomor Bon internal/fisik dengan nomor Nota Tagihan akhir bulan | Kegagalan penomoran atau duplikasi format dokumen | **Separation of Concerns:** `sales.sale_number` (`BON-YYYYMM-XXXX`) murni untuk Bon harian internal sistem, `sales.physical_bon_number` untuk kertas fisik (TBD-09), sedangkan pola Nota Tagihan akhir bulan (`Tla./ KSC / xxx`) dialokasikan pada modul Billing Phase 5 (`invoices.invoice_number` - TBD-07). |
| 9 | Hardcoded identitas rekening atau pejabat penandatangan stakeholder | Sistem tidak adaptif saat pejabat berganti atau rekening berubah | **Configurable Parameters:** Simpan nomor rekening BNI `045342771` (TBD-17) dan pejabat penandatangan (TBD-18) dalam konfigurasi aplikasi / database setting. |

---

## 9. Rencana Eksekusi Milestone Phase 4

1. **Milestone 4.1: Database Foundation & Eloquent Models**
   - Migration: `sale_number_sequences`, `sales`, `sale_items` (dengan kolom nullable saat draft dan foreign key `restrictOnDelete`).
   - Eloquent Models: `SaleNumberSequence`, `Sale`, `SaleItem` dengan casts desimal, query scopes, dan relasi.
   - Pengujian skema otomatis (`SaleSchemaTest.php`).
2. **Milestone 4.2: Domain Service & Stock Integration**
   - Implementasi `SaleNumberService`, `SalePostingService`, `SaleCancellationService`.
   - Dynamic BCMath arithmetic, Level 1 Product ASC locking, integrasi `StockMutationService`.
   - Domain Unit/Feature Tests.
3. **Milestone 4.3: FormRequests & HTTP Controllers**
   - FormRequests dengan pencegahan duplikasi produk dan validasi kapasitas nominal.
   - `SaleController` / `BonController` terproteksi session auth.
4. **Milestone 4.4: User Interface Implementation (Blade & Tailwind CSS 4)**
   - Halaman Ringkasan Bon, Formulir Input Dinamis, Detail Transaksi, dan Modal Pembatalan.
5. **Milestone 4.5: Integration Acceptance & Documentation Checkpoint**
   - Audit end-to-end seluruh alur transaksi, verifikasi regresi 100%, build Vite, dan sinkronisasi dokumentasi.
