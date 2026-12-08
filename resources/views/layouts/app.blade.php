<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — KoperasiOps</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>

<body class="h-full antialiased text-slate-800">
    <div class="min-h-full flex">
        <!-- Mobile Sidebar Backdrop -->
        <div id="mobileSidebarBackdrop" onclick="toggleMobileSidebar(false)"
            class="fixed inset-0 bg-slate-950/60 z-30 hidden lg:hidden print:hidden"></div>

        <!-- Sidebar Desktop & Mobile Drawer -->
        <aside id="appSidebar"
            class="fixed inset-y-0 left-0 w-72 -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out flex flex-col bg-slate-900 border-r border-slate-800 text-slate-300 z-40 lg:z-30 print:hidden">
            <!-- Brand -->
            <div class="h-16 flex items-center justify-between gap-3 px-6 border-b border-slate-800 bg-slate-950/40">
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-xl bg-teal-500 text-slate-950 flex items-center justify-center font-bold text-lg shadow-md shadow-teal-500/20">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <div>
                        <span class="font-bold text-base text-white tracking-tight">KoperasiOps</span>
                        <span class="block text-[11px] text-teal-400 font-medium">Koperasi Karyawan BNI</span>
                    </div>
                </div>
                <button id="mobileSidebarClose" type="button" onclick="toggleMobileSidebar(false)"
                    class="lg:hidden inline-flex items-center justify-center min-h-[40px] min-w-[40px] p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-400"
                    aria-label="Tutup menu navigasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto">
                <div class="px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    Menu Utama
                </div>

                <!-- Dashboard (Active) -->
                <a href="{{ route('dashboard') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-teal-600/15 text-teal-400 border border-teal-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <svg class="w-5 h-5 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                <!-- Master Data Section -->
                <div class="pt-4 px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    Master Data
                </div>

                <a href="{{ route('master.products.index') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('master.products.*') ? 'bg-teal-600/15 text-teal-400 font-semibold border border-teal-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <svg class="w-4 h-4 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                    <span>Produk & Layanan</span>
                </a>

                <a href="{{ route('master.categories.index') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('master.categories.*') ? 'bg-teal-600/15 text-teal-400 font-semibold border border-teal-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <svg class="w-4 h-4 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    </svg>
                    <span>Kategori Produk</span>
                </a>

                <a href="{{ route('master.units.index') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('master.units.*') ? 'bg-teal-600/15 text-teal-400 font-semibold border border-teal-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <svg class="w-4 h-4 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                    </svg>
                    <span>Satuan / Unit</span>
                </a>

                <a href="{{ route('master.branches.index') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('master.branches.*') ? 'bg-teal-600/15 text-teal-400 font-semibold border border-teal-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <svg class="w-4 h-4 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span>Cabang BNI</span>
                </a>

                <a href="{{ route('master.work-units.index') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('master.work-units.*') ? 'bg-teal-600/15 text-teal-400 font-semibold border border-teal-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <svg class="w-4 h-4 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span>Unit Kerja BNI</span>
                </a>

                <a href="{{ route('master.suppliers.index') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('master.suppliers.*') ? 'bg-teal-600/15 text-teal-400 font-semibold border border-teal-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <svg class="w-4 h-4 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20" />
                    </svg>
                    <span>Supplier Rekanan</span>
                </a>

                <!-- Operasional Lanjutan Section -->
                <div class="pt-4 px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    Operasional Lanjutan
                </div>

                <!-- Persediaan (Phase 3) -->
                <div class="space-y-1">
                    <a href="{{ route('inventory.overview') }}"
                        class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('inventory.*') ? 'bg-teal-600/15 text-teal-400 font-semibold border border-teal-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                            <span>Persediaan</span>
                        </div>
                    </a>

                    @if(request()->routeIs('inventory.*'))
                        <div class="pl-8 pr-2 py-1 space-y-1 text-xs">
                            <a href="{{ route('inventory.overview') }}"
                                class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('inventory.overview') ? 'text-teal-300 font-semibold bg-slate-800/80' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                Ringkasan Stok
                            </a>
                            <a href="{{ route('inventory.initial-stock.create') }}"
                                class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('inventory.initial-stock.*') ? 'text-teal-300 font-semibold bg-slate-800/80' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                Saldo Awal
                            </a>
                            <a href="{{ route('inventory.in.create') }}"
                                class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('inventory.in.*') ? 'text-teal-300 font-semibold bg-slate-800/80' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                Barang Masuk
                            </a>
                            <a href="{{ route('inventory.out.create') }}"
                                class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('inventory.out.*') ? 'text-teal-300 font-semibold bg-slate-800/80' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                Barang Keluar
                            </a>
                            <a href="{{ route('inventory.adjustment.create') }}"
                                class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('inventory.adjustment.*') ? 'text-teal-300 font-semibold bg-slate-800/80' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                Stok Opname
                            </a>
                            <a href="{{ route('inventory.history.index') }}"
                                class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('inventory.history.*') || request()->routeIs('inventory.card') ? 'text-teal-300 font-semibold bg-slate-800/80' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                Riwayat Mutasi
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Bon & Penjualan -->
                <div class="space-y-1">
                    <a href="{{ route('sales.index') }}"
                        class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('sales.*') ? 'bg-teal-600/15 text-teal-400 font-semibold border border-teal-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                            <span>Bon &amp; Penjualan</span>
                        </div>
                    </a>

                    @if(request()->routeIs('sales.*'))
                        <div class="pl-8 pr-2 py-1 space-y-1 text-xs">
                            <a href="{{ route('sales.index') }}"
                                class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('sales.index') || request()->routeIs('sales.show') || request()->routeIs('sales.edit') ? 'text-teal-300 font-semibold bg-slate-800/80' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                Daftar Bon Unit Kerja
                            </a>
                            <a href="{{ route('sales.create') }}"
                                class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('sales.create') ? 'text-teal-300 font-semibold bg-slate-800/80' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                Buat Bon Baru
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Penagihan -->
                <div class="space-y-1">
                    <a href="{{ route('billing.invoices.index') }}"
                        class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('billing.*') && request('status') !== 'issued' && !request()->routeIs('billing.invoices.pdf') ? 'bg-teal-600/15 text-teal-400 font-semibold border border-teal-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Penagihan</span>
                        </div>
                    </a>

                    @if(request()->routeIs('billing.*'))
                        <div class="pl-8 pr-2 py-1 space-y-1 text-xs">
                            <a href="{{ route('billing.candidates.index') }}"
                                class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('billing.candidates.*') ? 'text-teal-300 font-semibold bg-slate-800/80' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                Kandidat Tagihan
                            </a>
                            <a href="{{ route('billing.invoices.index') }}"
                                class="block px-2.5 py-1.5 rounded-lg transition {{ (request()->routeIs('billing.invoices.index') && request('status') !== 'issued') || request()->routeIs('billing.invoices.show') || request()->routeIs('billing.invoices.edit') || request()->routeIs('billing.invoices.preview') ? 'text-teal-300 font-semibold bg-slate-800/80' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                Daftar Invoice
                            </a>
                            <a href="{{ route('billing.invoices.create') }}"
                                class="block px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('billing.invoices.create') ? 'text-teal-300 font-semibold bg-slate-800/80' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}">
                                Buat Draft Invoice
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Dokumen PDF Nota Tagihan -->
                <a href="{{ route('billing.invoices.index', ['status' => 'issued']) }}"
                    title="Lihat daftar invoice berstatus terbit untuk mengunduh PDF Nota Tagihan"
                    class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition {{ (request()->routeIs('billing.invoices.index') && request('status') === 'issued') || request()->routeIs('billing.invoices.pdf') ? 'bg-teal-600/15 text-teal-400 font-semibold border border-teal-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>PDF Nota Tagihan</span>
                    </div>
                </a>
            </nav>

            <!-- User Info Sidebar Footer -->
            <div class="p-4 border-t border-slate-800 bg-slate-950/60">
                <div class="flex items-center gap-3">
                    <div
                        class="w-9 h-9 rounded-full bg-teal-500/20 text-teal-300 font-bold flex items-center justify-center border border-teal-500/30">
                        {{ strtoupper(substr(Auth::user()->name ?? 'B', 0, 1)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-white truncate">
                            {{ Auth::user()->name ?? 'Bendahara Koperasi' }}</p>
                        <p class="text-xs text-slate-400 truncate">{{ Auth::user()->email ??
                            'bendahara@koperasiops.local' }}</p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="lg:pl-72 print:pl-0 flex flex-col flex-1 min-w-0">
            <!-- Navbar -->
            <header
                class="h-16 bg-white border-b border-slate-200/80 sticky top-0 z-20 flex items-center justify-between px-4 sm:px-6 lg:px-8 gap-3 print:hidden">
                <div class="flex items-center gap-3 min-w-0">
                    <button id="mobileSidebarToggle" type="button" onclick="toggleMobileSidebar(true)"
                        aria-controls="appSidebar"
                        aria-expanded="false"
                        class="lg:hidden inline-flex items-center justify-center min-h-[44px] min-w-[44px] p-2 -ml-1 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 transition"
                        aria-label="Buka menu navigasi">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight truncate">
                        @yield('title', 'Dashboard')</h1>
                    <span
                        class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-teal-50 text-teal-700 border border-teal-200 shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-teal-500 animate-pulse"></span>
                        @if(request()->routeIs('billing.*'))
                            Penagihan
                        @elseif(request()->routeIs('sales.*'))
                            Bon &amp; Penjualan
                        @elseif(request()->routeIs('inventory.*'))
                            Persediaan
                        @elseif(request()->routeIs('master.*'))
                            Master Data
                        @else
                            Dashboard
                        @endif
                    </span>
                </div>

                <div class="flex items-center gap-4">
                    <form method="POST" action="{{ route('logout') }}"
                        data-confirm-modal
                        data-confirm-title="Konfirmasi Keluar Sistem"
                        data-confirm-message="Apakah Anda yakin ingin keluar dari sistem KoperasiOps?"
                        data-confirm-consequence="Sesi kerja Anda akan diakhiri dan Anda harus masuk kembali untuk mengakses aplikasi."
                        data-confirm-ok="Ya, Keluar"
                        data-confirm-cancel="Batal"
                        data-confirm-variant="danger"
                        data-confirm-loading-text="Mengakhiri sesi...">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-2 min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 border border-rose-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </header>

            <!-- Flash Notifications -->
            @if (session('success') || session('error') || session('warning') || session('info'))
                <div class="px-4 sm:px-6 lg:px-8 pt-4 space-y-2.5 print:hidden">
                    @if (session('success'))
                        <x-ui.alert type="success" dismissible>
                            {{ session('success') }}
                        </x-ui.alert>
                    @endif

                    @if (session('error'))
                        <x-ui.alert type="error" dismissible>
                            {{ session('error') }}
                        </x-ui.alert>
                    @endif

                    @if (session('warning'))
                        <x-ui.alert type="warning" dismissible>
                            {{ session('warning') }}
                        </x-ui.alert>
                    @endif

                    @if (session('info'))
                        <x-ui.alert type="info" dismissible>
                            {{ session('info') }}
                        </x-ui.alert>
                    @endif
                </div>
            @endif

            <!-- Main Content Area -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 print:p-0">
                @yield('content')
            </main>

            <!-- Footer -->
            <footer class="py-4 px-6 border-t border-slate-200/80 text-center text-xs text-slate-500 bg-white print:hidden">
                KoperasiOps &copy; {{ date('Y') }} — Sistem Pengelolaan Persediaan, Penjualan, dan Penagihan Koperasi Karyawan BNI.
            </footer>
        </div>
    </div>

    <x-ui.confirm-modal />

    <script>
        function toggleMobileSidebar(open) {
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('mobileSidebarBackdrop');
            const toggleBtn = document.getElementById('mobileSidebarToggle');
            const closeBtn = document.getElementById('mobileSidebarClose');
            if (!sidebar || !backdrop) return;
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
                document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
                toggleBtn?.setAttribute('aria-expanded', 'true');
                closeBtn?.focus();
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
                toggleBtn?.setAttribute('aria-expanded', 'false');
            }
        }

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            const backdrop = document.getElementById('mobileSidebarBackdrop');
            if (backdrop && !backdrop.classList.contains('hidden')) {
                toggleMobileSidebar(false);
                document.getElementById('mobileSidebarToggle')?.focus();
            }
        });
    </script>
</body>

</html>