---
title: "Product Requirements Document (PRD) — KoperasiOps"
subtitle: "Sistem Informasi Pengelolaan Persediaan, Penjualan, Penagihan, dan Pelaporan Koperasi"
author: "Dokumen kebutuhan produk — Draft baseline untuk AI coding agent"
date: "6 November 2026"
---

# PRODUCT REQUIREMENTS DOCUMENT (PRD)

## KoperasiOps — Sistem Informasi Pengelolaan Persediaan, Penjualan, Penagihan, dan Pelaporan Koperasi

| Metadata | Nilai |
|---|---|
| Nama produk sementara | KoperasiOps |
| Jenis dokumen | Product Requirements Document (PRD) |
| Versi | 1.0 — Draft baseline |
| Tanggal | 6 November 2026 |
| Status | Baseline untuk analisis teknis dan perencanaan implementasi; aturan yang ditandai TBD wajib dikonfirmasi |
| Target platform | Web application |
| Pengguna utama | Bendahara koperasi |
| Teknologi rencana | Laravel, PHP, MySQL, Blade/Livewire, Tailwind CSS |
| MVP | Master data, persediaan, bon/penjualan, penagihan, draft, pembayaran dasar, dan dokumen PDF |

> **Instruksi penting untuk AI agent:** Dokumen ini adalah spesifikasi produk dan sumber acuan utama. Jangan langsung mengimplementasikan semua fitur sekaligus. Baca seluruh PRD, identifikasi keputusan yang masih TBD, usulkan urutan implementasi, dan kerjakan per milestone. Jangan mengarang aturan bisnis yang belum dikonfirmasi. Jika perubahan kode diperlukan, jelaskan rencana dan file yang terdampak terlebih dahulu, lalu implementasikan hanya ruang lingkup milestone yang diminta.

---

# 1. Ringkasan Eksekutif

KoperasiOps adalah aplikasi web untuk mendigitalisasi sebagian proses operasional koperasi, terutama pencatatan persediaan barang, pengeluaran/pemakaian barang oleh kantor atau unit BNI, penyusunan bon dan tagihan, pencatatan pembayaran, serta pembuatan dokumen laporan.

Kebutuhan ini berasal dari proses kerja yang sebelumnya menggunakan kartu persediaan dan dokumen tagihan manual. Proses manual membuat pengguna harus menghitung sisa barang, merekap transaksi, membandingkan nilai harga, dan menyusun dokumen penagihan secara terpisah. Sistem ditujukan untuk mengurangi input berulang, mempercepat perhitungan, memperbaiki keterlacakan transaksi, dan menghasilkan rekap yang siap dicetak.

Ruang lingkup awal berfokus pada inventori, penjualan/pemakaian barang, penagihan, dan pelaporan. Koperasi memiliki aktivitas yang dapat mencakup barang fisik maupun layanan, misalnya fotocopy. Karena itu, sistem perlu membedakan item inventori dengan item layanan. Modul simpan pinjam pernah dipertimbangkan sebagai bagian koperasi serba usaha, tetapi belum didukung contoh proses dan dokumen yang cukup. Modul tersebut tidak termasuk MVP dan hanya menjadi kemungkinan pengembangan lanjutan.

Pengguna utama pada tahap awal adalah satu jenis pengguna, yaitu bendahara. Sistem tetap menggunakan autentikasi untuk melindungi data. Portal anggota, multi-role, persetujuan berjenjang, dan aplikasi mobile native tidak termasuk MVP.

Keluaran utama adalah PDF yang siap dicetak, khususnya kartu persediaan, rekap transaksi, nota tagihan, dan surat pengantar tagihan. DOCX dapat dipertimbangkan setelah alur PDF dan template dokumen stabil.

## 1.1 Tujuan Produk

1. Menggantikan pencatatan persediaan dan transaksi yang sebelumnya dilakukan secara manual dengan pencatatan digital terstruktur.
2. Menghitung sisa stok secara otomatis berdasarkan pergerakan barang.
3. Mencatat transaksi barang keluar dengan alasan yang jelas, termasuk transaksi yang dapat dan tidak dapat ditagihkan.
4. Menyimpan perbedaan nilai harga koperasi dan harga penagihan kepada pembeli/unit BNI sesuai kebijakan yang dikonfirmasi.
5. Menghasilkan rekap dan dokumen penagihan berdasarkan periode, cabang/kantor, dan unit yang relevan.
6. Menyediakan penyimpanan draft sehingga bendahara dapat meninggalkan aplikasi dan melanjutkan pekerjaan sebelumnya.
7. Menyediakan histori transaksi dan dokumen untuk memudahkan penelusuran.

## 1.2 Indikator Keberhasilan Produk

| ID | Indikator | Kriteria awal |
|---|---|---|
| KPI-01 | Akurasi stok | Saldo pada kartu stok sama dengan saldo yang dihitung dari seluruh mutasi yang telah diposting. |
| KPI-02 | Akurasi nilai dokumen | Total tagihan, total harga koperasi, dan fee KOP pada dokumen sama dengan hasil perhitungan detail. |
| KPI-03 | Keterlacakan | Setiap perubahan stok dapat ditelusuri ke transaksi sumber, tanggal, tipe, dan keterangannya. |
| KPI-04 | Pencegahan duplikasi | Detail bon yang telah dimasukkan ke invoice tidak dapat ditagihkan kembali tanpa proses koreksi yang tercatat. |
| KPI-05 | Keberlanjutan pekerjaan | Draft yang disimpan dapat dibuka kembali oleh pengguna yang sama setelah keluar atau login ulang. |
| KPI-06 | Kesiapan dokumen | PDF dapat dibuka, dibaca, dicetak, dan memuat total yang sesuai dengan data sistem. |
| KPI-07 | Pengurangan pekerjaan manual | Pengguna dapat menghasilkan kartu stok dan rekap tagihan tanpa menghitung ulang secara manual di luar sistem. |

Target kuantitatif waktu proses dan volume data belum ditetapkan. Nilai performa harus diuji pada lingkungan implementasi dan disepakati sebelum rilis.

---

# 2. Dasar Kebutuhan dan Bukti Stakeholder

PRD ini disusun dari hasil brainstorming, dokumen pengumpulan informasi awal, contoh surat pengantar tagihan, nota tagihan beberapa unit BNI, dan kartu persediaan beberapa produk.

## 2.1 Ringkasan sumber

| Kode | Sumber | Informasi yang digunakan |
|---|---|---|
| SRC-01 | Dokumen “Projek PAW website.docx” | Masalah pencatatan manual, tujuan efisiensi, pilihan inventori/simpan pinjam, penyimpanan progres/histori, laporan siap cetak, dan use case awal. |
| SRC-02 | Surat pengantar tagihan fotocopy kantor BNI KCU Tulungagung | Contoh surat resmi, periode tagihan Oktober 2026, nilai tagihan Rp1.021.500, permintaan pembukuan ke rekening koperasi, dan permintaan bukti pembukuan/nota kredit. |
| SRC-03 | Contoh nota tagihan air mineral/minuman | Contoh rincian item, kuantitas, satuan, harga penagihan, harga koperasi, fee KOP, dan total. |
| SRC-04 | Contoh nota tagihan ATK untuk beberapa kantor/unit | Contoh tagihan ATK, rincian barang, kuantitas, satuan, dua kelompok harga, fee KOP, dan keterangan unit. |
| SRC-05 | Kartu persediaan Aqua galon | Contoh kartu stok dengan jumlah masuk/keluar, sisa barang, harga satuan, nilai masuk/keluar, saldo, dan keterangan. |
| SRC-06 | Kartu persediaan Pulpy | Contoh pencatatan saldo awal, penjualan/pengeluaran, kuantitas tersisa, harga satuan, nilai saldo, dan tanggal. |
| SRC-07 | Kartu persediaan Teh Kotak | Contoh pergerakan barang dengan uraian seperti pembelian, terjual, UMC, dan pemberian; memperlihatkan bahwa jenis uraian perlu dibedakan dari arah stok. |

## 2.2 Fakta yang didukung dokumen

1. Pencatatan manual membutuhkan waktu dan berpotensi menimbulkan kesalahan data.
2. Kartu persediaan mencatat tanggal, uraian, jumlah barang masuk, jumlah barang keluar, sisa barang, harga satuan, jumlah harga masuk/keluar, saldo, dan keterangan.
3. Contoh tagihan memuat nama barang/jasa, kuantitas, satuan, nilai harga, harga koperasi, fee KOP, dan total.
4. Contoh tagihan ditujukan kepada kantor/cabang atau unit BNI yang berbeda.
5. Setidaknya ada contoh tagihan untuk barang fisik dan layanan fotocopy.
6. Surat pengantar contoh meminta pembayaran/pembukuan tagihan dan pengiriman bukti pembukuan atau nota kredit.
7. Stakeholder menginginkan pengguna dapat menyimpan progres pekerjaan dan melanjutkannya ketika kembali mengakses aplikasi.
8. Keluaran yang diharapkan berupa rekapitulasi/dokumen yang dapat dicetak.

## 2.3 Interpretasi dan rekomendasi desain

Hal berikut merupakan interpretasi yang masuk akal dari bukti, tetapi bukan fakta yang telah dikonfirmasi:

- Bon/pemakaian barang kemungkinan menjadi sumber rincian yang direkap menjadi tagihan per kantor/cabang dan periode.
- Unit seperti FRONTLINER, PMC 1, dan PMC 2 sebaiknya menjadi master data yang dapat dikelola, bukan enum yang ditanam permanen dalam kode.
- Kartu persediaan sebaiknya dihasilkan dari ledger mutasi stok, bukan diisi sebagai tabel terpisah yang dapat diedit bebas.
- Harga pada transaksi harus disimpan sebagai snapshot agar perubahan harga master di kemudian hari tidak mengubah dokumen lama.
- Pengeluaran barang perlu mempunyai alasan dan status dapat ditagihkan yang terpisah. “Barang keluar” tidak otomatis berarti “penjualan”.
- Pembayaran perlu dapat dihubungkan ke tagihan dan bukti pembayaran/nota kredit.

## 2.4 Ketidakpastian yang tidak boleh diasumsikan

- Kepanjangan dan arti “UMC” belum diketahui.
- Belum diketahui apakah setiap bon selalu dibuat per unit dan kemudian digabung ke satu invoice bulanan.
- Belum diketahui metode penilaian harga pokok persediaan ketika harga pembelian berubah.
- Belum diketahui apakah harga koperasi pada nota sama dengan harga pokok barang, harga transfer internal, atau tarif lain.
- Belum diketahui apakah fee KOP adalah pendapatan/komisi bruto, margin, atau mempunyai komponen biaya lain.
- Belum diketahui apakah pembayaran dapat dilakukan sebagian, sekaligus, atau melalui beberapa bukti.
- Belum diketahui apakah tagihan layanan (contoh fotocopy) menggunakan struktur fee yang sama dengan barang.
- Belum tersedia proses simpan pinjam yang cukup untuk dijadikan persyaratan MVP.

