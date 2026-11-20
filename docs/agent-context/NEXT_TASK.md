# NEXT TASK — Panduan Tugas Berikutnya KoperasiOps

> **Status Dokumen:** Handover Task (Persiapan Phase 4: Sales & Bon Unit Kerja BNI)
> **Terakhir Diperbarui:** 20 November 2026
> **Target Pelaksana:** Agent / Pengembang berikutnya yang melanjutkan sesi ini.

---

## 1. Terakhir Berhenti di Mana?

Pekerjaan **Phase 3 — Inventory (Persediaan & Ledger Mutasi Stok)** telah **SELESAI 100% DAN TERVERIFIKASI INTEGRASINYA (Milestone 3.1 s.d. 3.5)**:
- **Milestone 3.1: Database Foundation:** Tabel `stock_mutations`, covering indexes, relasi Eloquent terisolasi.
- **Milestone 3.2: Domain Service & Ledger Logic:** `StockService` (pure transaction ledger dinamis, MySQL signed arithmetic, chronological timeline) & `StockMutationService` (single, batch, adjustment delta, reversal contra-entry, locking concurrency).
- **Milestone 3.3: FormRequests & HTTP Controllers:** 7 Controllers, 6 FormRequests, 14 rute terproteksi auth, validasi produk aktif eksplisit.
- **Milestone 3.4A: Inventory UI Foundation:** Halaman Stock Overview, Initial Stock Form, Stock In Form (Single & Batch), Tailwind CSS 4, integrasi menu sidebar Persediaan.
- **Milestone 3.4B: Dedicated Flows Lanjutan:** Stock Out Form (internal use & donation), Stock Adjustment Form (live preview delta AJAX/JSON), Riwayat Mutasi Lengkap, Detail Mutasi & Reversal Modal, Kartu Stok Kronologis Pure Ledger Running Balance.
- **Milestone 3.5: Integration Acceptance:**
  - Audit menyeluruh 10 alur persediaan.
  - Method alias kanonikal `adjustStock()` ditambahkan di samping `postStockAdjustment()`.
  - Pembuatan test suite integrasi `StockIntegrationAcceptanceTest.php` menguji 5 skenario (A, B, C, D, E) secara end-to-end.
  - Seluruh test suite (157 test, 694 assertions) lulus 100% via `php tests/runner.php`.
  - Kompilasi Vite production build bersih.
  - Migrasi MySQL XAMPP terkonfirmasi Batch 3 Ran.

---

## 2. Tujuan Pekerjaan Berikutnya: Phase 4 — Sales & Bon (Bon Pemakaian & Penjualan Unit Kerja BNI)

Setelah review penutupan Phase 3 diterima oleh System Analyst / pengguna, lanjutkan ke **Phase 4**:

1. **Arsitektur Transaksi Penjualan / Bon Unit:**
   - Tabel `sales` / `bon_transactions` dan `sale_items`.
   - Snapshot harga mutlak pada saat transaksi: Harga BNI, Harga Beli/Koperasi, Margin Fee Koperasi, Subtotal.
   - Relasi ke Unit Kerja BNI (`work_units`) dan Cabang BNI (`branches`).
2. **Integrasi Otomatis ke Ledger Persediaan (Phase 3):**
   - Setiap penjualan barang fisik memicu mutasi stok bertipe `sale` dengan arah `out` melalui `StockMutationService`.
   - Produk bertipe `service` (jasa) dicatat di bon tanpa memotong kuantitas fisik stok.
   - Proteksi saldo defisit: Transaksi penjualan dibatalkan secara atomik bila stok fisik tidak mencukupi.
3. **Status Penagihan (Billing Flag):**
   - Kolom status penagihan (`unbilled`, `billed`, `paid`) sebagai persiapan integrasi ke Phase 5 (Invoicing).

---

## 3. Instruksi Khusus untuk Agen Berikutnya

1. **JANGAN melakukan coding Phase 4 sebelum pengguna / System Analyst memberikan otorisasi resmi.**
2. **Patuhi Git Policy Mutlak:** Dilarang menjalankan `git add`, `git commit`, `git push`, atau mengubah git config.
3. **Jalankan baseline test sebelum mulai:** `php tests/runner.php` (harus 157 tests, 694 assertions passing).
