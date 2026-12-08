@extends('errors.layout')

@section('code', '500')
@section('badge_classes', 'bg-rose-50 text-rose-700 border-rose-200')
@section('title', 'Terjadi Gangguan Sistem')
@section('message', 'Sistem mengalami kendala internal saat memproses permintaan Anda. Data transaksi tidak ditampilkan demi keamanan.')
@section('hint', 'Silakan coba muat ulang halaman beberapa saat lagi. Jika kendala terus berulang, hubungi administrator KoperasiOps.')

@section('actions')
    <button type="button" onclick="window.location.reload()"
        class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition cursor-pointer">
        Coba Lagi
    </button>
@endsection