---

# 3. Pengguna, Aktor, dan Hak Akses

## 3.1 Aktor MVP

| Aktor | Deskripsi | Hak akses |
|---|---|---|
| Bendahara | Pengguna utama yang mengelola data operasional dan dokumen koperasi. | Login, mengelola master data, mencatat mutasi stok, mencatat bon/penjualan/pemakaian, menyusun tagihan, mencatat pembayaran, menyimpan draft, dan menghasilkan laporan. |

MVP hanya memerlukan satu jenis role. Sistem boleh memiliki satu atau beberapa akun bendahara secara teknis, tetapi skema multi-role dan persetujuan oleh ketua/pengawas tidak termasuk kebutuhan awal.

## 3.2 Hak akses yang tidak termasuk MVP

- Akun anggota koperasi.
- Portal publik yang menampilkan ringkasan keuangan.
- Hak akses terpisah untuk admin, ketua, pengawas, kasir, atau unit BNI.
- Approval workflow multi-level.

## 3.3 Autentikasi

- Pengguna harus login untuk mengakses data operasional.
- Password disimpan menggunakan mekanisme hashing yang disediakan framework.
- Pengguna dapat logout dengan aman.
- Halaman dan endpoint operasional tidak boleh dapat diakses tanpa autentikasi.
- Fitur reset password dapat menggunakan mekanisme standar Laravel jika layanan email tersedia; konfigurasi email bukan prasyarat fungsional MVP lokal.

---

# 4. Ruang Lingkup Produk

## 4.1 Dalam cakupan MVP

| ID | Modul | Prioritas | Ringkasan |
|---|---|---|---|
| SCOPE-01 | Autentikasi | Must | Login/logout pengguna bendahara. |
| SCOPE-02 | Dashboard | Must | Ringkasan stok, mutasi, bon, tagihan, dan pembayaran. |
| SCOPE-03 | Master data | Must | Produk, kategori, satuan, cabang/kantor, dan unit/bagian. |
| SCOPE-04 | Persediaan | Must | Saldo awal, barang masuk, barang keluar, koreksi, dan kartu stok. |
| SCOPE-05 | Bon/pemakaian/penjualan | Must | Pencatatan barang atau layanan yang digunakan/dijual kepada kantor/unit. |
| SCOPE-06 | Harga transaksi | Must | Snapshot harga koperasi dan harga penagihan, serta perhitungan fee jika berlaku. |
| SCOPE-07 | Draft | Must | Simpan otomatis dan lanjutkan pekerjaan yang belum selesai. |
| SCOPE-08 | Penagihan | Must | Membuat rekap tagihan berdasarkan periode dan penerima dari transaksi yang dapat ditagihkan. |
| SCOPE-09 | Dokumen PDF | Must | Kartu stok, rekap, nota tagihan, dan surat pengantar. |
| SCOPE-10 | Pembayaran | Should | Mencatat tanggal, nominal, referensi, dan bukti pembayaran/nota kredit. |
| SCOPE-11 | Audit/history | Should | Jejak perubahan dan status transaksi penting. |
| SCOPE-12 | DOCX | Could | Ekspor dokumen Word setelah PDF stabil. |

## 4.2 Di luar cakupan MVP

1. Modul simpan pinjam dan amortisasi/angsuran pinjaman.
2. Akuntansi lengkap: jurnal umum, buku besar, neraca saldo, neraca, laporan laba rugi formal, dan laporan arus kas akuntansi.
3. Payroll atau penggajian.
4. Pembayaran online/payment gateway.
5. Integrasi langsung ke core banking atau API BNI.
6. Sinkronisasi otomatis dengan sistem eksternal BNI.
7. Multi-tenant untuk banyak koperasi yang terpisah.
8. Aplikasi Android/iOS native.
9. Portal anggota dan publikasi laporan publik.
10. Persetujuan digital berjenjang.
11. OCR atau ekstraksi otomatis dari foto nota/kartu stok.
12. Import Excel massal sebagai kewajiban MVP; dapat menjadi fitur lanjutan.

## 4.3 Prinsip pengembangan

- Selesaikan alur inventori sampai laporan sebelum menambahkan modul simpan pinjam.
- Utamakan akurasi dan keterlacakan daripada banyaknya menu.
- Semua angka pada dokumen harus berasal dari data transaksi yang tersimpan.
- Setiap transaksi yang memengaruhi stok harus menghasilkan jejak mutasi.
- Jangan menghapus transaksi yang sudah diposting secara fisik; gunakan pembatalan/koreksi yang memiliki jejak.
- Data master dapat berubah, tetapi snapshot harga/deskripsi pada transaksi historis tidak boleh berubah.

---

# 5. Proses Bisnis

## 5.1 Proses AS-IS berdasarkan sumber

Proses manual yang terlihat/diindikasikan oleh dokumen:

1. Pengguna mencatat persediaan barang pada kartu persediaan.
2. Pembelian/penerimaan barang dicatat sebagai barang masuk.
3. Penjualan, pemakaian, atau pengeluaran lain dicatat sebagai barang keluar dengan uraian.
4. Saldo barang dan nilai pada kartu dihitung/diperbarui secara manual.
5. Rincian barang atau layanan disusun dalam nota tagihan kepada kantor/unit BNI.
6. Tagihan periode tertentu disertai surat pengantar.
7. Setelah pembukuan/pembayaran, koperasi meminta atau menerima bukti pembukuan/nota kredit.

Detail proses persetujuan, frekuensi input, pembagian tugas, dan mekanisme rekonsiliasi belum diketahui.

## 5.2 Proses TO-BE yang diusulkan

1. Bendahara login.
2. Bendahara mengelola master produk, satuan, cabang/kantor, dan unit.
3. Bendahara mencatat saldo awal atau penerimaan/pembelian barang.
4. Sistem memvalidasi kuantitas dan menyimpan transaksi sebagai draft atau mem-posting transaksi.
5. Setelah transaksi stok diposting, sistem membuat mutasi stok dan memperbarui saldo terhitung.
6. Bendahara mencatat bon/pengeluaran/penjualan barang atau jasa, memilih penerima/cabang/unit, tanggal, jenis transaksi, serta item dan kuantitas.
7. Untuk item inventori, sistem memeriksa dan mengurangi stok ketika transaksi diposting. Untuk jasa, sistem tidak membuat mutasi stok.
8. Bendahara menandai apakah baris transaksi dapat ditagihkan atau tidak, sesuai kebijakan yang disepakati.
9. Sistem menyimpan snapshot harga koperasi dan harga penagihan pada baris transaksi.
10. Bendahara memilih transaksi yang memenuhi syarat untuk dibuat menjadi tagihan pada periode dan penerima tertentu.
11. Sistem mencegah detail transaksi yang sama ditagihkan dua kali.
12. Sistem menghitung total harga penagihan, total harga koperasi, dan fee KOP berdasarkan formula yang disetujui.
13. Bendahara memeriksa pratinjau, lalu menerbitkan tagihan.
14. Sistem menghasilkan PDF nota tagihan dan surat pengantar.
15. Bendahara mencatat pembayaran dan melampirkan bukti pembukuan/nota kredit jika tersedia.
16. Bendahara dapat melihat status tagihan dan mencetak laporan.

## 5.3 Diagram alur konseptual

```mermaid
flowchart TD
    A[Login Bendahara] --> B[Kelola Master Data]
    B --> C[Catat Saldo Awal / Barang Masuk]
    C --> D[Catat Bon / Barang atau Jasa Keluar]
    D --> E{Item inventori?}
    E -->|Ya| F[Validasi dan Mutasi Stok]
    E -->|Tidak| G[Catat sebagai Layanan]
    F --> H{Dapat ditagihkan?}
    G --> H
    H -->|Tidak| I[Simpan sebagai transaksi non-tagihan]
    H -->|Ya| J[Masuk Daftar Kandidat Tagihan]
    J --> K[Pilih Periode dan Penerima]
    K --> L[Hitung Total dan Fee KOP]
    L --> M[Pratinjau dan Terbitkan Tagihan]
    M --> N[Generate PDF]
    N --> O[Catat Pembayaran dan Bukti]
    O --> P[Laporan dan Rekonsiliasi]
```

---

# 6. Katalog Use Case

## 6.1 Daftar use case

| ID | Use case | Aktor | Prioritas |
|---|---|---|---|
| UC-01 | Login | Bendahara | Must |
| UC-02 | Melihat dashboard | Bendahara | Must |
| UC-03 | Mengelola kategori barang | Bendahara | Must |
| UC-04 | Mengelola produk dan satuan | Bendahara | Must |
| UC-05 | Mengelola cabang/kantor dan unit BNI | Bendahara | Must |
| UC-06 | Mencatat saldo awal persediaan | Bendahara | Must |
| UC-07 | Mencatat pembelian/barang masuk | Bendahara | Must |
| UC-08 | Mencatat barang keluar/non-tagihan | Bendahara | Must |
| UC-09 | Mencatat bon/penjualan/pemakaian yang dapat ditagihkan | Bendahara | Must |
| UC-10 | Melihat kartu persediaan | Bendahara | Must |
| UC-11 | Menyimpan dan melanjutkan draft | Bendahara | Must |
| UC-12 | Membuat rekap tagihan | Bendahara | Must |
| UC-13 | Menerbitkan nota tagihan | Bendahara | Must |
| UC-14 | Membuat surat pengantar tagihan | Bendahara | Must |
| UC-15 | Mencatat pembayaran/bukti pembukuan | Bendahara | Should |
| UC-16 | Melihat laporan operasional | Bendahara | Must |
| UC-17 | Mengunduh laporan PDF | Bendahara | Must |
| UC-18 | Membatalkan/mengoreksi transaksi | Bendahara | Must |
| UC-19 | Melihat histori perubahan | Bendahara | Should |

## 6.2 Spesifikasi use case utama

### UC-07 — Mencatat barang masuk

- **Tujuan:** menambah persediaan melalui pembelian/penerimaan atau saldo awal.
- **Prasyarat:** bendahara login; produk dan satuan telah tersedia.
- **Data input:** tanggal, nomor referensi (opsional sesuai proses), jenis masuk, produk, kuantitas, harga pokok satuan (bila tersedia), satuan, pemasok/keterangan (bila relevan).
- **Alur utama:** bendahara membuka formulir barang masuk; mengisi header dan detail; sistem memvalidasi data; bendahara menyimpan draft atau mem-posting; sistem membuat mutasi masuk dan memperbarui saldo.
- **Alur alternatif:** jika data belum lengkap, simpan sebagai draft; jika kuantitas/harga tidak valid, tampilkan pesan validasi.
- **Pasca-kondisi:** transaksi berstatus draft atau posted; hanya posted yang memengaruhi stok.
- **Kriteria penerimaan:** saldo bertambah tepat sebesar kuantitas yang diposting; transaksi draft tidak mengubah saldo; mutasi bisa ditelusuri ke sumbernya.

