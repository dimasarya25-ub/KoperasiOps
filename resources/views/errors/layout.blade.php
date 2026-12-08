<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code', 'Error') — @yield('title', 'Terjadi Kesalahan') | KoperasiOps</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif

    <style>
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }
    </style>
</head>

@php
    $isAuthenticated = false;
    try {
        $isAuthenticated = auth()->check();
    } catch (\Throwable) {
        $isAuthenticated = false;
    }

    $dashboardUrl = url('/dashboard');
    $loginUrl = url('/login');
@endphp

<body class="min-h-full bg-slate-50 text-slate-800 antialiased flex flex-col justify-between p-4 sm:p-6">
    <main class="flex-1 flex items-center justify-center py-8">
        <div class="w-full max-w-lg bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-6 sm:p-8 space-y-6">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-teal-600 flex items-center justify-center text-white font-bold shadow-xs">
                            KO
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-900 leading-tight">KoperasiOps</p>
                            <p class="text-xs text-slate-500">Koperasi Karyawan BNI</p>
                        </div>
                    </div>

                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border @yield('badge_classes', 'bg-slate-100 text-slate-700 border-slate-200')">
                        Kode @yield('code')
                    </span>
                </div>

                <div class="space-y-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                        @yield('title')
                    </h1>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        @yield('message')
                    </p>
                    @hasSection('hint')
                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-4 py-3 text-xs text-slate-600 leading-relaxed">
                            @yield('hint')
                        </div>
                    @endif
                </div>

                <div class="pt-2 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5">
                    @yield('actions')

                    @if ($isAuthenticated)
                        <a href="{{ $dashboardUrl }}"
                            class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold hover:bg-teal-700 transition">
                            Kembali ke Dashboard
                        </a>
                    @else
                        <a href="{{ $loginUrl }}"
                            class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold hover:bg-teal-700 transition">
                            Ke Halaman Login
                        </a>
                    @endif

                    <button type="button" onclick="window.history.back()"
                        class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-100 transition cursor-pointer">
                        Halaman Sebelumnya
                    </button>
                </div>
            </div>
        </div>
    </main>

    <footer class="py-4 text-center text-xs text-slate-500">
        KoperasiOps &copy; {{ date('Y') }} — Koperasi Karyawan BNI
    </footer>
</body>

</html>

