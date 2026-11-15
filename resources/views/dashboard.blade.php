@extends('layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')
<div class="space-y-6">
    <!-- Welcome Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-teal-950 to-slate-900 p-6 sm:p-8 text-white shadow-xl shadow-slate-900/10 border border-slate-800">
        <div class="relative z-10 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-500/20 text-teal-300 text-xs font-semibold border border-teal-500/30 mb-3">
                <span class="w-2 h-2 rounded-full bg-teal-400"></span>
                Sistem Terautentikasi — Mode Bendahara
            </div>
            <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">
                Selamat Datang, {{ Auth::user()->name ?? 'Bendahara Koperasi' }}!
            </h2>
            <p class="mt-2 text-sm text-slate-300 leading-relaxed">
                Sistem Informasi Pengelolaan Persediaan, Penjualan, Penagihan, dan Pelaporan Koperasi Karyawan BNI. Fondasi sistem dan autentikasi telah aktif.
            </p>
        </div>
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
    </div>

    <!-- Metric Cards (Clear Placeholders for Operational Flow) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <!-- Card 1: Produk Persediaan (Tahap 2 & 3) -->
        <div class="rounded-2xl bg-white p-5 border border-slate-200/80 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Persediaan Barang</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Tahap 2 & 3</span>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-slate-400">—</span>
                <span class="text-xs text-slate-500">item aktif</span>
            </div>
            <p class="mt-2 text-xs text-slate-500 border-t border-slate-100 pt-2 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Menunggu Master Data & Mutasi Stok
            </p>
        </div>

        <!-- Card 2: Bon Pemakaian Unit (Tahap 4) -->
        <div class="rounded-2xl bg-white p-5 border border-slate-200/80 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Bon Berjalan</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">Tahap 4</span>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-slate-400">—</span>
                <span class="text-xs text-slate-500">bon bulan ini</span>
            </div>
            <p class="mt-2 text-xs text-slate-500 border-t border-slate-100 pt-2 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Menunggu Modul Bon & Penjualan
            </p>
        </div>

        <!-- Card 3: Tagihan Pending (Tahap 5) -->
        <div class="rounded-2xl bg-white p-5 border border-slate-200/80 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tagihan Pending</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Tahap 5</span>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-slate-400">—</span>
                <span class="text-xs text-slate-500">invoice belum lunas</span>
            </div>
            <p class="mt-2 text-xs text-slate-500 border-t border-slate-100 pt-2 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Menunggu Modul Billing & Invoicing
            </p>
        </div>

        <!-- Card 4: Status Sistem (Tahap 1 Aktif) -->
        <div class="rounded-2xl bg-white p-5 border border-slate-200/80 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Fondasi Sistem</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Tahap 1 Aktif</span>
            </div>
            <div class="mt-4 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-emerald-600">Siap</span>
                <span class="text-xs text-slate-500">Autentikasi Aman</span>
            </div>
            <p class="mt-2 text-xs text-slate-500 border-t border-slate-100 pt-2 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                Session & Protected Routes OK
            </p>
        </div>
    </div>

    <!-- Status Fondasi & Parameter Teknis -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Lingkungan Runtime -->
        <div class="lg:col-span-2 rounded-2xl bg-white p-6 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Spesifikasi Lingkungan & Fondasi Sistem</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Konfigurasi operasional KoperasiOps yang aktif saat ini</p>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700">
                    Laravel 12.70.2
                </span>
            </div>

            <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100">
                    <dt class="text-xs font-medium text-slate-500">PHP CLI & Web Runtime</dt>
                    <dd class="mt-1 font-semibold text-slate-800 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        PHP 8.2.12 (XAMPP Default)
                    </dd>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100">
                    <dt class="text-xs font-medium text-slate-500">Basis Data Utama</dt>
                    <dd class="mt-1 font-semibold text-slate-800 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        MySQL XAMPP (koperasi_ops)
                    </dd>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100">
                    <dt class="text-xs font-medium text-slate-500">Styling & Engine UI</dt>
                    <dd class="mt-1 font-semibold text-slate-800 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                        Tailwind CSS 4 + Vite Bundler
                    </dd>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100">
                    <dt class="text-xs font-medium text-slate-500">Mekanisme Autentikasi</dt>
                    <dd class="mt-1 font-semibold text-slate-800 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                        Session Web Guard (Single-Role Bendahara)
                    </dd>
                </div>
            </dl>
        </div>

        <!-- Rencana Tahap Selanjutnya -->
        <div class="rounded-2xl bg-white p-6 border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900">Peta Tahapan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Rangkaian pengembangan KoperasiOps</p>

                <div class="mt-4 space-y-3">
                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-teal-50 border border-teal-200 text-teal-800 text-xs font-semibold">
                        <span class="w-5 h-5 rounded-full bg-teal-600 text-white flex items-center justify-center text-[10px]">1</span>
                        <span>Tahap 1: System Foundation (Selesai)</span>
                    </div>

                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium">
                        <span class="w-5 h-5 rounded-full bg-slate-300 text-slate-700 flex items-center justify-center text-[10px]">2</span>
                        <span>Tahap 2: Master Data Produk & Unit BNI</span>
                    </div>

                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 text-xs">
                        <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center text-[10px]">3</span>
                        <span>Tahap 3: Persediaan & Ledger Mutasi</span>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 text-xs text-slate-500">
                Pondasi sistem siap untuk dilanjutkan ke pembuatan Master Data setelah review.
            </div>
        </div>
    </div>
</div>
@endsection