### UC-08 — Mencatat barang keluar/non-tagihan

- **Tujuan:** mencatat barang keluar karena pemakaian internal, pemberian, UMC, koreksi, atau alasan lain yang belum tentu ditagihkan.
- **Prasyarat:** produk tersedia dan saldo mencukupi, kecuali kebijakan koreksi khusus.
- **Data input:** tanggal, jenis/uraian, produk, kuantitas, penerima/unit (jika ada), keterangan, status dapat ditagihkan (default false untuk alur non-tagihan).
- **Alur utama:** bendahara memilih jenis pengeluaran dan detail; sistem memvalidasi saldo; transaksi diposting; sistem membuat mutasi keluar.
- **Aturan:** alasan transaksi dan arah mutasi stok adalah dua atribut berbeda. Jangan menentukan arah stok hanya berdasarkan teks uraian.
- **Kriteria penerimaan:** stok berkurang sesuai kuantitas; transaksi tidak muncul sebagai kandidat invoice jika tidak ditandai billable.

### UC-09 — Mencatat bon/penjualan/pemakaian yang dapat ditagihkan

- **Tujuan:** mencatat penggunaan barang atau layanan oleh kantor/unit yang menjadi dasar penagihan.
- **Data header:** tanggal, cabang/kantor penerima, unit/bagian penerima, nomor bon/referensi (bila digunakan), keterangan, status.
- **Data detail:** tipe item (produk inventori atau layanan), produk/jasa, deskripsi snapshot, kuantitas, satuan, harga koperasi satuan, harga penagihan satuan, subtotal masing-masing, fee KOP.
- **Alur utama:** bendahara membuat bon; memilih penerima; menambahkan item; sistem menghitung nilai; bendahara menyimpan draft atau mem-posting; transaksi posted dapat dipilih untuk invoice.
- **Aturan stok:** item inventori yang diposting mengurangi stok; item layanan tidak mengubah stok.
- **Aturan tagihan:** billable harus eksplisit. Item non-billable tidak boleh masuk invoice.
- **Kriteria penerimaan:** setiap baris menyimpan snapshot harga; stok hanya berubah untuk item inventori yang diposting; total detail sama dengan total header.

### UC-10 — Melihat kartu persediaan

- **Tujuan:** menampilkan riwayat pergerakan dan saldo barang seperti kartu persediaan manual.
- **Filter:** produk dan rentang/periode tanggal.
- **Kolom minimum:** tanggal, nomor transaksi/referensi, uraian, jumlah masuk, jumlah keluar, saldo kuantitas, harga satuan atau nilai terkait jika tersedia, nilai masuk/keluar jika dapat dihitung, saldo nilai jika metode penilaian sudah disepakati, keterangan.
- **Aturan:** daftar transaksi diurutkan kronologis; saldo berjalan dihitung dari saldo awal dan mutasi posted.
- **Catatan:** tampilan nilai persediaan bergantung pada metode penilaian yang belum dikonfirmasi. Jika metode belum diputuskan, jangan mengklaim saldo nilai sebagai nilai akuntansi resmi.

### UC-11 — Menyimpan dan melanjutkan draft

- **Tujuan:** pengguna dapat menghentikan pekerjaan dan melanjutkannya tanpa mengisi ulang data.
- **Perilaku:** formulir menyimpan perubahan sebagai draft secara otomatis setelah perubahan stabil; tampilkan status “Menyimpan”, “Tersimpan”, atau pesan gagal menyimpan; pengguna dapat membuka daftar draft dan melanjutkan.
- **Persistensi:** draft tersimpan di database dan terkait dengan pengguna.
- **Aturan:** draft belum memengaruhi stok, belum masuk tagihan, dan belum menghasilkan dokumen final sampai diposting/diterbitkan.
- **Kriteria penerimaan:** setelah browser ditutup atau pengguna logout, draft tetap tersedia setelah login kembali; data terakhir yang berhasil disimpan dapat dipulihkan.

### UC-12 — Membuat rekap tagihan

- **Tujuan:** mengumpulkan transaksi billable yang belum pernah ditagihkan ke dalam tagihan untuk penerima dan periode tertentu.
- **Input:** cabang/kantor, unit bila relevan, rentang tanggal/periode, daftar bon/item yang akan ditagihkan.
- **Alur:** sistem menampilkan kandidat; bendahara meninjau; sistem mengelompokkan detail; bendahara membuat draft invoice; sistem menghitung total.
- **Aturan:** transaksi yang sudah ditagihkan tidak boleh dipilih lagi secara normal. Koreksi harus melalui mekanisme pembatalan/credit note atau proses yang dikonfirmasi stakeholder.
- **Kriteria penerimaan:** invoice hanya berisi transaksi billable yang memenuhi filter; tidak ada item duplikat; total dihitung dari snapshot nilai transaksi.

### UC-13 — Menerbitkan nota tagihan

- **Tujuan:** menghasilkan nota tagihan formal untuk kantor/cabang/unit penerima.
- **Data minimum:** nomor tagihan, tanggal, penerima, periode, keterangan, item, jumlah, satuan, harga penagihan, subtotal, harga koperasi, subtotal koperasi, fee KOP jika berlaku, total, dan identitas koperasi.
- **Alur:** bendahara membuka draft invoice; meninjau pratinjau; menerbitkan; sistem mengunci nilai dan membuat PDF.
- **Aturan:** dokumen issued bersifat snapshot. Perubahan setelah diterbitkan harus dilakukan melalui pembatalan/koreksi yang memiliki jejak, bukan mengedit diam-diam.
- **Kriteria penerimaan:** PDF sesuai data invoice; nomor tidak duplikat; total sama dengan layar pratinjau.

### UC-14 — Membuat surat pengantar tagihan

- **Tujuan:** menghasilkan surat pengantar yang menyertai tagihan.
- **Field yang terlihat pada contoh:** nomor surat, tanggal dan tempat, kepada, perihal, lampiran, paragraf pengantar, nominal tagihan, periode, tujuan pembukuan/pembayaran, informasi tindak lanjut bukti nota kredit, penutup, nama/jabatan penandatangan.
- **Konfigurasi:** identitas koperasi, alamat, rekening tujuan, nama pejabat, dan jabatan disimpan sebagai konfigurasi. Data rekening tidak boleh ditanam di source code atau ditampilkan dalam contoh publik.
- **Kriteria penerimaan:** surat dapat dibuat dari invoice tertentu, nilai dan periode otomatis sesuai invoice, serta dapat diunduh PDF.

### UC-15 — Mencatat pembayaran

- **Tujuan:** mencatat bahwa tagihan telah dibayar/dibukukan dan menyimpan bukti terkait.
- **Data:** invoice, tanggal pembayaran/pembukuan, nominal, metode/referensi, nomor nota kredit bila tersedia, file bukti, keterangan.
- **Status yang disarankan:** unpaid, partially_paid, paid, overdue (overdue dapat dihitung dari due date jika due date digunakan), cancelled.
- **TBD:** apakah pembayaran parsial diperbolehkan; apakah satu pembayaran dapat melunasi beberapa invoice; apakah nota kredit selalu tersedia.
- **Kriteria penerimaan:** total pembayaran tidak boleh mengubah nilai invoice asli; sisa tagihan dihitung dari total invoice dikurangi pembayaran yang tercatat; bukti tersimpan secara aman.

---

# 7. Kebutuhan Fungsional

Prioritas: **Must** = wajib untuk MVP; **Should** = penting tetapi bisa setelah alur utama; **Could** = pengembangan tambahan.

## 7.1 Autentikasi dan dashboard

| ID | Prioritas | Kebutuhan | Kriteria penerimaan |
|---|---|---|---|
| FR-AUTH-01 | Must | Pengguna dapat login dengan kredensial valid. | Login berhasil dan diarahkan ke dashboard. |
| FR-AUTH-02 | Must | Pengguna dapat logout. | Sesi berakhir dan halaman privat tidak dapat dibuka tanpa login. |
| FR-AUTH-03 | Must | Sistem melindungi halaman operasional dengan autentikasi. | Request tanpa sesi valid diarahkan ke login/ditolak. |
| FR-DASH-01 | Must | Dashboard menampilkan ringkasan stok dan aktivitas. | Menampilkan jumlah produk aktif, stok menipis (jika batas minimum diatur), transaksi terbaru, draft, dan ringkasan tagihan. |
| FR-DASH-02 | Should | Dashboard menampilkan ringkasan nilai tagihan dan pembayaran berdasarkan periode. | Nilai dapat difilter berdasarkan periode. |

## 7.2 Master data

| ID | Prioritas | Kebutuhan | Kriteria penerimaan |
|---|---|---|---|
| FR-MST-01 | Must | CRUD kategori produk. | Kategori dapat dibuat, dilihat, diperbarui, dan dinonaktifkan. |
| FR-MST-02 | Must | CRUD produk/barang. | Produk memiliki nama, kode opsional, kategori, satuan dasar, status aktif, dan catatan. |
| FR-MST-03 | Must | CRUD satuan. | Mendukung satuan seperti galon, pcs, box, rim, dos, bh, pak, dan satuan lain yang dibutuhkan. |
| FR-MST-04 | Must | CRUD cabang/kantor penerima. | Cabang/kantor dapat ditambah tanpa perubahan kode. |
| FR-MST-05 | Must | CRUD unit/bagian penerima. | Contoh FRONTLINER, PMC 1, PMC 2 dapat disimpan sebagai master data. |
| FR-MST-06 | Should | Mendukung master item layanan non-inventori. | Item seperti fotocopy dapat dicatat tanpa membuat mutasi stok. |
| FR-MST-07 | Must | Master yang sudah dipakai transaksi tidak dihapus permanen. | Sistem menolak hard delete atau menonaktifkan master tersebut. |

## 7.3 Persediaan

