@extends('layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')
    @php
        $salesIndexMonthUrl = route('sales.index', [
            'date_from' => $stats['month_start'] ?? now()->startOfMonth()->toDateString(),
            'date_to'   => $stats['month_end'] ?? now()->endOfMonth()->toDateString(),
            'status'    => 'posted',
        ]);
    @endphp

    <div class="space-y-6">
        <!-- Header & Sapaan Operasional -->
        <div
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-teal-950 to-slate-900 p-6 sm:p-8 text-white shadow-sm border border-slate-800">
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="max-w-2xl space-y-2.5">
                    <div
                        class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-500/20 text-teal-300 text-xs font-semibold border border-teal-500/30">
                        <span class="w-2 h-2 rounded-full bg-teal-400"></span>
                        Dashboard Operasional
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">
                        Selamat Datang, {{ Auth::user()->name ?? 'Bendahara Koperasi' }}
                    </h1>
                    <p class="text-sm text-slate-300 leading-relaxed">
                        Ringkasan master data, aktivitas Bon bulan {{ $stats['period_label'] ?? '' }}, dan akses cepat pengelolaan persediaan, penjualan, serta penagihan Koperasi Karyawan BNI.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="{{ route('sales.create') }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[42px] px-4 py-2.5 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 text-sm font-bold transition shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Buat Bon Baru</span>
                    </a>
                    <a href="{{ route('billing.candidates.index') }}"
                        class="inline-flex items-center justify-center gap-2 min-h-[42px] px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/15 text-sm font-semibold transition">
                        <span>Kandidat Tagihan</span>
                    </a>
                </div>
            </div>
            <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
        </div>

        <!-- 4 Kartu Ringkasan Utama -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
            <!-- Kartu 1: Total Produk -->
            <a href="{{ route('master.products.index') }}"
                class="group rounded-2xl bg-white p-5 border border-slate-200/80 shadow-xs hover:shadow-md hover:border-teal-300 transition flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Produk</span>
                        <div class="flex items-baseline gap-2 pt-1">
                            <span class="text-3xl font-bold tabular-nums text-slate-900 group-hover:text-teal-700 transition">
                                {{ number_format($stats['products_count'] ?? 0, 0, ',', '.') }}
                            </span>
                            <span class="text-xs text-slate-500">item katalog</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 border border-teal-100 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                </div>
                <p class="mt-4 text-xs text-teal-700 font-medium border-t border-slate-100 pt-3 flex items-center justify-between">
                    <span>{{ $stats['categories_count'] ?? 0 }} Kategori &middot; {{ $stats['units_count'] ?? 0 }} Satuan</span>
                    <span class="font-bold group-hover:translate-x-1 transition">&rarr;</span>
                </p>
            </a>

            <!-- Kartu 2: Total Unit Kerja -->
            <a href="{{ route('master.work-units.index') }}"
                class="group rounded-2xl bg-white p-5 border border-slate-200/80 shadow-xs hover:shadow-md hover:border-teal-300 transition flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Unit Kerja</span>
                        <div class="flex items-baseline gap-2 pt-1">
                            <span class="text-3xl font-bold tabular-nums text-slate-900 group-hover:text-teal-700 transition">
                                {{ number_format($stats['work_units_count'] ?? 0, 0, ',', '.') }}
                            </span>
                            <span class="text-xs text-slate-500">unit aktif/terdaftar</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                </div>
                <p class="mt-4 text-xs text-teal-700 font-medium border-t border-slate-100 pt-3 flex items-center justify-between">
                    <span>{{ $stats['branches_count'] ?? 0 }} Cabang BNI &middot; {{ $stats['suppliers_count'] ?? 0 }} Supplier</span>
                    <span class="font-bold group-hover:translate-x-1 transition">&rarr;</span>
                </p>
            </a>

            <!-- Kartu 3: Bon Bulan Ini -->
            <a href="{{ $salesIndexMonthUrl }}"
                class="group rounded-2xl bg-white p-5 border border-slate-200/80 shadow-xs hover:shadow-md hover:border-teal-300 transition flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Bon Bulan Ini</span>
                        <div class="flex items-baseline gap-2 pt-1">
                            <span class="text-3xl font-bold tabular-nums text-slate-900 group-hover:text-teal-700 transition">
                                {{ number_format($stats['bon_this_month_count'] ?? 0, 0, ',', '.') }}
                            </span>
                            <span class="text-xs text-slate-500">Bon posted</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                </div>
                <p class="mt-4 text-xs text-teal-700 font-medium border-t border-slate-100 pt-3 flex items-center justify-between">
                    <span>{{ $stats['period_label'] ?? '' }} &middot; {{ $stats['bon_draft_this_month_count'] ?? 0 }} draft</span>
                    <span class="font-bold group-hover:translate-x-1 transition">&rarr;</span>
                </p>
            </a>

            <!-- Kartu 4: Penjualan Bulan Ini -->
            <a href="{{ $salesIndexMonthUrl }}"
                class="group rounded-2xl bg-white p-5 border border-slate-200/80 shadow-xs hover:shadow-md hover:border-teal-300 transition flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Penjualan Bulan Ini</span>
                        <div class="pt-1">
                            <x-sales.currency
                                :amount="$stats['sales_this_month_amount'] ?? '0.00'"
                                class="text-2xl font-bold text-slate-900 group-hover:text-teal-700 transition block truncate"
                            />
                            <span class="text-xs text-slate-500 block mt-0.5">total tagihan BNI</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <p class="mt-4 text-xs text-teal-700 font-medium border-t border-slate-100 pt-3 flex items-center justify-between">
                    <span>Akumulasi Bon posted {{ $stats['period_label'] ?? '' }}</span>
                    <span class="font-bold group-hover:translate-x-1 transition">&rarr;</span>
                </p>
            </a>
        </div>

        <!-- Ringkasan Master Data Tambahan -->
        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
            <span class="font-semibold text-slate-500 mr-1">Referensi Master Data:</span>
            <a href="{{ route('master.categories.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-teal-300 hover:text-teal-700 transition">
                <span class="font-semibold tabular-nums text-slate-900">{{ $stats['categories_count'] ?? 0 }}</span>
                <span>Kategori</span>
            </a>
            <a href="{{ route('master.units.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-teal-300 hover:text-teal-700 transition">
                <span class="font-semibold tabular-nums text-slate-900">{{ $stats['units_count'] ?? 0 }}</span>
                <span>Satuan</span>
            </a>
            <a href="{{ route('master.branches.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-teal-300 hover:text-teal-700 transition">
                <span class="font-semibold tabular-nums text-slate-900">{{ $stats['branches_count'] ?? 0 }}</span>
                <span>Cabang BNI</span>
            </a>
            <a href="{{ route('master.suppliers.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-teal-300 hover:text-teal-700 transition">
                <span class="font-semibold tabular-nums text-slate-900">{{ $stats['suppliers_count'] ?? 0 }}</span>
                <span>Supplier Rekanan</span>
            </a>
        </div>

        <!-- Tabel 5 Transaksi Bon Terbaru & Aksi Cepat -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2">
                <x-ui.card title="Transaksi Bon Terbaru"
                    description="Lima transaksi Bon terakhir berdasarkan tanggal transaksi"
                    padding="p-0">
                    <x-slot:headerActions>
                        <a href="{{ route('sales.index') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 transition">
                            <span>Lihat Semua Bon</span>
                            <span>&rarr;</span>
                        </a>
                    </x-slot:headerActions>

                    @if($recentBons->isEmpty())
                        <x-ui.empty-state
                            type="empty"
                            title="Belum ada transaksi Bon tercatat"
                            description="Buat transaksi Bon unit kerja BNI pertama untuk mulai memantau pencatatan penjualan dan penagihan."
                            :action-url="route('sales.create')"
                            action-label="Buat Bon Baru"
                            :secondary-url="route('sales.index')"
                            secondary-label="Buka Daftar Bon"
                        />
                    @else
                        <!-- Desktop Table -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-left text-sm text-slate-600">
                                <thead class="bg-slate-50/80 text-xs uppercase font-bold text-slate-500 tracking-wider border-b border-slate-200">
                                    <tr>
                                        <th class="px-5 py-3.5">Nomor Bon</th>
                                        <th class="px-5 py-3.5">Unit Kerja / Cabang</th>
                                        <th class="px-5 py-3.5 whitespace-nowrap">Tanggal</th>
                                        <th class="px-5 py-3.5 text-right whitespace-nowrap">Total BNI</th>
                                        <th class="px-5 py-3.5 text-center">Status</th>
                                        <th class="px-5 py-3.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($recentBons as $bon)
                                        <tr class="hover:bg-slate-50/60 transition">
                                            <td class="px-5 py-3.5 align-top whitespace-nowrap">
                                                @if($bon->sale_number)
                                                    <p class="font-mono text-xs font-bold text-slate-900">{{ $bon->sale_number }}</p>
                                                @else
                                                    <p class="text-xs font-bold text-amber-800">Draft #{{ $bon->id }}</p>
                                                @endif
                                                @if($bon->physical_bon_number)
                                                    <p class="font-mono text-[11px] text-slate-400 mt-0.5">Fisik: {{ $bon->physical_bon_number }}</p>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3.5 align-top max-w-[220px]">
                                                <p class="font-semibold text-slate-900 truncate">{{ $bon->workUnit?->name ?? 'Unit kerja belum dipilih' }}</p>
                                                <p class="text-xs text-slate-500 truncate mt-0.5">{{ $bon->branch?->name ?? 'Cabang belum dipilih' }}</p>
                                            </td>
                                            <td class="px-5 py-3.5 align-top whitespace-nowrap text-xs text-slate-600 tabular-nums">
                                                {{ $bon->transaction_date ? $bon->transaction_date->translatedFormat('d M Y') : '—' }}
                                            </td>
                                            <td class="px-5 py-3.5 align-top text-right whitespace-nowrap">
                                                <x-sales.currency
                                                    :amount="$bon->getRawOriginal('total_selling_amount') ?? $bon->total_selling_amount"
                                                    class="text-xs font-bold text-slate-900"
                                                />
                                            </td>
                                            <td class="px-5 py-3.5 align-top text-center whitespace-nowrap">
                                                <x-sales.status-badge type="status" :value="$bon->status" />
                                            </td>
                                            <td class="px-5 py-3.5 align-top text-right whitespace-nowrap">
                                                <a href="{{ route('sales.show', $bon->id) }}"
                                                    class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200/80 hover:bg-teal-100 transition">
                                                    Detail
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile List -->
                        <div class="md:hidden divide-y divide-slate-100">
                            @foreach($recentBons as $bon)
                                <div class="p-4 space-y-2.5">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            @if($bon->sale_number)
                                                <p class="font-mono text-sm font-bold text-slate-900 truncate">{{ $bon->sale_number }}</p>
                                            @else
                                                <p class="text-sm font-bold text-amber-800">Draft #{{ $bon->id }}</p>
                                            @endif
                                            <p class="text-xs text-slate-500 mt-0.5">
                                                {{ $bon->transaction_date ? $bon->transaction_date->translatedFormat('d M Y') : '—' }}
                                            </p>
                                        </div>
                                        <x-sales.status-badge type="status" :value="$bon->status" />
                                    </div>

                                    <div class="text-xs text-slate-600">
                                        <span class="font-semibold text-slate-800">{{ $bon->workUnit?->name ?? 'Unit kerja belum dipilih' }}</span>
                                        <span class="text-slate-400"> &middot; </span>
                                        <span>{{ $bon->branch?->name ?? 'Cabang belum dipilih' }}</span>
                                    </div>

                                    <div class="flex items-center justify-between pt-1">
                                        <x-sales.currency
                                            :amount="$bon->getRawOriginal('total_selling_amount') ?? $bon->total_selling_amount"
                                            class="text-sm font-bold text-slate-900"
                                        />
                                        <a href="{{ route('sales.show', $bon->id) }}"
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200/80 hover:bg-teal-100 transition">
                                            Detail
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>
            </div>

            <!-- Aksi Cepat -->
            <div>
                <x-ui.card title="Aksi Cepat Operasional"
                    description="Pintasan menu yang sering digunakan Bendahara">
                    <div class="space-y-2.5">
                        <a href="{{ route('sales.create') }}"
                            class="flex items-center justify-between gap-3 p-3 rounded-xl bg-teal-50 border border-teal-200 text-teal-900 hover:bg-teal-100/80 transition">
                            <div>
                                <p class="text-sm font-semibold">Buat Bon Penjualan Baru</p>
                                <p class="text-xs text-teal-700">Catat pemakaian barang/jasa unit kerja BNI</p>
                            </div>
                            <span class="text-sm font-bold text-teal-700">&rarr;</span>
                        </a>

                        <a href="{{ route('master.products.index') }}"
                            class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-800 hover:bg-slate-100 transition">
                            <div>
                                <p class="text-sm font-semibold">Kelola Produk &amp; Layanan</p>
                                <p class="text-xs text-slate-500">Tambah atau perbarui katalog barang &amp; jasa</p>
                            </div>
                            <span class="text-sm font-semibold text-slate-400">&rarr;</span>
                        </a>

                        <a href="{{ route('master.categories.index') }}"
                            class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-800 hover:bg-slate-100 transition">
                            <div>
                                <p class="text-sm font-semibold">Kelola Kategori Produk</p>
                                <p class="text-xs text-slate-500">Atur pengelompokan jenis produk koperasi</p>
                            </div>
                            <span class="text-sm font-semibold text-slate-400">&rarr;</span>
                        </a>

                        <a href="{{ route('master.work-units.index') }}"
                            class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-800 hover:bg-slate-100 transition">
                            <div>
                                <p class="text-sm font-semibold">Kelola Unit Kerja BNI</p>
                                <p class="text-xs text-slate-500">Daftar unit pemakai dan PIC per cabang</p>
                            </div>
                            <span class="text-sm font-semibold text-slate-400">&rarr;</span>
                        </a>

                        <a href="{{ route('master.branches.index') }}"
                            class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-800 hover:bg-slate-100 transition">
                            <div>
                                <p class="text-sm font-semibold">Kelola Cabang BNI</p>
                                <p class="text-xs text-slate-500">Perbarui alamat kantor cabang penerima nota</p>
                            </div>
                            <span class="text-sm font-semibold text-slate-400">&rarr;</span>
                        </a>

                        <a href="{{ route('billing.invoices.index') }}"
                            class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-800 hover:bg-slate-100 transition">
                            <div>
                                <p class="text-sm font-semibold">Daftar Invoice &amp; Nota</p>
                                <p class="text-xs text-slate-500">Pantau draft invoice dan cetak PDF Nota Tagihan</p>
                            </div>
                            <span class="text-sm font-semibold text-slate-400">&rarr;</span>
                        </a>
                    </div>
                </x-ui.card>
            </div>
        </div>
    </div>
@endsection
