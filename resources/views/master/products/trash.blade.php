@extends('layouts.app')

@section('title', 'Produk & Layanan Terhapus')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Produk & Layanan Terhapus (Kotak Sampah)"
        description="Kelola produk atau jasa yang telah di-soft delete. Anda dapat memulihkan data atau menghapus permanen apabila tidak memiliki riwayat transaksi maupun mutasi stok."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Produk & Layanan', 'url' => route('master.products.index')],
            ['label' => 'Kotak Sampah'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('master.products.index') }}"
                class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                Kembali ke Daftar
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card padding="p-0">
        @if($products->isEmpty())
            <x-ui.empty-state
                type="empty"
                title="Kotak sampah produk kosong"
                description="Tidak ada data produk atau layanan yang berada di kotak sampah."
                :action-url="route('master.products.index')"
                action-label="Kembali ke Daftar Produk"
            />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/80 text-xs uppercase font-bold text-slate-500 tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3.5">Kode</th>
                            <th class="px-5 py-3.5">Nama Produk</th>
                            <th class="px-5 py-3.5">Kategori</th>
                            <th class="px-5 py-3.5">Jenis</th>
                            <th class="px-5 py-3.5">Status Referensi</th>
                            <th class="px-5 py-3.5">Dihapus Pada</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($products as $product)
                            @php
                                $hasHistory = ($product->stock_mutations_count ?? 0) > 0 || ($product->sale_items_count ?? 0) > 0;
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition bg-rose-50/20">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-700 whitespace-nowrap">
                                    {{ $product->code ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-900">
                                    {{ $product->name }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                    {{ $product->category->name ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($product->isGoods())
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                            Barang
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                            Jasa
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs whitespace-nowrap">
                                    @if($hasHistory)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                            Memiliki Riwayat ({{ ($product->stock_mutations_count ?? 0) + ($product->sale_items_count ?? 0) }})
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                            Tanpa Riwayat
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-slate-500 text-xs font-mono whitespace-nowrap">
                                    {{ $product->deleted_at->format('d M Y H:i') }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        <form method="POST" action="{{ route('master.products.restore', $product->id) }}" class="inline-block"
                                            data-confirm-modal
                                            data-confirm-title="Konfirmasi Pulihkan Produk"
                                            data-confirm-message="Apakah Anda yakin ingin memulihkan produk '{{ $product->name }}'?"
                                            data-confirm-consequence="Produk akan dikembalikan ke daftar aktif katalog."
                                            data-confirm-ok="Ya, Pulihkan"
                                            data-confirm-cancel="Batal"
                                            data-confirm-variant="primary">
                                            @csrf
                                            <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                                <span>Pulihkan</span>
                                            </button>
                                        </form>

                                        <button
                                            type="button"
                                            data-force-delete-action="{{ route('master.products.force-destroy', $product->id) }}"
                                            data-force-delete-name="{{ $product->name }}"
                                            data-force-delete-code="{{ $product->code ?? '-' }}"
                                            data-force-delete-has-history="{{ $hasHistory ? '1' : '0' }}"
                                            onclick="openForceDeleteProductModal(this)"
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition cursor-pointer"
                                        >
                                            Hapus Permanen
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if($products->hasPages())
            <x-slot:footer>
                {{ $products->links() }}
            </x-slot:footer>
        @endif
    </x-ui.card>
</div>

<!-- Modal Konfirmasi Hapus Permanen -->
<div id="forceDeleteProductModal" role="dialog" aria-modal="true" aria-labelledby="forceDeleteProductTitle"
    onclick="if (event.target === this) closeForceDeleteProductModal()"
    class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-[1px]">
    <div class="bg-white w-full max-w-md max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 p-6 space-y-4 shadow-2xl">
        <div>
            <h3 id="forceDeleteProductTitle" class="text-base font-bold text-slate-900">Konfirmasi Hapus Permanen Produk</h3>
            <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                Anda akan menghapus secara permanen:
                <span id="forceDeleteProductLabel" class="font-semibold text-slate-900"></span>
                (<span id="forceDeleteProductCode" class="font-mono text-slate-700"></span>).
            </p>
        </div>

        <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-900 space-y-1">
            <p class="font-bold">Peringatan: Tindakan ini tidak dapat dipulihkan.</p>
            <p>Data produk yang sudah dihapus permanen tidak dapat dikembalikan dari kotak sampah.</p>
        </div>

        <div id="forceDeleteHistoryHint" class="hidden rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
            Produk ini terdeteksi masih memiliki riwayat mutasi stok atau transaksi penjualan/Bon dan akan ditolak otomatis oleh sistem untuk menjaga keutuhan data historis.
        </div>

        <form id="forceDeleteProductForm" method="POST" action="" onsubmit="lockForceDeleteSubmit(this)"
            class="flex items-center justify-end gap-2.5 pt-2">
            @csrf
            @method('DELETE')
            <button type="button" id="forceDeleteCancelBtn" onclick="closeForceDeleteProductModal()"
                class="min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition cursor-pointer">
                Batal
            </button>
            <button type="submit" id="forceDeleteSubmitBtn"
                class="min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                Ya, Hapus Permanen
            </button>
        </form>
    </div>
</div>

<script>
    function openForceDeleteProductModal(trigger) {
        const modal = document.getElementById('forceDeleteProductModal');
        const form = document.getElementById('forceDeleteProductForm');
        const label = document.getElementById('forceDeleteProductLabel');
        const code = document.getElementById('forceDeleteProductCode');
        const hint = document.getElementById('forceDeleteHistoryHint');
        const cancelBtn = document.getElementById('forceDeleteCancelBtn');
        const submitBtn = document.getElementById('forceDeleteSubmitBtn');

        if (!modal || !form) return;

        form.action = trigger.dataset.forceDeleteAction || '';
        if (label) label.textContent = trigger.dataset.forceDeleteName || '';
        if (code) code.textContent = trigger.dataset.forceDeleteCode || '-';
        if (hint) {
            hint.classList.toggle('hidden', trigger.dataset.forceDeleteHasHistory !== '1');
        }
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Ya, Hapus Permanen';
        }
        if (cancelBtn) {
            cancelBtn.disabled = false;
        }

        modal.classList.remove('hidden');
        cancelBtn?.focus();
    }

    function closeForceDeleteProductModal() {
        const modal = document.getElementById('forceDeleteProductModal');
        if (modal) modal.classList.add('hidden');
    }

    function lockForceDeleteSubmit(form) {
        const submitBtn = document.getElementById('forceDeleteSubmitBtn');
        const cancelBtn = document.getElementById('forceDeleteCancelBtn');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menghapus...';
        }
        if (cancelBtn) {
            cancelBtn.disabled = true;
        }
    }

    document.addEventListener('keydown', (event) => {
        const modal = document.getElementById('forceDeleteProductModal');
        if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeForceDeleteProductModal();
        }
    });
</script>
@endsection