| ID | Prioritas | Kebutuhan | Kriteria penerimaan |
|---|---|---|---|
| FR-INV-01 | Must | Mencatat saldo awal. | Saldo awal menjadi mutasi awal yang dapat ditelusuri. |
| FR-INV-02 | Must | Mencatat penerimaan/pembelian barang. | Kuantitas masuk menambah saldo setelah transaksi diposting. |
| FR-INV-03 | Must | Mencatat barang keluar dengan alasan. | Kuantitas keluar mengurangi saldo setelah transaksi diposting. |
| FR-INV-04 | Must | Menampilkan saldo stok aktual. | Saldo sama dengan saldo awal + mutasi masuk - mutasi keluar. |
| FR-INV-05 | Must | Menampilkan kartu persediaan per produk. | Riwayat terurut kronologis dan saldo berjalan benar. |
| FR-INV-06 | Must | Mencegah stok negatif secara default. | Transaksi keluar yang melebihi stok ditolak dengan pesan yang jelas. Pengecualian hanya dibuat jika stakeholder menyetujui kebijakan khusus. |
| FR-INV-07 | Must | Menyimpan harga satuan per penerimaan. | Perubahan harga berikutnya tidak mengubah histori transaksi. |
| FR-INV-08 | Must | Mencatat penyesuaian stok dengan alasan. | Penyesuaian menghasilkan mutasi yang dapat ditelusuri; tidak mengedit saldo secara langsung. |
| FR-INV-09 | Must | Mendukung jenis pergerakan yang dapat dikonfigurasi. | Arah masuk/keluar disimpan terpisah dari nama/alasan transaksi. |
| FR-INV-10 | Should | Menyimpan lampiran bukti pembelian/pengeluaran. | File tervalidasi dan dapat diakses oleh pengguna berwenang. |

## 7.4 Bon, penjualan, dan layanan

| ID | Prioritas | Kebutuhan | Kriteria penerimaan |
|---|---|---|---|
| FR-BON-01 | Must | Membuat bon/transaksi dengan tanggal dan penerima. | Header menyimpan cabang/kantor, unit, tanggal, nomor referensi bila ada, dan keterangan. |
| FR-BON-02 | Must | Menambah banyak detail item dalam satu bon. | Setiap detail menyimpan item, kuantitas, satuan, harga snapshot, dan subtotal. |
| FR-BON-03 | Must | Membedakan barang inventori dan layanan. | Barang inventori dapat membuat mutasi stok; layanan tidak. |
| FR-BON-04 | Must | Membedakan alasan barang keluar dan status billable. | Item non-billable tidak muncul dalam kandidat invoice. |
| FR-BON-05 | Must | Menyimpan harga koperasi dan harga penagihan pada detail. | Nilai tersimpan sebagai snapshot per transaksi. |
| FR-BON-06 | Must | Menghitung subtotal per item dan total bon. | Hasil perhitungan dapat direproduksi dari kuantitas dan harga snapshot. |
| FR-BON-07 | Must | Mendukung draft dan posting transaksi. | Draft tidak mengubah stok dan tidak dapat ditagihkan. |
| FR-BON-08 | Should | Mendukung lampiran bukti bon. | Lampiran dapat diunggah, dilihat, dan diunduh. |

## 7.5 Draft dan histori

| ID | Prioritas | Kebutuhan | Kriteria penerimaan |
|---|---|---|---|
| FR-DRF-01 | Must | Sistem menyimpan draft secara otomatis. | Perubahan formulir tersimpan setelah mekanisme autosave yang ditentukan. |
| FR-DRF-02 | Must | Pengguna dapat melihat daftar draft. | Daftar menampilkan tipe, judul/referensi, waktu pembaruan, dan status. |
| FR-DRF-03 | Must | Pengguna dapat melanjutkan draft. | Form kembali dengan data terakhir yang berhasil disimpan. |
| FR-DRF-04 | Must | Status penyimpanan terlihat. | UI menampilkan menyimpan/tersimpan/gagal. |
| FR-DRF-05 | Must | Draft tidak memengaruhi stok/tagihan. | Tidak ada stock movement atau invoice item yang dibuat sebelum posting/issue. |
| FR-DRF-06 | Should | Draft dapat dibuang dengan konfirmasi. | Penghapusan draft tidak menghapus transaksi posted atau histori. |
| FR-HIS-01 | Should | Sistem menyimpan jejak perubahan transaksi penting. | Menyimpan pengguna, waktu, aksi, dan ringkasan nilai sebelum/sesudah bila relevan. |

## 7.6 Penagihan dan fee KOP

| ID | Prioritas | Kebutuhan | Kriteria penerimaan |
|---|---|---|---|
| FR-INVCE-01 | Must | Membuat draft invoice berdasarkan periode dan penerima. | Sistem menampilkan hanya item billable yang belum ditagihkan. |
| FR-INVCE-02 | Must | Mengelompokkan rincian berdasarkan cabang/kantor dan aturan pengelompokan yang disepakati. | Penerima dan periode invoice terlihat jelas. |
| FR-INVCE-03 | Must | Menampilkan kolom harga penagihan dan harga koperasi. | Masing-masing nilai dan subtotal dapat dibedakan. |
| FR-INVCE-04 | Must | Menghitung fee KOP. | Fee per item dan total dihitung berdasarkan formula yang disetujui. |
| FR-INVCE-05 | Must | Mencegah item ditagihkan lebih dari sekali. | Item yang sudah masuk invoice issued tidak dapat dipilih lagi. |
| FR-INVCE-06 | Must | Menerbitkan invoice dan nomor tagihan. | Nomor unik dan status berubah menjadi issued. |
| FR-INVCE-07 | Must | Membatalkan invoice dengan alasan dan jejak. | Item kembali tersedia atau dikoreksi melalui mekanisme yang disetujui; tidak ada penghapusan diam-diam. |
| FR-INVCE-08 | Should | Menggabungkan beberapa bon dalam satu invoice. | Hanya jika stakeholder mengonfirmasi pengelompokan tersebut. |
| FR-INVCE-09 | Should | Menangani transaksi layanan seperti fotocopy. | Item layanan dapat ditagihkan tanpa mutasi stok. |

## 7.7 Pembayaran

| ID | Prioritas | Kebutuhan | Kriteria penerimaan |
|---|---|---|---|
| FR-PAY-01 | Should | Mencatat pembayaran/tagihan dibukukan. | Menyimpan tanggal, nominal, referensi, dan invoice terkait. |
| FR-PAY-02 | Should | Mengunggah bukti nota kredit/pembukuan. | File tersimpan privat dan terhubung ke pembayaran. |
| FR-PAY-03 | Should | Menampilkan status pembayaran invoice. | Status dihitung dari total tagihan dan pembayaran yang tercatat. |
| FR-PAY-04 | Should | Menyimpan riwayat pembayaran. | Setiap pembayaran memiliki record sendiri dan tidak menimpa pembayaran sebelumnya. |

## 7.8 Dokumen dan laporan

| ID | Prioritas | Kebutuhan | Kriteria penerimaan |
|---|---|---|---|
| FR-DOC-01 | Must | Menghasilkan kartu persediaan PDF. | Struktur kolom setara dengan kartu persediaan manual sejauh data tersedia. |
| FR-DOC-02 | Must | Menghasilkan rekap stok dan mutasi PDF. | Filter produk dan periode diterapkan dengan benar. |
| FR-DOC-03 | Must | Menghasilkan nota tagihan PDF. | Memuat penerima, periode, detail, dua kelompok harga, fee KOP, dan total bila berlaku. |
| FR-DOC-04 | Must | Menghasilkan surat pengantar PDF. | Memuat nomor, tanggal, penerima, perihal, lampiran, nominal, periode, dan penutup. |
| FR-DOC-05 | Must | Menyediakan pratinjau dokumen sebelum diterbitkan/diunduh. | Nilai dan layout dapat diperiksa sebelum final. |
| FR-DOC-06 | Must | Menyimpan metadata dokumen yang dibuat. | Menyimpan tipe, nomor, waktu, sumber data, dan lokasi file/referensi. |
| FR-DOC-07 | Could | Menghasilkan DOCX. | Dilakukan setelah PDF stabil dan format dokumen disepakati. |
| FR-REP-01 | Must | Menampilkan rekap per periode. | Pengguna dapat memilih rentang tanggal/bulan. |
| FR-REP-02 | Must | Menampilkan rekap per produk/unit/cabang. | Filter hanya menggunakan dimensi yang relevan dengan sumber data. |
| FR-REP-03 | Should | Menampilkan ringkasan fee KOP. | Total dihitung dari detail invoice yang diterbitkan. |
| FR-REP-04 | Should | Menampilkan tagihan belum dibayar/sudah dibayar. | Data bersumber dari invoice dan pembayaran. |

---

# 8. Aturan Bisnis

Aturan pada bagian ini memiliki status:
- **Confirmed from evidence:** terlihat langsung pada dokumen atau disampaikan sebagai kebutuhan.
- **Proposed default:** rekomendasi desain yang harus divalidasi sebelum dianggap kebijakan operasional.
- **TBD:** belum cukup informasi; AI agent tidak boleh menetapkan sendiri.

## 8.1 Mutasi stok

**BR-INV-01 — Saldo stok berjalan (Proposed default)**

`saldo_akhir = saldo_awal + total_barang_masuk - total_barang_keluar`

Hanya transaksi berstatus posted yang dihitung.

**BR-INV-02 — Arah stok terpisah dari alasan (Confirmed by evidence pattern)**

Arah mutasi (`IN` atau `OUT`) harus disimpan terpisah dari jenis/alasan transaksi seperti pembelian, terjual, UMC, pemberian, pemakaian internal, atau koreksi. Jangan hardcode asumsi bahwa satu label selalu berarti IN atau OUT.

**BR-INV-03 — Draft tidak mengubah stok (Proposed default)**

Draft tidak membuat mutasi stok. Mutasi dibuat saat transaksi diposting.

**BR-INV-04 — Stok negatif (Proposed default)**

Sistem menolak posting barang keluar yang membuat saldo negatif. Pengecualian memerlukan keputusan stakeholder.

**BR-INV-05 — Koreksi stok (Proposed default)**

Koreksi tidak mengubah record mutasi lama. Buat transaksi koreksi baru dengan alasan dan referensi.

**BR-INV-06 — Satuan produk**

Setiap produk memiliki satu satuan dasar. Konversi otomatis antar-satuan (misalnya dus ke pcs) tidak termasuk MVP kecuali stakeholder memberikan aturan konversi yang jelas.

## 8.2 Harga dan nilai

**BR-PRICE-01 — Snapshot harga (Proposed default)**

Setiap detail transaksi menyimpan harga yang berlaku saat transaksi dibuat/diposting. Perubahan harga master tidak mengubah transaksi historis.

**BR-PRICE-02 — Harga pembelian/pokok berbeda konteks dengan harga tagihan**

Harga pembelian pada kartu persediaan, Harga Koperasi pada nota, dan harga penagihan BNI harus disimpan sebagai field/konsep yang berbeda sampai stakeholder mengonfirmasi hubungan resminya.

**BR-PRICE-03 — Perhitungan subtotal**

`subtotal = kuantitas × harga_satuan_snapshot`

Gunakan tipe numerik desimal/integer rupiah yang aman, bukan floating point untuk nominal uang.

**BR-PRICE-04 — Fee KOP**

Formula yang terlihat pada contoh nota:

