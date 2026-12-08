<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Login' }} — KoperasiOps</title>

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
    <div
        class="min-h-full flex flex-col justify-center py-10 px-4 sm:px-6 lg:px-8 bg-gradient-to-br from-slate-50 via-teal-50/20 to-slate-100">
        <div class="mx-auto w-full max-w-md text-center">
            <div
                class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-teal-600 text-white shadow-lg shadow-teal-600/30 mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">KoperasiOps</h1>
            <p class="mt-1 text-sm text-slate-600">Sistem Operasional Koperasi Karyawan BNI</p>
        </div>

        <div class="mt-8 mx-auto w-full max-w-md">
            @if (session('success'))
                <x-ui.alert type="success" class="mb-4" dismissible>
                    {{ session('success') }}
                </x-ui.alert>
            @endif

            @if (session('error'))
                <x-ui.alert type="error" class="mb-4" dismissible>
                    {{ session('error') }}
                </x-ui.alert>
            @endif

            <div
                class="bg-white py-7 px-5 sm:py-8 sm:px-10 shadow-xl shadow-slate-200/50 rounded-2xl border border-slate-100">
                @yield('content')
            </div>

            <div class="mt-6 text-center text-xs text-slate-400">
                KoperasiOps &copy; {{ date('Y') }}
            </div>
        </div>
    </div>
</body>

</html>