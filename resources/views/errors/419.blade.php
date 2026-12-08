@extends('errors.layout')

@section('code', '419')
@section('badge_classes', 'bg-amber-50 text-amber-800 border-amber-200')
@section('title', 'Sesi Halaman Kedaluwarsa')
@section('message', 'Token keamanan halaman telah kedaluwarsa karena formulir dibuka terlalu lama atau sesi Anda telah berakhir.')
@section('hint', 'Silakan muat ulang halaman lalu kirim ulang formulir, atau masuk kembali ke aplikasi apabila sesi Anda sudah habis.')

@section('actions')
    <button type="button" onclick="window.location.reload()"
        class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition cursor-pointer">
        Muat Ulang Halaman
    </button>
@endsection