`fee_kop = total_harga_penagihan - total_harga_koperasi`

Contoh agregat dari sampel dokumen:

| Contoh | Total penagihan | Harga koperasi | Fee KOP |
|---|---:|---:|---:|
| Nota minuman/air mineral | Rp2.062.500 | Rp1.735.760 | Rp326.740 |
| Nota ATK | Rp4.817.550 | Rp3.632.000 | Rp1.185.550 |
| Nota ATK | Rp7.532.375 | Rp6.538.000 | Rp994.375 |
| Nota ATK Trenggalek | Rp647.475 | Rp556.000 | Rp91.475 |
| Nota ATK | Rp2.194.840 | Rp1.905.750 | Rp289.090 |
| Nota ATK Ngunut | Rp1.420.000 | Rp1.224.750 | Rp195.250 |

**Catatan penting:** fee KOP pada contoh adalah selisih dua nilai pada nota. Jangan menyebutnya laba bersih atau margin bersih sebelum struktur biaya dan definisi akuntansinya dikonfirmasi.

**BR-PRICE-05 — Nilai jasa**

Layanan seperti fotocopy dapat dicatat sebagai item non-inventori. Contoh surat menunjukkan tagihan Rp1.021.500, tetapi tidak menyediakan rincian harga koperasi/fee yang cukup. Jangan memaksakan rumus fee untuk layanan sebelum dikonfirmasi.

**BR-PRICE-06 — Metode penilaian persediaan (TBD)**

Metode FIFO, average, atau metode lain belum ditetapkan. Jangan membuat laporan nilai persediaan akuntansi yang mengklaim resmi sebelum metode disepakati. Untuk MVP, kartu stok dapat menampilkan kuantitas dan harga/mutasi yang benar-benar tercatat. Jika saldo nilai diperlukan, minta keputusan stakeholder.

## 8.3 Penagihan

**BR-BILL-01 — Hanya item billable**

Hanya baris bon/transaksi yang ditandai dapat ditagihkan yang dapat dimasukkan ke invoice.

**BR-BILL-02 — Tidak boleh ditagihkan dua kali**

Satu detail transaksi tidak boleh menjadi sumber dua invoice issued, kecuali setelah invoice pertama dibatalkan/dikoreksi melalui proses yang tercatat.

**BR-BILL-03 — Pengelompokan invoice (TBD)**

Pengelompokan per cabang, unit, bulan, atau kombinasi harus dikonfirmasi. Desain data harus mendukung pemilihan penerima dan rentang tanggal tanpa mengasumsikan satu aturan tunggal.

**BR-BILL-04 — Dokumen issued tidak diedit diam-diam (Proposed default)**

Setelah invoice diterbitkan, nilai dan detailnya menjadi snapshot. Koreksi melalui pembatalan/nota koreksi atau revisi baru dengan referensi ke dokumen awal.

**BR-BILL-05 — Nomor dokumen unik**

Nomor invoice dan surat pengantar harus unik sesuai pola penomoran yang disepakati. Format nomor belum ditetapkan.

## 8.4 Pembayaran

**BR-PAY-01 — Sisa tagihan**

` sisa_tagihan = total_invoice - total_pembayaran_tercatat `

Status paid jika sisa = 0, unpaid jika belum ada pembayaran, partially_paid jika pembayaran lebih kecil dari total. Status overdue hanya dapat dihitung jika tanggal jatuh tempo tersedia.

**BR-PAY-02 — Pembayaran parsial (TBD)**

Dukungan pembayaran parsial direkomendasikan secara teknis, tetapi harus dikonfirmasi ke stakeholder. Jangan memaksa proses pembayaran parsial jika praktik aktual tidak menggunakannya.

**BR-PAY-03 — Bukti pembayaran**

Bukti nota kredit/pembukuan disimpan sebagai lampiran privat dan dikaitkan dengan pembayaran atau invoice.

## 8.5 Draft dan histori

**BR-DRF-01 — Draft bertahan setelah sesi berakhir**

Draft harus tersimpan di database dan dapat dibuka kembali setelah logout/masuk kembali.

**BR-DRF-02 — Draft tidak sama dengan transaksi posted**

Draft belum memengaruhi stok, belum ditagihkan, dan belum dianggap dokumen final.

**BR-DRF-03 — Status autosave**

UI harus memberi informasi apakah perubahan berhasil tersimpan. Jika gagal, pengguna diberi tahu dan data yang belum tersimpan tidak boleh dianggap aman.

---

# 9. Struktur Data dan Rekomendasi Entitas

Bagian ini adalah rancangan konseptual, bukan skema final. AI agent wajib memeriksa konsistensi relasi dan mengusulkan ERD sebelum membuat migration.

## 9.1 Entitas master

| Entitas | Atribut penting yang disarankan | Catatan |
|---|---|---|
| users | id, name, email/username, password, timestamps | Satu jenis role bendahara pada MVP. |
| product_categories | id, name, description, is_active | Kategori produk. |
| units | id, name, abbreviation, is_active | Satuan fleksibel seperti galon, pcs, box, rim, dos, bh, pak. |
| products | id, code, name, category_id, base_unit_id, is_inventory_item, is_active, minimum_stock (nullable) | Harga default opsional; harga historis ada di transaksi. |
| bni_branches | id, name, address, is_active | Cabang/kantor penerima yang dapat ditagihkan. |
| bni_units | id, bni_branch_id, name, is_active | Bagian/unit seperti FRONTLINER, PMC 1, PMC 2. |
| service_items | id, code, name, default_unit_id, is_active | Item layanan non-inventori seperti fotocopy. Bisa disatukan dengan products menggunakan item_type bila desain lebih sederhana. |

## 9.2 Entitas persediaan

| Entitas | Atribut penting yang disarankan | Catatan |
|---|---|---|
| stock_transactions | id, document_no, transaction_type, direction, transaction_date, status, description, source_type, source_id, created_by, posted_at | Header transaksi stok. Jangan mencampur direction dengan reason. |
| stock_transaction_items | id, stock_transaction_id, product_id, quantity, unit_id, unit_cost_snapshot, note | Detail kuantitas dan biaya saat transaksi. |
| stock_movements | id, product_id, stock_transaction_item_id, transaction_date, direction, quantity, balance_after (optional), reference | Ledger mutasi yang menjadi dasar kartu stok. Perlu satu sumber kebenaran untuk saldo. |

**Rekomendasi:** gunakan ledger mutasi sebagai sumber kebenaran saldo. Jika saldo disimpan dalam kolom cache di products untuk performa, pembaruan cache harus atomik dan selalu dapat direkonsiliasi terhadap ledger.

## 9.3 Entitas bon/penjualan/pemakaian

| Entitas | Atribut penting yang disarankan | Catatan |
|---|---|---|
| bons | id, bon_number, transaction_date, bni_branch_id, bni_unit_id, status, description, billable_default (optional), created_by, posted_at | Dokumen sumber transaksi/pemakaian. |
| bon_items | id, bon_id, item_type, product_id (nullable), service_item_id (nullable), description_snapshot, quantity, unit_id, cooperative_unit_price, bni_unit_price, cooperative_subtotal, bni_subtotal, fee_kop, is_billable, stock_movement_id (nullable) | Dapat berisi barang atau layanan. Simpan snapshot. |

Alternatif desain: gunakan satu tabel `catalog_items` untuk barang dan jasa dengan discriminator `item_type`. Pilih desain yang paling konsisten; jangan menduplikasi logika item tanpa alasan.

## 9.4 Entitas penagihan

| Entitas | Atribut penting yang disarankan | Catatan |
|---|---|---|
| invoices | id, invoice_number, bni_branch_id, bni_unit_id (nullable), period_start, period_end, issue_date, status, total_bni, total_cooperative, total_fee_kop, notes, created_by, issued_at | Satu tagihan untuk penerima/periode sesuai keputusan stakeholder. |
| invoice_items | id, invoice_id, bon_item_id, description_snapshot, quantity, unit_id, bni_unit_price, bni_subtotal, cooperative_unit_price, cooperative_subtotal, fee_kop | Menjaga snapshot dokumen yang diterbitkan. `bon_item_id` perlu unique sesuai aturan anti-duplikasi. |
| invoice_letters | id, invoice_id, letter_number, letter_date, subject, attachment_count, recipient_snapshot, body_snapshot, signatory_name, signatory_title | Surat pengantar yang terkait invoice. |

## 9.5 Entitas pembayaran dan dokumen

| Entitas | Atribut penting yang disarankan | Catatan |
|---|---|---|
| payments | id, invoice_id, payment_date, amount, reference_number, notes, recorded_by | Pembayaran terkait tagihan. Pembayaran parsial perlu konfirmasi. |
| payment_attachments | id, payment_id, file_path, original_name, mime_type, file_size | Simpan file privat, bukan public URL tanpa kontrol. |
| generated_documents | id, document_type, source_type, source_id, document_number, file_path, generated_at, generated_by, version | Metadata dokumen. File dapat digenerate ulang sesuai kebijakan, tetapi dokumen issued sebaiknya mempertahankan versi final. |
| audit_logs | id, user_id, entity_type, entity_id, action, before_data (JSON nullable), after_data (JSON nullable), created_at | Jejak perubahan penting; hindari menyimpan password atau data rahasia. |
| drafts | id, user_id, draft_type, title, payload (JSON) atau relasi draft khusus, updated_at | Gunakan bila draft tidak dapat direpresentasikan langsung oleh status draft pada entitas bisnis. Hindari menyimpan dua sumber data yang bertentangan. |

## 9.6 Relasi utama

- `product_categories` 1 — N `products`.
- `units` 1 — N `products` sebagai satuan dasar.
- `products` 1 — N `stock_transaction_items`.
- `stock_transactions` 1 — N `stock_transaction_items`.
- `stock_transaction_items` 1 — 0..1 `stock_movements` setelah posting, atau 1 — N jika metode mutasi membutuhkan split.
- `bni_branches` 1 — N `bni_units`.
- `bni_branches` 1 — N `bons`.
- `bni_units` 1 — N `bons`.
- `bons` 1 — N `bon_items`.
- `bon_items` 1 — 0..1 `invoice_items` dalam MVP untuk mencegah penagihan ganda.
- `invoices` 1 — N `invoice_items`.
- `invoices` 1 — N `payments` jika pembayaran parsial/multi-bukti disetujui; bila tidak, batasi satu pembayaran aktif per invoice.
- `payments` 1 — N `payment_attachments`.
- `invoices` 1 — 0..N `invoice_letters` sesuai kebutuhan surat.

## 9.7 Prinsip integritas data

