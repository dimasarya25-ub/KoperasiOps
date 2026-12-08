@extends('layouts.app')

@section('title', 'Daftar Invoice')

@section('content')
@php
    $hasActiveFilters = ($filters['q'] ?? '') !== ''
        || ($filters['invoice_number'] ?? '') !== ''
        || ($filters['status'] ?? '') !== ''
        || !empty($filters['branch_id'])
        || ($filters['date_from'] ?? '') !== ''
        || ($filters['date_to'] ?? '') !== '';
@endphp

<div class="space-y-6">
    <x-ui.page-header
        title="Daftar Invoice Penagihan"
        description="Pantau seluruh nota tagihan cabang BNI dengan status draft, terbit (issued), dan dibatalkan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Penagihan'],
            ['label' => 'Daftar Invoice'],
        ]"
        badge="TBD-07 Manual"
    >
        <x-slot:actions>
            <a href="{{ route('billing.candidates.index') }}" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition">
                Kandidat Tagihan
            </a>
            <a href="{{ route('billing.invoices.create') }}" class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/25 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buat Draft Invoice</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Summary Counts -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">
                {{ $hasActiveFilters ? 'Total Invoice (Terfilter)' : 'Total Invoice' }}
            </span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($summary['total'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500">dokumen</span>
            </div>
        </div>
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Draft</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-amber-700 tabular-nums">{{ number_format($summary['draft'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-amber-700 font-medium">belum terbit</span>
            </div>
        </div>
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Issued</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($summary['issued'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-emerald-700 font-medium">terbit resmi</span>
            </div>
        </div>
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 block">Cancelled</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-rose-700 tabular-nums">{{ number_format($summary['cancelled'] ?? 0, 0, ',', '.') }}</span>
                <span class="text-xs text-rose-700 font-medium">dibatalkan</span>
            </div>
        </div>
    </div>

    @if(isset($filterErrors) && $filterErrors->any())
        <x-ui.alert type="warning" title="Beberapa parameter filter tidak valid dan diabaikan:">
            <ul class="list-disc list-inside space-y-0.5 text-xs mt-1">
                @foreach($filterErrors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <!-- Filter Toolbar -->
    <x-ui.card
        title="Filter & Pencarian Invoice"
        description="Saring daftar nota tagihan berdasarkan status, cabang BNI, periode tanggal invoice, nomor nota, atau perihal."
    >
        <form method="GET" action="{{ route('billing.invoices.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label for="status" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Status</label>
                <select id="status" name="status" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                    <option value="">Semua Status</option>
                    <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Draft</option>
                    <option value="issued" @selected(($filters['status'] ?? '') === 'issued')>Terbit (Issued)</option>
                    <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Dibatalkan</option>
                </select>
            </div>

            <div>
                <label for="branch_id" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Cabang BNI</label>
                <select id="branch_id" name="branch_id" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                    <option value="">Semua Cabang</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((int) ($filters['branch_id'] ?? 0) === (int) $branch->id)>
                            {{ $branch->name }}@if(!$branch->is_active) (Nonaktif)@endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="date_from" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Tanggal Awal</label>
                <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
            </div>

            <div>
                <label for="date_to" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Tanggal Akhir</label>
                <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
            </div>

            <div>
                <label for="q" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Cari Nomor / Perihal</label>
                <input id="q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="TLA/KSC/... / perihal" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 transition">
                    Filter
                </button>
                @if($hasActiveFilters)
                    <a href="{{ route('billing.invoices.index') }}" class="min-h-[40px] inline-flex items-center px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </x-ui.card>

    <!-- Tabel / Kartu Daftar Invoice -->
    <x-ui.card padding="p-0">
        @if($invoices->isEmpty())
            <x-ui.empty-state
                :type="$hasActiveFilters ? 'filtered' : 'empty'"
                :title="$hasActiveFilters ? 'Tidak ada invoice yang sesuai filter' : 'Belum ada invoice tercatat'"
                :description="$hasActiveFilters ? 'Coba ubah kata kunci pencarian, status, cabang BNI, atau rentang tanggal invoice.' : 'Daftar draft dan invoice resmi per cabang BNI akan tampil di halaman ini setelah draft dibuat.'"
                :action-url="$hasActiveFilters ? route('billing.invoices.index') : route('billing.invoices.create')"
                :action-label="$hasActiveFilters ? 'Reset Filter' : 'Buat Draft Invoice'"
            />
        @else
            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Nomor Invoice</th>
                            <th class="px-4 py-3 text-left">Cabang &amp; Unit Kerja</th>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-left">Bon &amp; Item</th>
                            <th class="px-4 py-3 text-right">Total Tagihan BNI</th>
                            <th class="px-4 py-3 text-right">Fee KOP</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($invoices as $inv)
                            @php
                                $bonNumbers = $inv->items->pluck('sale_number_snapshot')->filter()->unique()->values();
                                $bonCount = $inv->items->pluck('sale_id')->filter()->unique()->count();
                                $unitNames = $inv->items->pluck('work_unit_name_snapshot')->filter()->unique()->values();
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition align-top">
                                <td class="px-4 py-3.5">
                                    @if($inv->invoice_number)
                                        <a href="{{ route('billing.invoices.show', $inv->id) }}" class="font-mono font-semibold text-slate-900 hover:text-teal-700 transition">
                                            {{ $inv->invoice_number }}
                                        </a>
                                    @else
                                        <a href="{{ route('billing.invoices.show', $inv->id) }}" class="font-semibold text-amber-800 hover:text-amber-900 transition">
                                            Draft #{{ $inv->id }}
                                        </a>
                                        <div class="text-[11px] text-slate-400">Nomor belum terbit</div>
                                    @endif
                                    @if($inv->subject)
                                        <div class="text-xs text-slate-500 truncate max-w-[240px] mt-0.5">{{ $inv->subject }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 max-w-[240px]">
                                    <div class="font-medium text-slate-900 break-words">{{ $inv->branch_name_snapshot }}</div>
                                    @if($unitNames->isNotEmpty())
                                        <div class="text-xs text-slate-500 mt-0.5 break-words">
                                            Unit: {{ $unitNames->take(2)->implode(', ') }}@if($unitNames->count() > 2) (+{{ $unitNames->count() - 2 }})@endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">
                                    {{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '—' }}
                                </td>
                                <td class="px-4 py-3.5 text-slate-600 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800 tabular-nums">
                                        {{ number_format($bonCount, 0, ',', '.') }} Bon
                                    </div>
                                    <div class="text-[11px] text-slate-400 tabular-nums">
                                        {{ number_format($inv->items_count ?? 0, 0, ',', '.') }} item
                                    </div>
                                    @if($bonNumbers->isNotEmpty())
                                        <div class="text-[11px] font-mono text-slate-500 mt-0.5 truncate max-w-[180px]" title="{{ $bonNumbers->implode(', ') }}">
                                            {{ $bonNumbers->take(2)->implode(', ') }}@if($bonNumbers->count() > 2) +{{ $bonNumbers->count() - 2 }}@endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold text-slate-900 whitespace-nowrap">
                                    <x-billing.currency :value="$inv->total_selling_amount" />
                                </td>
                                <td class="px-4 py-3.5 text-right text-slate-700 whitespace-nowrap">
                                    <x-billing.currency :value="$inv->total_fee_amount" />
                                </td>
                                <td class="px-4 py-3.5 space-y-1 whitespace-nowrap">
                                    <x-billing.status-badge type="status" :value="$inv->status" />
                                    @if($inv->payment_status)
                                        <div>
                                            <x-billing.status-badge type="payment" :value="$inv->payment_status" />
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('billing.invoices.show', $inv->id) }}" class="inline-flex items-center justify-center min-h-[34px] px-3 py-1.5 rounded-lg text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200/80 hover:bg-teal-100 transition">
                                            Detail
                                        </a>
                                        @if($inv->status === 'draft')
                                            <a href="{{ route('billing.invoices.edit', $inv->id) }}" class="inline-flex items-center justify-center min-h-[34px] px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-700 bg-slate-100 border border-slate-200/80 hover:bg-slate-200 transition">
                                                Edit
                                            </a>
                                        @elseif($inv->status === 'issued')
                                            <a href="{{ route('billing.invoices.pdf', $inv->id) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center min-h-[34px] px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                                                PDF
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Responsive Cards -->
            <div class="md:hidden divide-y divide-slate-100">
                @foreach($invoices as $inv)
                    @php
                        $bonCount = $inv->items->pluck('sale_id')->filter()->unique()->count();
                        $unitNames = $inv->items->pluck('work_unit_name_snapshot')->filter()->unique()->values();
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                @if($inv->invoice_number)
                                    <p class="font-mono text-sm font-bold text-slate-900 break-all">{{ $inv->invoice_number }}</p>
                                @else
                                    <p class="text-sm font-bold text-amber-800">Draft #{{ $inv->id }}</p>
                                    <p class="text-[11px] text-slate-400">Nomor belum terbit</p>
                                @endif
                                @if($inv->subject)
                                    <p class="text-xs text-slate-500 mt-0.5 break-words">{{ $inv->subject }}</p>
                                @endif
                            </div>
                            <div class="flex flex-col items-end gap-1 shrink-0">
                                <x-billing.status-badge type="status" :value="$inv->status" />
                                @if($inv->payment_status)
                                    <x-billing.status-badge type="payment" :value="$inv->payment_status" />
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50/80 rounded-xl p-3 border border-slate-100">
                            <div>
                                <span class="text-[11px] text-slate-400 block">Cabang &amp; Unit</span>
                                <span class="font-semibold text-slate-800 block break-words">{{ $inv->branch_name_snapshot }}</span>
                                @if($unitNames->isNotEmpty())
                                    <span class="text-slate-500 block break-words">{{ $unitNames->take(2)->implode(', ') }}</span>
                                @endif
                            </div>
                            <div>
                                <span class="text-[11px] text-slate-400 block">Tanggal &amp; Jumlah</span>
                                <span class="font-medium text-slate-800 block">{{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '—' }}</span>
                                <span class="text-slate-500 tabular-nums block">{{ $bonCount }} Bon &middot; {{ $inv->items_count ?? 0 }} item</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-1">
                            <div>
                                <span class="text-[11px] text-slate-400 block">Total Tagihan BNI</span>
                                <x-billing.currency :value="$inv->total_selling_amount" class="text-sm font-bold text-slate-900" />
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if($inv->status === 'draft')
                                    <a href="{{ route('billing.invoices.edit', $inv->id) }}" class="inline-flex items-center justify-center min-h-[42px] px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 border border-slate-200 hover:bg-slate-200 transition">
                                        Edit
                                    </a>
                                @elseif($inv->status === 'issued')
                                    <a href="{{ route('billing.invoices.pdf', $inv->id) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center min-h-[42px] px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                                        PDF
                                    </a>
                                @endif
                                <a href="{{ route('billing.invoices.show', $inv->id) }}" class="inline-flex items-center justify-center min-h-[42px] px-4 py-2 rounded-xl text-xs font-semibold text-teal-700 bg-teal-50 border border-teal-200 hover:bg-teal-100 transition">
                                    Detail
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($invoices->hasPages())
                <x-slot:footer>
                    {{ $invoices->links() }}
                </x-slot:footer>
            @endif
        @endif
    </x-ui.card>
</div>
@endsection

