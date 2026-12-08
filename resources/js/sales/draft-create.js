import {
    calculateOrderPreview,
    supportsBigInt,
} from './decimal-calculator';
import { initBranchWorkUnitLookup } from './work-unit-lookup';

function escapeText(value) {
    return String(value ?? '');
}

export function initSaleDraftCreatePage(root) {
    const catalogRaw = root.dataset.products || '[]';
    const initialItemsRaw = root.dataset.initialItems || '[]';
    const lookupUrl = root.dataset.workUnitsUrl || '';
    const initialWorkUnitId = root.dataset.initialWorkUnitId || '';

    let products = [];
    let initialItems = [];
    try {
        products = JSON.parse(catalogRaw);
        initialItems = JSON.parse(initialItemsRaw);
    } catch {
        products = [];
        initialItems = [];
    }

    const productMap = new Map(products.map((p) => [String(p.id), p]));

    const form = document.getElementById('createDraftForm');
    const branchSelect = document.getElementById('branch_id');
    const workUnitSelect = document.getElementById('work_unit_id');
    const lookupStatus = document.getElementById('work_unit_lookup_status');
    const itemsContainer = document.getElementById('draftItemsContainer');
    const emptyItemsState = document.getElementById('draftItemsEmpty');
    const addItemBtn = document.getElementById('btnAddDraftItem');
    const duplicateBanner = document.getElementById('duplicateProductAlert');
    const bigIntNotice = document.getElementById('bigIntSupportAlert');
    const summarySellingEl = document.getElementById('summaryTotalSelling');
    const summaryCoopEl = document.getElementById('summaryTotalCooperative');
    const summaryFeeEl = document.getElementById('summaryTotalFee');
    const summaryCountEl = document.getElementById('summaryItemCount');
    const submitBtn = document.getElementById('btnSubmitDraft');

    if (!supportsBigInt() && bigIntNotice) {
        bigIntNotice.classList.remove('hidden');
    }

    initBranchWorkUnitLookup({
        branchSelect,
        workUnitSelect,
        statusBox: lookupStatus,
        lookupUrl,
        initialSelectedWorkUnitId: initialWorkUnitId,
    });

    let nextIndex = 0;

    function buildProductSelectOptions(selectedId) {
        const fragment = document.createDocumentFragment();
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '-- Pilih Produk / Layanan Aktif --';
        fragment.appendChild(placeholder);

        for (const product of products) {
            const opt = document.createElement('option');
            opt.value = String(product.id);
            const codePrefix = product.code ? `[${product.code}] ` : '';
            const typeLabel = product.type === 'service' ? 'Jasa' : 'Barang';
            opt.textContent = `${codePrefix}${product.name} (${typeLabel} · ${product.unit_name})`;
            if (String(selectedId) === String(product.id)) {
                opt.selected = true;
            }
            fragment.appendChild(opt);
        }

        return fragment;
    }

    function getRows() {
        return Array.from(itemsContainer.querySelectorAll('[data-item-row]'));
    }

    function syncRowIndexesAndProductLocks() {
        const rows = getRows();
        const selectedIds = new Map();
        const duplicateNames = [];

        rows.forEach((row, pos) => {
            const idxEl = row.querySelector('[data-row-number]');
            if (idxEl) idxEl.textContent = `#${pos + 1}`;

            const select = row.querySelector('[data-field="product_id"]');
            const productId = select ? select.value : '';
            if (productId) {
                if (selectedIds.has(productId)) {
                    const p = productMap.get(productId);
                    duplicateNames.push(p ? p.name : `Produk #${productId}`);
                } else {
                    selectedIds.set(productId, true);
                }
            }
        });

        // Nonaktifkan produk yang sudah terpilih pada baris lain agar mencegah duplikasi
        rows.forEach((row) => {
            const select = row.querySelector('[data-field="product_id"]');
            if (!select) return;
            const currentVal = select.value;
            for (const opt of select.options) {
                if (!opt.value) continue;
                opt.disabled = opt.value !== currentVal && selectedIds.has(opt.value);
            }
        });

        if (duplicateBanner) {
            if (duplicateNames.length > 0) {
                duplicateBanner.textContent = `Produk duplikat terdeteksi (${duplicateNames.join(', ')}). Setiap produk hanya boleh muncul satu kali per lembar Bon.`;
                duplicateBanner.classList.remove('hidden');
            } else {
                duplicateBanner.textContent = '';
                duplicateBanner.classList.add('hidden');
            }
        }

        if (emptyItemsState) {
            emptyItemsState.classList.toggle('hidden', rows.length > 0);
        }

        if (summaryCountEl) {
            summaryCountEl.textContent = String(rows.length);
        }
    }

    function updateProductMetaBadge(row) {
        const select = row.querySelector('[data-field="product_id"]');
        const badge = row.querySelector('[data-product-meta]');
        const unitLabel = row.querySelector('[data-unit-label]');
        if (!select || !badge) return;

        const product = productMap.get(select.value);
        badge.replaceChildren();

        if (!product) {
            const span = document.createElement('span');
            span.className = 'text-[11px] text-slate-400';
            span.textContent = 'Pilih produk untuk melihat tipe & satuan';
            badge.appendChild(span);
            if (unitLabel) unitLabel.textContent = 'Satuan';
            return;
        }

        const typePill = document.createElement('span');
        typePill.className = product.type === 'service'
            ? 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200'
            : 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200';
        typePill.textContent = product.type === 'service' ? 'Jasa (Non-Stok)' : 'Barang Fisik';

        const unitPill = document.createElement('span');
        unitPill.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-50 text-slate-600 border border-slate-200';
        unitPill.textContent = `Satuan: ${escapeText(product.unit_name)}`;

        badge.appendChild(typePill);
        badge.appendChild(unitPill);

        if (unitLabel) {
            unitLabel.textContent = product.unit_symbol || product.unit_name;
        }
    }

    function recalculatePreview() {
        const rows = getRows();
        const payloadItems = rows.map((row) => ({
            quantity: row.querySelector('[data-field="quantity"]')?.value ?? '',
            selling_price: row.querySelector('[data-field="selling_price"]')?.value ?? '',
            cooperative_price: row.querySelector('[data-field="cooperative_price"]')?.value ?? '',
        }));

        const orderRes = calculateOrderPreview(payloadItems);

        rows.forEach((row, i) => {
            const res = orderRes.itemResults[i];
            const errEl = row.querySelector('[data-row-error]');
            const subSellEl = row.querySelector('[data-preview-sub-selling]');
            const subCoopEl = row.querySelector('[data-preview-sub-coop]');
            const subFeeEl = row.querySelector('[data-preview-sub-fee]');
            const feeUnitEl = row.querySelector('[data-preview-fee-unit]');

            if (!res || res.empty) {
                if (errEl) {
                    errEl.textContent = '';
                    errEl.classList.add('hidden');
                }
                if (subSellEl) subSellEl.textContent = '—';
                if (subCoopEl) subCoopEl.textContent = '—';
                if (subFeeEl) subFeeEl.textContent = '—';
                if (feeUnitEl) feeUnitEl.textContent = '—';
                return;
            }

            if (!res.ok) {
                if (errEl) {
                    errEl.textContent = res.error || 'Input nominal item belum valid.';
                    errEl.classList.remove('hidden');
                }
                if (subSellEl) subSellEl.textContent = '—';
                if (subCoopEl) subCoopEl.textContent = '—';
                if (subFeeEl) subFeeEl.textContent = '—';
                if (feeUnitEl) feeUnitEl.textContent = '—';
                return;
            }

            if (errEl) {
                errEl.textContent = '';
                errEl.classList.add('hidden');
            }
            if (subSellEl) subSellEl.textContent = res.formatted.subtotalSelling;
            if (subCoopEl) subCoopEl.textContent = res.formatted.subtotalCooperative;
            if (subFeeEl) subFeeEl.textContent = res.formatted.subtotalFee;
            if (feeUnitEl) feeUnitEl.textContent = res.formatted.feeUnit;
        });

        if (summarySellingEl) summarySellingEl.textContent = orderRes.totals.formatted.totalSelling;
        if (summaryCoopEl) summaryCoopEl.textContent = orderRes.totals.formatted.totalCooperative;
        if (summaryFeeEl) summaryFeeEl.textContent = orderRes.totals.formatted.totalFee;
    }

    function addItemRow(initial = {}) {
        const index = nextIndex++;
        const card = document.createElement('div');
        card.setAttribute('data-item-row', String(index));
        card.className = 'p-4 sm:p-5 rounded-2xl border border-slate-200/80 bg-white shadow-xs space-y-4';

        card.innerHTML = `
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-mono text-xs font-bold" data-row-number>#1</span>
                    <div class="flex flex-wrap items-center gap-1.5" data-product-meta></div>
                </div>
                <button type="button" data-remove-row class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 hover:bg-rose-100 transition">
                    Hapus Item
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4">
                <div class="md:col-span-5">
                    <label for="item_product_${index}" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Produk / Layanan <span class="text-rose-500">*</span>
                    </label>
                    <select id="item_product_${index}" name="items[${index}][product_id]" required data-field="product_id"
                        class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"></select>
                </div>

                <div class="md:col-span-2">
                    <label for="item_qty_${index}" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Qty (<span data-unit-label>Satuan</span>) <span class="text-rose-500">*</span>
                    </label>
                    <input id="item_qty_${index}" type="text" inputmode="numeric" pattern="\\d+" name="items[${index}][quantity]" required
                        data-field="quantity" placeholder="1"
                        class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>

                <div class="md:col-span-2">
                    <label for="item_sell_${index}" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Harga BNI <span class="text-rose-500">*</span>
                    </label>
                    <input id="item_sell_${index}" type="text" inputmode="decimal" name="items[${index}][selling_price]" required
                        data-field="selling_price" placeholder="50000.00"
                        class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>

                <div class="md:col-span-3">
                    <label for="item_coop_${index}" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Harga Koperasi <span class="text-rose-500">*</span>
                    </label>
                    <input id="item_coop_${index}" type="text" inputmode="decimal" name="items[${index}][cooperative_price]" required
                        data-field="cooperative_price" placeholder="40000.00"
                        class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>

                <div class="md:col-span-12">
                    <label for="item_notes_${index}" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Catatan Item (Opsional)
                    </label>
                    <input id="item_notes_${index}" type="text" name="items[${index}][notes]" maxlength="500" data-field="notes"
                        placeholder="Keterangan tambahan baris item ini (opsional)"
                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>
            </div>

            <div class="hidden p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium" data-row-error></div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3 rounded-xl bg-slate-50/90 border border-slate-100 text-xs">
                <div>
                    <span class="text-[11px] text-slate-400 block">Fee / Satuan (Pratinjau)</span>
                    <span class="font-semibold text-teal-700 tabular-nums" data-preview-fee-unit>—</span>
                </div>
                <div class="text-right sm:text-left">
                    <span class="text-[11px] text-slate-400 block">Subtotal BNI</span>
                    <span class="font-bold text-slate-900 tabular-nums" data-preview-sub-selling>—</span>
                </div>
                <div>
                    <span class="text-[11px] text-slate-400 block">Subtotal Koperasi</span>
                    <span class="font-semibold text-slate-800 tabular-nums" data-preview-sub-coop>—</span>
                </div>
                <div class="text-right">
                    <span class="text-[11px] text-slate-400 block">Subtotal Fee KOP</span>
                    <span class="font-bold text-teal-700 tabular-nums" data-preview-sub-fee>—</span>
                </div>
            </div>
        `;

        const selectEl = card.querySelector('[data-field="product_id"]');
        selectEl.appendChild(buildProductSelectOptions(initial.product_id ?? ''));

        const qtyEl = card.querySelector('[data-field="quantity"]');
        const sellEl = card.querySelector('[data-field="selling_price"]');
        const coopEl = card.querySelector('[data-field="cooperative_price"]');
        const notesEl = card.querySelector('[data-field="notes"]');

        if (initial.quantity !== undefined && initial.quantity !== null) qtyEl.value = String(initial.quantity);
        if (initial.selling_price !== undefined && initial.selling_price !== null) sellEl.value = String(initial.selling_price);
        if (initial.cooperative_price !== undefined && initial.cooperative_price !== null) coopEl.value = String(initial.cooperative_price);
        if (initial.notes !== undefined && initial.notes !== null) notesEl.value = String(initial.notes);

        selectEl.addEventListener('change', () => {
            updateProductMetaBadge(card);
            syncRowIndexesAndProductLocks();
            recalculatePreview();
        });

        [qtyEl, sellEl, coopEl].forEach((input) => {
            input.addEventListener('input', recalculatePreview);
        });

        card.querySelector('[data-remove-row]').addEventListener('click', () => {
            const productSelect = card.querySelector('[data-field="product_id"]');
            const selectedOption = productSelect?.selectedOptions?.[0];
            const productLabel = selectedOption && productSelect?.value
                ? selectedOption.textContent?.trim()
                : 'baris item ini';

            const removeRow = () => {
                card.remove();
                syncRowIndexesAndProductLocks();
                recalculatePreview();
            };

            if (typeof window.KoperasiConfirm?.open === 'function') {
                window.KoperasiConfirm.open({
                    title: 'Hapus Baris Item Draft?',
                    message: `Hapus ${productLabel} dari daftar rincian draft Bon?`,
                    consequence: 'Baris item akan dihapus dari formulir draft ini sebelum disimpan.',
                    confirmLabel: 'Ya, Hapus Item',
                    cancelLabel: 'Batal',
                    variant: 'danger',
                    onConfirm: removeRow,
                });
                return;
            }

            removeRow();
        });

        itemsContainer.appendChild(card);
        updateProductMetaBadge(card);
        syncRowIndexesAndProductLocks();
        recalculatePreview();
    }

    if (addItemBtn) {
        addItemBtn.addEventListener('click', () => addItemRow({}));
    }

    if (form && submitBtn) {
        form.addEventListener('submit', (event) => {
            const rows = getRows();
            const seen = new Set();
            for (const row of rows) {
                const pid = row.querySelector('[data-field="product_id"]')?.value;
                if (pid) {
                    if (seen.has(pid)) {
                        event.preventDefault();
                        syncRowIndexesAndProductLocks();
                        duplicateBanner?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        return;
                    }
                    seen.add(pid);
                }
            }

            if (submitBtn.dataset.submitting === '1') {
                event.preventDefault();
                return;
            }

            submitBtn.dataset.submitting = '1';
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan Draft...';
        });
    }

    if (Array.isArray(initialItems) && initialItems.length > 0) {
        for (const item of initialItems) {
            addItemRow(item);
        }
    } else {
        syncRowIndexesAndProductLocks();
        recalculatePreview();
    }
}