1. Gunakan foreign key dan constraint database untuk relasi penting.
2. Gunakan `DECIMAL` atau integer rupiah untuk uang; hindari floating point.
3. Kuantitas harus mendukung pecahan hanya jika produk membutuhkan; jika seluruh satuan integer, validasi integer.
4. Simpan `created_at`, `updated_at`, dan `created_by` pada transaksi utama.
5. Simpan snapshot nama item, satuan, dan harga pada detail dokumen yang diterbitkan.
6. Gunakan transaksi database untuk posting bon yang sekaligus mengurangi stok.
7. Gunakan locking/validasi transaksi untuk mencegah dua proses mengeluarkan stok yang sama secara bersamaan, meskipun pengguna MVP satu orang.
8. Jangan menghapus transaksi posted yang sudah menjadi sumber dokumen; gunakan pembatalan atau reversal.
9. Pastikan nomor dokumen unik melalui unique constraint.
10. Tentukan kebijakan soft delete hanya untuk master data; transaksi historis tidak boleh hilang dari laporan.

---

# 10. Spesifikasi UI/UX

## 10.1 Prinsip desain

- Antarmuka berbahasa Indonesia.
- Desktop-first karena pekerjaan memasukkan tabel dan membuat dokumen kemungkinan lebih nyaman menggunakan laptop/PC.
- Tetap responsif pada tablet dan ponsel untuk melihat data, draft, dan ringkasan.
- Navigasi konsisten dan tidak terlalu banyak menu.
- Form transaksi mendukung banyak baris item.
- Gunakan format mata uang Rupiah (`Rp 1.000.000`) dan tanggal Indonesia.
- Berikan status yang jelas: Draft, Diposting, Ditagihkan, Lunas, Sebagian Dibayar, Dibatalkan.
- Jangan mengandalkan warna saja untuk membedakan status; sertakan label teks.

## 10.2 Navigasi yang disarankan

1. Dashboard
2. Master Data
   - Produk
   - Kategori
   - Satuan
   - Cabang/Kantor
   - Unit/Bagian
   - Item Layanan
3. Persediaan
   - Ringkasan Stok
   - Barang Masuk
   - Barang Keluar
   - Kartu Persediaan
   - Penyesuaian Stok
4. Bon & Penjualan
   - Daftar Bon
   - Buat Bon
   - Draft
5. Penagihan
   - Kandidat Tagihan
   - Daftar Tagihan
   - Buat Tagihan
   - Surat Pengantar
6. Pembayaran
   - Daftar Pembayaran
   - Bukti Pembayaran
7. Laporan
   - Kartu Persediaan
   - Rekap Mutasi
   - Rekap Penjualan/Bon
   - Rekap Tagihan dan Fee KOP
   - Rekap Pembayaran
8. Pengaturan
   - Identitas Koperasi
   - Template Dokumen
   - Pengaturan Nomor Dokumen

## 10.3 Halaman utama

### Dashboard

Tampilkan:
- Jumlah produk aktif.
- Ringkasan stok menipis jika minimum stock diatur.
- Jumlah transaksi masuk/keluar pada periode berjalan.
- Total bon billable yang belum ditagihkan.
- Total invoice draft/issued.
- Tagihan belum dibayar dan sudah dibayar.
- Draft terakhir yang dapat dilanjutkan.
- Aktivitas terbaru.

Hindari menyebut fee KOP sebagai laba bersih.

### Daftar produk

Kolom: kode, nama produk, kategori, satuan dasar, saldo stok, status aktif, aksi.
Filter: nama/kode, kategori, status stok.
Aksi: detail, edit, nonaktifkan, lihat kartu persediaan.

### Form barang masuk/keluar

Gunakan header transaksi dan tabel detail. Validasi kuantitas, tanggal, produk, satuan, alasan, dan keterangan. Tampilkan saldo sebelum posting serta estimasi saldo sesudah posting.

### Form bon

Header: tanggal, cabang/kantor, unit/bagian, nomor referensi, keterangan.
Detail: tipe item, produk/layanan, deskripsi, kuantitas, satuan, harga koperasi, harga penagihan, billable/non-billable, subtotal, fee KOP.

### Kandidat tagihan

Tampilkan transaksi yang billable dan belum ditagihkan. Filter berdasarkan cabang/kantor, unit, dan periode. Pengguna dapat memilih detail yang akan dimasukkan. Tampilkan peringatan jika terdapat transaksi di luar periode atau penerima berbeda.

### Pratinjau dokumen

Sebelum diterbitkan, tampilkan layout nota/surat dan ringkasan total. Pengguna harus dapat kembali untuk memperbaiki draft. Setelah diterbitkan, dokumen dikunci sesuai aturan koreksi.

### Draft

Daftar draft harus memiliki tipe pekerjaan, judul/referensi, penerima jika ada, terakhir diperbarui, dan tombol lanjutkan/buang. Form yang autosave menampilkan indikator status penyimpanan.

---

# 11. Spesifikasi Dokumen PDF

## 11.1 Kartu persediaan

Mengikuti struktur kartu manual sejauh data tersedia:

- Nama barang.
- Jenis/satuan.
- Periode.
- Nomor urut.
- Tanggal.
- Uraian.
- Jumlah barang masuk.
- Jumlah barang keluar.
- Sisa barang.
- Harga satuan.
- Jumlah harga masuk.
- Jumlah harga keluar.
- Saldo nilai (hanya bila metode penilaian disetujui).
- Keterangan.

## 11.2 Nota tagihan

Struktur minimum berdasarkan contoh:

- Identitas koperasi.
- Nomor dan tanggal nota.
- Penerima/cabang/unit.
- Periode tagihan.
- Keterangan.
- Tabel detail: nomor, jenis barang/jasa, jumlah, satuan.
- Kelompok nilai “Harga” atau harga penagihan: satuan dan jumlah.
- Kelompok nilai “Harga Koperasi”: satuan dan jumlah.
- Fee KOP.
- Total penagihan.
- Total harga koperasi.
- Total fee KOP.
- Penanda file/arsip jika dibutuhkan.

Jangan mengubah istilah kolom stakeholder tanpa persetujuan. Label final dapat disesuaikan setelah template divalidasi.

## 11.3 Surat pengantar tagihan

Field yang perlu dikonfigurasi:
- Tempat dan tanggal surat.
- Nomor surat.
- Kepada/penerima.
- Perihal.
- Lampiran.
- Periode tagihan.
- Nominal tagihan dalam angka dan terbilang.
- Keterangan tujuan pembayaran/pembukuan.
- Permintaan pengiriman bukti pembukuan/nota kredit bila sesuai proses.
- Penutup.
- Nama dan jabatan penandatangan.
- Area tanda tangan dan cap manual.

Nomor rekening, nama penandatangan, alamat, dan data identitas koperasi harus menjadi konfigurasi privat. Jangan menyalin nomor rekening atau tanda tangan dari foto ke repository, fixture, atau contoh publik.

## 11.4 Persyaratan PDF

- Ukuran kertas dan orientasi mengikuti jenis dokumen; nota tabel lebar dapat menggunakan landscape.
- Tabel tidak terpotong antarhalaman; header tabel diulang pada halaman berikutnya.
- Nominal menggunakan format Rupiah.
- Total diletakkan jelas dan mudah diverifikasi.
- Dokumen memiliki nomor dan periode.
- PDF harus dapat dibuka di browser dan diunduh.
- Nama file mengandung jenis dokumen dan nomor/tanggal, tanpa karakter ilegal.
- Simpan metadata dokumen dan referensi sumber data.
- Jangan membuat tanda tangan digital palsu. Sediakan blok tanda tangan untuk proses manual.

---

# 12. Kebutuhan Nonfungsional

| ID | Area | Persyaratan |
|---|---|---|
| NFR-SEC-01 | Autentikasi | Seluruh halaman data privat membutuhkan login. |
| NFR-SEC-02 | Password | Password di-hash menggunakan mekanisme framework; jangan menyimpan plaintext. |
| NFR-SEC-03 | Validasi | Validasi dilakukan di server; validasi frontend hanya untuk kenyamanan. |
| NFR-SEC-04 | CSRF | Form yang mengubah data dilindungi CSRF. |
| NFR-SEC-05 | Upload | Batasi ukuran dan tipe file; simpan bukti dalam storage privat; gunakan nama file internal yang aman. |
| NFR-SEC-06 | Rahasia | Kredensial, APP_KEY, rekening, dan data sensitif tidak boleh di-commit ke Git. |
| NFR-SEC-07 | Audit | Perubahan status transaksi, koreksi, pembatalan, dan penerbitan invoice harus dapat ditelusuri. |
| NFR-DATA-01 | Konsistensi | Proses posting yang memengaruhi beberapa tabel dilakukan dalam database transaction. |
| NFR-DATA-02 | Integritas | Foreign key, unique constraint, dan validasi mencegah orphan/duplikasi. |
| NFR-DATA-03 | Historis | Transaksi yang sudah diterbitkan tidak berubah akibat perubahan master data. |
| NFR-DATA-04 | Backup | Sediakan prosedur backup database dan file dokumen/bukti. Jadwal final ditetapkan saat deployment. |
| NFR-UX-01 | Bahasa | Antarmuka menggunakan Bahasa Indonesia. |
| NFR-UX-02 | Responsif | Tampilan mendukung desktop, tablet, dan ponsel; pekerjaan tabel dioptimalkan untuk desktop. |
| NFR-UX-03 | Feedback | Semua aksi simpan, posting, unduh, gagal, dan batal memberikan feedback yang jelas. |
| NFR-UX-04 | Aksesibilitas | Label form jelas, navigasi keyboard dasar berfungsi, kontras teks memadai. |
| NFR-PERF-01 | Performa | Halaman daftar umum harus tetap responsif pada volume data awal koperasi; gunakan pagination dan filter server-side. Target angka final diuji pada deployment. |
| NFR-PERF-02 | Query | Hindari N+1 query dan hitung agregasi dengan query yang sesuai. |
| NFR-MAINT-01 | Kualitas kode | Ikuti konvensi Laravel, gunakan Form Request, Eloquent, service/action untuk logika transaksi kompleks bila diperlukan, dan automated test. |
| NFR-MAINT-02 | Modularitas | Pisahkan modul inventori, bon, invoice, pembayaran, dan dokumen tanpa membuat arsitektur berlebihan. |
| NFR-REL-01 | Pemulihan | Draft yang telah berhasil disimpan dapat dipulihkan setelah sesi berakhir. |

---

# 13. Rekomendasi Arsitektur Teknis

## 13.1 Stack yang direncanakan

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel (versi kompatibel dengan PHP environment) |
| Bahasa | PHP |
| Database | MySQL atau MariaDB |
| UI | Blade + Livewire |
| CSS | Tailwind CSS |
| Build assets | Vite + Node.js/NPM |
| PDF | Library Laravel/PHP yang kompatibel; agent harus mengecek versi dan kebutuhan layout sebelum memilih |
| Testing | PHPUnit atau Pest sesuai starter kit yang dipilih |
| Version control | Git dan GitHub |
| AI tooling | AI coding agent; Laravel Boost dapat digunakan sebagai konteks framework |

