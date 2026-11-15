@extends('layouts.guest', ['title' => 'Masuk Bendahara'])

@section('content')
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-900">Masuk ke Sistem</h2>
        <p class="mt-1 text-sm text-slate-500">Khusus Bendahara Koperasi Karyawan BNI</p>
    </div>

    @if ($errors->any())
        <div class="mb-5 rounded-lg bg-rose-50 border border-rose-200 p-3.5 text-sm text-rose-700">
            <div class="flex items-center gap-2 font-medium">
                <svg class="w-4 h-4 text-rose-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <span>Autentikasi Gagal</span>
            </div>
            <ul class="mt-1.5 list-disc list-inside text-xs space-y-0.5 text-rose-600">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                Alamat Email
            </label>
            <div class="mt-1.5 relative">
                <input
                    id="email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    required
                    value="{{ old('email') }}"
                    placeholder="nama@koperasiops.local"
                    class="block w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 text-sm transition sm:leading-6 shadow-sm @error('email') border-rose-300 focus:border-rose-500 focus:ring-rose-200 @enderror"
                >
            </div>
        </div>

        <div>
            <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                Kata Sandi
            </label>
            <div class="mt-1.5 relative">
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                    placeholder="••••••••••••"
                    class="block w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 text-sm transition sm:leading-6 shadow-sm @error('password') border-rose-300 focus:border-rose-500 focus:ring-rose-200 @enderror"
                >
            </div>
        </div>

        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <input
                    id="remember"
                    name="remember"
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600 transition"
                >
                <label for="remember" class="ml-2 block text-xs text-slate-600 cursor-pointer">
                    Ingat sesi saya
                </label>
            </div>
            <span class="text-xs text-slate-400">Akses Terlindungi</span>
        </div>

        <div>
            <button
                type="submit"
                class="flex w-full justify-center items-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-teal-600/25 hover:bg-teal-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 transition"
            >
                <span>Masuk Sekarang</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </button>
        </div>
    </form>
@endsection