Jangan mengunci versi package atau menambahkan dependency sebelum memeriksa versi Laravel/PHP yang benar-benar digunakan.

## 13.2 Prinsip implementasi

- Gunakan pola MVC Laravel.
- Gunakan Eloquent untuk akses data.
- Gunakan Form Request untuk validasi input.
- Gunakan database transaction untuk posting transaksi stok, bon, dan invoice.
- Pisahkan perhitungan stok, fee, invoice, dan pembayaran ke service/action yang teruji bila logikanya melintasi beberapa model.
- Gunakan policy/authorization meskipun hanya ada satu role jika dibutuhkan untuk menjaga batas akses.
- Gunakan queue hanya jika proses dokumen atau volume data memerlukan; jangan menambah kompleksitas tanpa kebutuhan.
- Gunakan soft delete untuk master data yang sudah dipakai transaksi; jangan hard delete transaksi historis.
- Hindari menyimpan angka saldo yang dapat diedit langsung tanpa ledger.

## 13.3 Rekomendasi service/action

Contoh komponen logika yang dapat dibuat setelah desain disetujui:

- `PostStockTransaction` — memvalidasi dan mem-posting mutasi stok.
- `CalculateStockBalance` — menghitung saldo dari ledger.
- `PostBon` — mem-posting bon dan membuat mutasi stok untuk item inventori.
- `CalculateBonTotals` — menghitung subtotal dan fee berdasarkan snapshot harga.
- `CreateInvoiceFromBonItems` — memilih item billable yang belum ditagihkan dan mencegah duplikasi.
- `IssueInvoice` — mengunci invoice dan menetapkan nomor/tanggal terbit.
- `RecordPayment` — mencatat pembayaran dan memperbarui status tagihan.
- `GenerateInventoryCardPdf` — menghasilkan kartu persediaan.
- `GenerateInvoicePdf` — menghasilkan nota tagihan.
- `GenerateInvoiceLetterPdf` — menghasilkan surat pengantar.

Nama class adalah rekomendasi, bukan keharusan. Agent boleh menyederhanakan struktur jika tetap menjaga pemisahan tanggung jawab dan testability.

---

# 14. Acceptance Criteria MVP dan Skenario Uji

## 14.1 Master produk

**Given** bendahara login dan kategori/satuan tersedia.  
**When** bendahara menambah produk dengan nama, kategori, satuan, dan status aktif.  
**Then** produk tersimpan, muncul pada daftar, dan dapat dipilih pada transaksi.

## 14.2 Barang masuk

**Given** produk aktif tersedia.  
**When** bendahara mem-posting penerimaan 10 unit.  
**Then** ledger mencatat IN 10 dan saldo bertambah 10. Draft tidak boleh mengubah saldo.

## 14.3 Barang keluar

**Given** saldo produk 10 unit.  
**When** bendahara mem-posting pengeluaran 3 unit.  
**Then** ledger mencatat OUT 3 dan saldo menjadi 7.

**Given** saldo produk 2 unit.  
**When** bendahara mencoba mem-posting OUT 3 unit.  
**Then** sistem menolak transaksi secara default dan menjelaskan saldo tidak mencukupi.

## 14.4 Alasan pengeluaran terpisah dari arah stok

**Given** bendahara membuat transaksi dengan uraian “Pemberian”.  
**When** arah transaksi dipilih OUT.  
**Then** saldo berkurang. Sistem tidak mengasumsikan arah berdasarkan teks uraian.

## 14.5 Item layanan

**Given** item layanan “Fotocopy” tersedia.  
**When** bendahara mencatat layanan yang dapat ditagihkan.  
**Then** transaksi dapat menjadi kandidat invoice dan tidak membuat mutasi stok.

## 14.6 Fee KOP

**Given** total harga penagihan Rp2.062.500 dan total harga koperasi Rp1.735.760.  
**When** sistem menghitung fee.  
**Then** fee KOP = Rp326.740. Nilai ini tidak diberi label laba bersih.

## 14.7 Anti-duplikasi invoice

**Given** bon item telah dimasukkan ke invoice berstatus issued.  
**When** bendahara membuat invoice baru.  
**Then** item tersebut tidak muncul sebagai kandidat yang dapat dipilih kembali.

## 14.8 Draft berlanjut

**Given** bendahara telah mengisi draft bon dan sistem menampilkan status tersimpan.  
**When** pengguna logout/menutup browser lalu login kembali.  
**Then** draft tersedia dan dapat dilanjutkan dengan data terakhir yang berhasil disimpan.

## 14.9 PDF invoice

**Given** invoice draft berisi item dan nilai yang valid.  
**When** bendahara menerbitkan dan mengunduh PDF.  
**Then** PDF memuat penerima, periode, item, kuantitas, harga penagihan, harga koperasi, fee KOP, dan total sesuai data invoice.

## 14.10 Pembayaran

**Given** invoice issued dan pembayaran tercatat.  
**When** pengguna melihat detail invoice.  
**Then** sistem menampilkan total tagihan, total pembayaran, sisa tagihan, status, dan lampiran bukti bila ada.

---

# 15. Risiko, Dependensi, dan Keputusan TBD

## 15.1 Risiko produk/operasional

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Definisi UMC tidak jelas | Salah klasifikasi transaksi stok. | Minta stakeholder mendefinisikan UMC; sementara jadikan kode alasan yang dapat dikonfigurasi. |
| Hubungan bon dan invoice belum jelas | Desain data/rekap salah. | Validasi apakah bon per unit digabung per cabang/periode. |
| Harga koperasi dan harga pokok tidak sama | Fee/keuntungan salah ditafsirkan. | Pisahkan field harga dan minta definisi resmi. |
| Metode valuasi persediaan belum diputuskan | Nilai saldo persediaan tidak dapat dianggap resmi. | Tampilkan kuantitas dahulu atau putuskan metode dengan stakeholder. |
| Perubahan harga | Dokumen lama berubah jika memakai master terkini. | Simpan snapshot harga pada setiap transaksi. |
| Item tertagih ganda | Tagihan berlebih. | Unique constraint dan pemeriksaan item sumber. |
| Mutasi stok tidak sinkron dengan bon | Saldo tidak akurat. | Posting atomik dalam DB transaction dan test integrasi. |
| Dokumen salah format | Dokumen tidak dapat dipakai stakeholder. | Buat template berdasarkan contoh dan review cetak sebelum rilis. |
| Bukti/dokumen bocor | Risiko privasi/keuangan. | Storage privat, autentikasi, backup aman, sanitasi data demo. |

## 15.2 Pertanyaan prioritas untuk stakeholder

Pertanyaan berikut harus dijawab sebelum finalisasi ERD dan aturan bisnis:

1. Apa kepanjangan dan maksud UMC pada kartu persediaan? Apakah ada kategori lain selain pembelian, terjual, UMC, pemberian, dan pemakaian internal?
2. Apakah pencatatan bon dilakukan per unit/bagian (misalnya FRONTLINER, PMC 1, PMC 2), lalu seluruh bon per cabang digabung menjadi satu invoice bulanan?
3. Apakah satu nota tagihan dapat mencakup lebih dari satu unit? Apakah satu unit dapat mempunyai lebih dari satu bon dalam satu periode?
4. Apa definisi operasional “Harga”/harga BNI, “Harga Koperasi”, dan “Fee KOP”? Apakah harga koperasi sama dengan harga pembelian/pokok atau nilai lain?
5. Apakah fee KOP selalu dihitung sebagai selisih total harga penagihan dan harga koperasi untuk barang dan jasa?
6. Bagaimana menentukan harga satuan untuk kartu persediaan ketika ada beberapa pembelian dengan harga berbeda: FIFO, average, harga pembelian terakhir, atau pencatatan manual?
7. Apakah barang pemberian/pemakaian internal mengurangi stok tetapi tidak ditagihkan? Bagaimana pencatatan biayanya?
8. Apakah ada transaksi transfer barang antar-unit/gudang atau hanya satu lokasi persediaan?
9. Apakah satuan barang memerlukan konversi, misalnya dus ke pcs, atau satu produk selalu memakai satu satuan?
10. Bagaimana pola nomor bon, nomor tagihan, dan nomor surat pengantar?
11. Apakah invoice dapat dibayar sebagian? Apakah satu pembayaran dapat melunasi beberapa invoice?
12. Apa yang dimaksud bukti pembukuan/nota kredit dan pada tahap apa dokumen tersebut diterima?
13. Apakah tagihan layanan seperti fotocopy menggunakan template dan perhitungan yang sama dengan tagihan barang?
14. Apakah laporan wajib mencakup rentang tanggal khusus atau selalu periode bulanan kalender?
15. Apakah pengguna perlu mengunggah foto/scan nota pembelian, bon, atau bukti transaksi?
16. Siapa yang berwenang menerbitkan/membatalkan tagihan dan memperbaiki transaksi jika keliru? Pada MVP diasumsikan bendahara.

## 15.3 Keputusan yang dapat ditetapkan sementara

| Keputusan | Nilai sementara | Status |
|---|---|---|
| Pengguna utama | Bendahara | Berdasarkan hasil brainstorming |
| Role MVP | Satu jenis role | Berdasarkan hasil brainstorming |
| Modul awal | Inventori, bon/penjualan, penagihan, laporan | Rekomendasi dari bukti stakeholder |
| Simpan pinjam | Ditunda | Belum ada bukti proses yang memadai |
| Format dokumen utama | PDF | Kesepakatan arah awal |
| DOCX | Pengembangan berikutnya | Prioritas rendah |
| Draft | Disimpan otomatis dan dapat dilanjutkan | Kebutuhan stakeholder |
| Status draft vs posted | Draft tidak memengaruhi stok/tagihan | Rekomendasi teknis; validasi alur tetap diperlukan |
| Stok negatif | Ditolak secara default | Rekomendasi teknis; konfirmasi stakeholder |
| Fee KOP | Selisih harga penagihan dan harga koperasi | Sesuai pola contoh nota; definisi bisnis perlu konfirmasi |
| Metode valuasi stok | Belum diputuskan | TBD |
| Pembayaran parsial | Belum diputuskan | TBD |

---

# 16. Roadmap Implementasi

## Milestone 0 — Klarifikasi dan desain

Deliverables:
- Konfirmasi pertanyaan stakeholder prioritas.
- Diagram proses bisnis final.
- Daftar kebutuhan fungsional/nonfungsional final.
- Use case diagram dan deskripsi use case.
- ERD dan data dictionary.
- Wireframe halaman utama dan alur transaksi.
- Keputusan metode penilaian stok, harga, fee, nomor dokumen, dan pembayaran.

**Exit criteria:** tidak ada keputusan bisnis kritis yang masih ambigu untuk fitur yang akan dikerjakan pada milestone berikutnya.

## Milestone 1 — Fondasi aplikasi dan master data

Deliverables:
- Setup Laravel dan database.
- Autentikasi bendahara.
- Layout/navigation.
- CRUD kategori, satuan, produk, cabang/kantor, dan unit.
- Seed data demo yang tidak mengandung data sensitif.

**Exit criteria:** master data dapat dikelola dan digunakan dalam formulir transaksi.

## Milestone 2 — Persediaan

Deliverables:
- Saldo awal.
- Barang masuk.
- Barang keluar.
- Penyesuaian stok.
- Ledger mutasi.
- Kartu persediaan web.
- Test saldo dan validasi stok negatif.

**Exit criteria:** saldo kartu stok selalu sama dengan ledger untuk skenario test.

## Milestone 3 — Bon dan penjualan/pemakaian

Deliverables:
- Bon header/detail.
- Dukungan item barang dan layanan.
- Penerima cabang dan unit.
- Harga snapshot.
- Status billable/non-billable.
- Draft dan autosave.
- Posting bon dan integrasi mutasi stok.

**Exit criteria:** bon posted menghasilkan mutasi stok hanya untuk item inventori; item layanan tidak memengaruhi stok.

## Milestone 4 — Penagihan dan dokumen PDF

Deliverables:
- Daftar kandidat item tagihan.
- Pembuatan invoice draft.
- Perhitungan dua kelompok harga dan fee KOP.
- Anti-duplikasi.
- Penerbitan invoice.
- PDF nota tagihan.
- PDF surat pengantar.

**Exit criteria:** total dokumen sesuai perhitungan dan item sumber tidak dapat ditagihkan dua kali.

## Milestone 5 — Pembayaran, laporan, dan hardening

Deliverables:
- Pencatatan pembayaran dan bukti.
- Status tagihan.
- Rekap tagihan/pembayaran.
- Audit log transaksi penting.
- Backup/restore procedure.
- Security review dan integration test.

**Exit criteria:** alur dari stok sampai penagihan dan pembayaran dapat diuji end-to-end.

## Milestone 6 — Pengembangan opsional

- DOCX.
- Import Excel.
- Simpan pinjam setelah analisis kebutuhan tersendiri.
- Multi-role/approval.
- Portal anggota atau laporan publik.
- Analitik lanjutan.

---

# 17. Instruksi Kerja untuk AI Coding Agent

Bagian ini harus dibaca sebelum agent mengubah source code.

## 17.1 Peran agent

Bertindak sebagai senior Laravel engineer yang mengikuti PRD, menjaga integritas data, menulis kode teruji, dan menjelaskan keputusan teknis. Jangan bertindak sebagai product owner yang bebas mengubah aturan bisnis.

## 17.2 Protokol sebelum coding

1. Baca PRD secara keseluruhan.
2. Periksa repository dan versi PHP, Laravel, database, starter kit, Livewire, dan dependency yang sudah terpasang.
3. Jangan mengasumsikan project masih kosong.
4. Buat ringkasan pemahaman kebutuhan dan daftar TBD yang memengaruhi milestone aktif.
5. Usulkan arsitektur dan file yang akan dibuat/diubah.
6. Jangan membuat migration atau mengubah database sebelum desain data milestone disetujui.
7. Jika ada konflik antara PRD, source code, dan asumsi, laporkan dulu.

## 17.3 Prinsip coding

- Jangan menulis seluruh aplikasi dalam satu prompt.
- Kerjakan satu milestone dan satu fitur dalam satu batch.
- Jangan mengubah file di luar ruang lingkup tanpa alasan dan penjelasan.
- Gunakan migration, model, factory/seed, request validation, controller/Livewire component, service/action jika sesuai, view, dan test yang diperlukan.
- Gunakan database transaction untuk operasi multi-tabel yang harus atomik.
- Jangan menghitung saldo hanya dari nilai input browser.
- Jangan mempercayai total dari frontend; hitung ulang di server.
- Jangan menggunakan float untuk uang.
- Jangan hard delete transaksi posted atau dokumen issued.
- Jangan menyimpan secret/rekening nyata dalam source code atau seed data.
- Jangan membuat data dummy yang menyerupai informasi rekening, tanda tangan, atau data pribadi stakeholder.
- Gunakan Bahasa Indonesia pada label UI dan pesan validasi yang ditampilkan kepada pengguna.

## 17.4 Pengujian wajib

Setiap fitur yang dibuat harus menyertakan test yang sesuai. Minimal:
- validasi input;
- operasi sukses;
- kondisi gagal;
- batasan stok;
- konsistensi saldo;
- perhitungan subtotal dan fee;
- anti-duplikasi invoice;
- draft persistence;
- otorisasi halaman privat;
- ekspor PDF dan konsistensi total dokumen.

Sebelum menyatakan fitur selesai:
1. Jalankan test terkait.
2. Jalankan formatter/linter jika tersedia.
3. Periksa perubahan Git diff.
4. Laporkan file yang dibuat/diubah, migration baru, test yang dijalankan, hasil test, dan risiko yang tersisa.
5. Jangan menyatakan berhasil jika test belum dijalankan atau ada error yang belum diselesaikan.

## 17.5 Format laporan setiap milestone

Agent harus mengakhiri setiap milestone dengan:

- Ringkasan implementasi.
- Daftar file yang berubah.
- Skema database/migration yang ditambahkan.
- Aturan bisnis yang diterapkan.
- Test dan hasilnya.
- Cara menjalankan/menguji fitur.
- Keputusan atau pertanyaan yang masih menunggu stakeholder.
- Saran milestone berikutnya.

## 17.6 Larangan asumsi

Agent tidak boleh:
- Menebak arti UMC.
- Menganggap semua barang keluar adalah penjualan.
- Menyamakan harga pokok, harga koperasi, dan harga penagihan.
- Menyebut fee KOP sebagai laba bersih.
- Mengarang metode FIFO/average tanpa persetujuan.
- Menganggap semua invoice digabung per bulan/cabang sebelum proses dikonfirmasi.
- Membuat modul simpan pinjam dalam MVP tanpa permintaan eksplisit.
- Membuat portal anggota atau multi-role tanpa persetujuan.

---

# 18. Lampiran: Contoh Data Referensi untuk Validasi

Contoh berikut hanya untuk menguji aritmetika dan layout. Bukan seed data produksi.

## 18.1 Contoh perhitungan invoice

| Contoh referensi | Total penagihan | Total harga koperasi | Fee KOP |
|---|---:|---:|---:|
| Aqua/minuman | 2.062.500 | 1.735.760 | 326.740 |
| ATK | 4.817.550 | 3.632.000 | 1.185.550 |
| ATK | 7.532.375 | 6.538.000 | 994.375 |
| ATK | 647.475 | 556.000 | 91.475 |
| ATK | 2.194.840 | 1.905.750 | 289.090 |
| ATK | 1.420.000 | 1.224.750 | 195.250 |

## 18.2 Contoh tagihan jasa

Salah satu surat pengantar tagihan fotocopy kantor BNI KCU Tulungagung menunjukkan nominal Rp1.021.500 untuk periode Oktober 2026. Dokumen tersebut dapat digunakan sebagai contoh pengujian pembuatan surat dan total tagihan. Dokumen tidak cukup untuk menyimpulkan struktur harga koperasi atau fee layanan.

## 18.3 Contoh produk persediaan

- Aqua galon.
- Pulpy.
- Teh Kotak.
- Le Minerale.
- Fresh Tea.
- Aqua gelas.
- ATK seperti kertas, bolpoin, map, binder clip, dan perlengkapan kantor lain.

Daftar ini adalah contoh dari dokumen, bukan katalog final.

## 18.4 Contoh jenis uraian yang terlihat

- Pembelian.
- Terjual.
- UMC (belum terdefinisi).
- Pemberian.
- Pemakaian/pengeluaran lain.
- Pemindahan saldo (jika dikonfirmasi sebagai proses aktual).

Arah mutasi untuk setiap uraian harus ditentukan secara eksplisit pada transaksi.

---

# 19. Glosarium

| Istilah | Definisi dalam PRD |
|---|---|
| Produk/barang | Item fisik yang dikelola sebagai persediaan. |
| Item layanan | Item jasa seperti fotocopy yang dapat ditagihkan tanpa mutasi stok. |
| Barang masuk | Mutasi kuantitas yang menambah persediaan. |
| Barang keluar | Mutasi kuantitas yang mengurangi persediaan. |
| Uraian/reason | Keterangan/alasan transaksi, tidak otomatis menentukan arah mutasi. |
| Bon | Dokumen atau catatan transaksi/pemakaian yang berpotensi menjadi dasar tagihan; definisi operasional final perlu konfirmasi. |
| Billable | Status bahwa transaksi/baris boleh dimasukkan ke penagihan. |
| Harga koperasi | Nilai pada kolom Harga Koperasi di contoh nota; definisi bisnis perlu konfirmasi. |
| Harga penagihan/BNI | Nilai pada kelompok Harga di contoh nota yang ditagihkan kepada BNI. |
| Fee KOP | Selisih harga penagihan dengan harga koperasi pada contoh nota; bukan otomatis laba bersih. |
| Kartu persediaan | Rekap kronologis mutasi barang dan saldo berjalan. |
| Draft | Pekerjaan yang belum difinalisasi dan dapat dilanjutkan. |
| Posted | Transaksi telah difinalisasi dan memengaruhi stok atau proses bisnis. |
| Invoice/tagihan | Dokumen rekap nilai yang ditagihkan kepada penerima. |
| Nota kredit/bukti pembukuan | Bukti pembukuan/pembayaran yang dirujuk dalam surat contoh; bentuk final perlu konfirmasi. |

---

# 20. Status dan Persetujuan Dokumen

PRD versi 1.0 ini menetapkan arah produk dan kebutuhan awal berdasarkan informasi yang tersedia. Dokumen ini cukup untuk memulai tahap analisis desain dan membuat rencana implementasi MVP, tetapi belum membebaskan agent untuk menetapkan aturan bisnis yang masih TBD.

Sebelum implementasi fitur penagihan dan penilaian nilai persediaan, keputusan stakeholder terkait harga, fee, metode penilaian stok, pengelompokan bon/invoice, dan pembayaran harus dicatat sebagai keputusan produk.

| Peran | Nama | Status |
|---|---|---|
| Product Owner / Mahasiswa pengembang | Diisi kemudian | Meninjau PRD |
| Perwakilan stakeholder koperasi | Diisi kemudian | Memvalidasi proses bisnis |
| AI Coding Agent | — | Mengimplementasikan sesuai PRD yang disetujui |

**Akhir dokumen PRD — KoperasiOps v1.0**
