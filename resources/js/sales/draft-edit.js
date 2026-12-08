import {
    calculateItemPreview,
    calculateOrderPreview,
    formatMinorToRupiah,
    parseDecimalToMinorUnits,
    supportsBigInt,
} from './decimal-calculator';
import { initBranchWorkUnitLookup } from './work-unit-lookup';

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function showFeedbackBanner(el, type, message) {
    if (!el) return;
    el.className = 'p-3.5 rounded-xl border text-xs font-medium';
    el.textContent = message || '';

    if (!message) {
        el.classList.add('hidden');
        return;
    }

    if (type === 'success') {
        el.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
    } else if (type === 'warning') {
        el.classList.add('bg-amber-50', 'border-amber-200', 'text-amber-900');
    } else {
        el.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-800');
    }
}

function extractErrorMessage(payload, fallbackMessage) {
    if (payload?.errors && typeof payload.errors === 'object') {
        const firstGroup = Object.values(payload.errors)[0];
        if (Array.isArray(firstGroup) && firstGroup.length > 0) {
            return String(firstGroup[0]);
        }
    }

    return payload?.message || fallbackMessage;
}

function formatServerCurrency(decimalStr) {
    if (decimalStr === null || decimalStr === undefined || decimalStr === '') {
        return '—';
    }
    const parsed = parseDecimalToMinorUnits(String(decimalStr));
    if (parsed.ok) {
        return formatMinorToRupiah(parsed.minor);
    }
    return String(decimalStr);
}

export function initSaleDraftEditPage(root) {
    const saleId = root.dataset.saleId;
    const headerUpdateUrl = root.dataset.headerUpdateUrl;
    const saleShowJsonUrl = root.dataset.saleShowUrl;
    const itemStoreUrl = root.dataset.itemStoreUrl;
    const lookupUrl = root.dataset.workUnitsUrl || '';
    const initialWorkUnitId = root.dataset.initialWorkUnitId || '';

    let products = [];
    try {
        products = JSON.parse(root.dataset.products || '[]');
    } catch {
        products = [];
    }

    const headerForm = document.getElementById('editHeaderForm');
    const headerBtn = document.getElementById('btnSaveHeader');
    const headerFeedback = document.getElementById('headerFeedbackBanner');
    const branchSelect = document.getElementById('branch_id');
    const workUnitSelect = document.getElementById('work_unit_id');
    const lookupStatus = document.getElementById('work_unit_lookup_status');

    const itemList = document.getElementById('editItemsList');
    const emptyItemsState = document.getElementById('editItemsEmpty');
    const itemGlobalFeedback = document.getElementById('itemGlobalFeedbackBanner');
    const bigIntNotice = document.getElementById('bigIntSupportAlert');

    const newItemForm = document.getElementById('newItemForm');
    const newItemProduct = document.getElementById('new_item_product_id');
    const newItemQty = document.getElementById('new_item_quantity');
    const newItemSell = document.getElementById('new_item_selling_price');
    const newItemCoop = document.getElementById('new_item_cooperative_price');
    const newItemNotes = document.getElementById('new_item_notes');
    const newItemBtn = document.getElementById('btnAddNewItem');
    const newItemFeedback = document.getElementById('newItemFeedbackBanner');
    const newItemSubSell = document.getElementById('newItemPreviewSubSelling');
    const newItemSubCoop = document.getElementById('newItemPreviewSubCoop');
    const newItemSubFee = document.getElementById('newItemPreviewSubFee');
    const newItemFeeUnit = document.getElementById('newItemPreviewFeeUnit');
    const newItemError = document.getElementById('newItemPreviewError');

    const serverTotalSellingEl = document.getElementById('serverTotalSelling');
    const serverTotalCoopEl = document.getElementById('serverTotalCooperative');
    const serverTotalFeeEl = document.getElementById('serverTotalFee');
    const serverItemCountEl = document.getElementById('serverItemCount');
    const previewTotalSellingEl = document.getElementById('previewTotalSelling');
    const previewTotalCoopEl = document.getElementById('previewTotalCooperative');
    const previewTotalFeeEl = document.getElementById('previewTotalFee');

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

    function getExistingCards() {
        return Array.from(itemList.querySelectorAll('[data-existing-item-card]'));
    }

    function refreshEmptyAndProductLocks() {
        const cards = getExistingCards();
        const usedProductIds = new Set(
            cards.map((c) => c.querySelector('[data-field="product_id"]')?.value).filter(Boolean)
        );

        if (emptyItemsState) {
            emptyItemsState.classList.toggle('hidden', cards.length > 0);
        }
        if (serverItemCountEl) {
            serverItemCountEl.textContent = String(cards.length);
        }

        // Nonaktifkan produk yang sudah ada pada form Tambah Item Baru
        if (newItemProduct) {
            for (const opt of newItemProduct.options) {
                if (!opt.value) continue;
                opt.disabled = usedProductIds.has(opt.value);
            }
            if (newItemProduct.value && usedProductIds.has(newItemProduct.value)) {
                newItemProduct.value = '';
            }
        }

        // Nonaktifkan produk milik item lain di tiap dropdown existing item
        for (const card of cards) {
            const select = card.querySelector('[data-field="product_id"]');
            if (!select) continue;
            const currentVal = select.value;
            for (const opt of select.options) {
                if (!opt.value) continue;
                opt.disabled = opt.value !== currentVal && usedProductIds.has(opt.value);
            }
        }
    }

    function updateServerTotalsDisplay(saleData) {
        if (!saleData) return;
        if (serverTotalSellingEl) serverTotalSellingEl.textContent = formatServerCurrency(saleData.total_selling_amount);
        if (serverTotalCoopEl) serverTotalCoopEl.textContent = formatServerCurrency(saleData.total_cooperative_amount);
        if (serverTotalFeeEl) serverTotalFeeEl.textContent = formatServerCurrency(saleData.total_fee_amount);
    }

    async function syncServerSaleSummary() {
        if (!saleShowJsonUrl) return;
        const response = await fetch(saleShowJsonUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        if (!response.ok) return;
        const payload = await response.json().catch(() => ({}));
        if (payload?.data) {
            updateServerTotalsDisplay(payload.data);
        }
    }

    function recalculateEditPreviews() {
        const cards = getExistingCards();
        const itemInputs = cards.map((card) => ({
            quantity: card.querySelector('[data-field="quantity"]')?.value ?? '',
            selling_price: card.querySelector('[data-field="selling_price"]')?.value ?? '',
            cooperative_price: card.querySelector('[data-field="cooperative_price"]')?.value ?? '',
        }));

        const orderRes = calculateOrderPreview(itemInputs);
        cards.forEach((card, idx) => {
            const res = orderRes.itemResults[idx];
            const errEl = card.querySelector('[data-row-preview-error]');
            const subSell = card.querySelector('[data-row-preview-sub-selling]');
            const subCoop = card.querySelector('[data-row-preview-sub-coop]');
            const subFee = card.querySelector('[data-row-preview-sub-fee]');
            const feeUnit = card.querySelector('[data-row-preview-fee-unit]');

            if (!res || !res.ok) {
                if (errEl) {
                    errEl.textContent = res?.error || 'Input baris tidak valid.';
                    errEl.classList.remove('hidden');
                }
                if (subSell) subSell.textContent = '—';
                if (subCoop) subCoop.textContent = '—';
                if (subFee) subFee.textContent = '—';
                if (feeUnit) feeUnit.textContent = '—';
                return;
            }

            if (errEl) {
                errEl.textContent = '';
                errEl.classList.add('hidden');
            }
            if (subSell) subSell.textContent = res.formatted.subtotalSelling;
            if (subCoop) subCoop.textContent = res.formatted.subtotalCooperative;
            if (subFee) subFee.textContent = res.formatted.subtotalFee;
            if (feeUnit) feeUnit.textContent = res.formatted.feeUnit;
        });

        if (previewTotalSellingEl) previewTotalSellingEl.textContent = orderRes.totals.formatted.totalSelling;
        if (previewTotalCoopEl) previewTotalCoopEl.textContent = orderRes.totals.formatted.totalCooperative;
        if (previewTotalFeeEl) previewTotalFeeEl.textContent = orderRes.totals.formatted.totalFee;
    }

    function recalculateNewItemPreview() {
        if (!newItemForm) return;
        const res = calculateItemPreview({
            quantity: newItemQty?.value ?? '',
            selling_price: newItemSell?.value ?? '',
            cooperative_price: newItemCoop?.value ?? '',
        });

        if (res.empty) {
            newItemError?.classList.add('hidden');
            if (newItemSubSell) newItemSubSell.textContent = '—';
            if (newItemSubCoop) newItemSubCoop.textContent = '—';
            if (newItemSubFee) newItemSubFee.textContent = '—';
            if (newItemFeeUnit) newItemFeeUnit.textContent = '—';
            return;
        }

        if (!res.ok) {
            if (newItemError) {
                newItemError.textContent = res.error || 'Input nominal tidak valid.';
                newItemError.classList.remove('hidden');
            }
            if (newItemSubSell) newItemSubSell.textContent = '—';
            if (newItemSubCoop) newItemSubCoop.textContent = '—';
            if (newItemSubFee) newItemSubFee.textContent = '—';
            if (newItemFeeUnit) newItemFeeUnit.textContent = '—';
            return;
        }

        newItemError?.classList.add('hidden');
        if (newItemSubSell) newItemSubSell.textContent = res.formatted.subtotalSelling;
        if (newItemSubCoop) newItemSubCoop.textContent = res.formatted.subtotalCooperative;
        if (newItemSubFee) newItemSubFee.textContent = res.formatted.subtotalFee;
        if (newItemFeeUnit) newItemFeeUnit.textContent = res.formatted.feeUnit;
    }

    function attachExistingCardListeners(card) {
        const saveBtn = card.querySelector('[data-save-item]');
        const deleteBtn = card.querySelector('[data-delete-item]');
        const cardFeedback = card.querySelector('[data-card-feedback]');
        const selectEl = card.querySelector('[data-field="product_id"]');
        const qtyEl = card.querySelector('[data-field="quantity"]');
        const sellEl = card.querySelector('[data-field="selling_price"]');
        const coopEl = card.querySelector('[data-field="cooperative_price"]');
        const notesEl = card.querySelector('[data-field="notes"]');
        const updateUrl = card.dataset.updateUrl;
        const deleteUrl = card.dataset.deleteUrl;

        selectEl?.addEventListener('change', () => {
            refreshEmptyAndProductLocks();
            recalculateEditPreviews();
        });

        [qtyEl, sellEl, coopEl].forEach((input) => {
            input?.addEventListener('input', recalculateEditPreviews);
        });

        saveBtn?.addEventListener('click', async () => {
            if (saveBtn.disabled) return;
            saveBtn.disabled = true;
            const prevText = saveBtn.textContent;
            saveBtn.textContent = 'Menyimpan...';
            showFeedbackBanner(cardFeedback, 'warning', '');

            try {
                const response = await fetch(updateUrl, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        product_id: Number.parseInt(selectEl.value, 10) || selectEl.value,
                        quantity: qtyEl.value.trim(),
                        selling_price: sellEl.value.trim(),
                        cooperative_price: coopEl.value.trim(),
                        notes: notesEl.value.trim() === '' ? null : notesEl.value.trim(),
                    }),
                });

                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    showFeedbackBanner(
                        cardFeedback,
                        'error',
                        extractErrorMessage(payload, 'Gagal memperbarui item. Perubahan belum disimpan ke server.')
                    );
                    return;
                }

                if (payload?.data) {
                    const updated = payload.data;
                    const nameTitle = card.querySelector('[data-snapshot-title]');
                    if (nameTitle) nameTitle.textContent = updated.item_name_snapshot;
                    qtyEl.value = String(updated.quantity);
                    sellEl.value = String(updated.selling_price);
                    coopEl.value = String(updated.cooperative_price);
                }

                await syncServerSaleSummary();
                refreshEmptyAndProductLocks();
                recalculateEditPreviews();
                showFeedbackBanner(cardFeedback, 'success', payload.message || 'Item berhasil diperbarui pada server.');
            } catch {
                showFeedbackBanner(cardFeedback, 'error', 'Koneksi ke server terputus saat memperbarui item.');
            } finally {
                saveBtn.disabled = false;
                saveBtn.textContent = prevText;
            }
        });

        const executeDeleteItem = async () => {
            if (deleteBtn.disabled) return;

            deleteBtn.disabled = true;
            const prevText = deleteBtn.textContent;
            deleteBtn.textContent = 'Menghapus...';

            try {
                const response = await fetch(deleteUrl, {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const errMsg = extractErrorMessage(payload, 'Gagal menghapus item dari server.');
                    showFeedbackBanner(cardFeedback, 'error', errMsg);
                    deleteBtn.disabled = false;
                    deleteBtn.textContent = prevText;
                    throw new Error(errMsg);
                }

                if (payload?.data) {
                    updateServerTotalsDisplay(payload.data);
                } else {
                    await syncServerSaleSummary();
                }

                card.remove();
                refreshEmptyAndProductLocks();
                recalculateEditPreviews();
                showFeedbackBanner(itemGlobalFeedback, 'success', payload.message || 'Item berhasil dihapus dari server.');
            } catch (error) {
                if (card.isConnected) {
                    const message = error instanceof Error && error.message
                        ? error.message
                        : 'Koneksi terputus saat menghapus item.';
                    showFeedbackBanner(cardFeedback, 'error', message);
                    deleteBtn.disabled = false;
                    deleteBtn.textContent = prevText;
                    throw error instanceof Error ? error : new Error(message);
                }
            }
        };

        deleteBtn?.addEventListener('click', () => {
            if (deleteBtn.disabled) return;

            const itemTitle = card.querySelector('[data-snapshot-title]')?.textContent?.trim() || 'item ini';

            if (typeof window.KoperasiConfirm?.open === 'function') {
                window.KoperasiConfirm.open({
                    title: `Hapus Item "${itemTitle}"?`,
                    message: 'Item ini akan langsung dihapus dari draft Bon di server.',
                    consequence: 'Subtotal baris dan total nominal draft Bon di server akan diperbarui setelah penghapusan berhasil.',
                    confirmLabel: 'Ya, Hapus Item',
                    cancelLabel: 'Batal',
                    loadingLabel: 'Menghapus Item...',
                    variant: 'danger',
                    onConfirm: executeDeleteItem,
                });
                return;
            }

            executeDeleteItem().catch(() => {});
        });
    }

    function createServerBackedItemCard(item) {
        const card = document.createElement('div');
        card.setAttribute('data-existing-item-card', String(item.id));
        card.dataset.updateUrl = `/sales/${saleId}/items/${item.id}`;
        card.dataset.deleteUrl = `/sales/${saleId}/items/${item.id}`;
        card.className = 'p-4 sm:p-5 rounded-2xl border border-slate-200/80 bg-white shadow-xs space-y-4';

        card.innerHTML = `
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <span class="font-bold text-sm text-slate-900 break-words" data-snapshot-title></span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Tersimpan di Server
                    </span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" data-save-item class="inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs font-semibold text-white bg-teal-600 hover:bg-teal-700 transition">
                        Simpan Item
                    </button>
                    <button type="button" data-delete-item class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 hover:bg-rose-100 transition">
                        Hapus
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4">
                <div class="md:col-span-5">
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">Produk / Layanan</label>
                    <select data-field="product_id" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition"></select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">Qty</label>
                    <input type="text" inputmode="numeric" data-field="quantity" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">Harga BNI</label>
                    <input type="text" inputmode="decimal" data-field="selling_price" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">Harga Koperasi</label>
                    <input type="text" inputmode="decimal" data-field="cooperative_price" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-900 tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>
                <div class="md:col-span-12">
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 mb-1">Catatan Item</label>
                    <input type="text" maxlength="500" data-field="notes" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition">
                </div>
            </div>

            <div class="hidden" data-card-feedback></div>
            <div class="hidden p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium" data-row-preview-error></div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3 rounded-xl bg-slate-50/90 border border-slate-100 text-xs">
                <div>
                    <span class="text-[11px] text-slate-400 block">Fee / Satuan</span>
                    <span class="font-semibold text-teal-700 tabular-nums" data-row-preview-fee-unit>—</span>
                </div>
                <div class="text-right sm:text-left">
                    <span class="text-[11px] text-slate-400 block">Subtotal BNI</span>
                    <span class="font-bold text-slate-900 tabular-nums" data-row-preview-sub-selling>—</span>
                </div>
                <div>
                    <span class="text-[11px] text-slate-400 block">Subtotal Koperasi</span>
                    <span class="font-semibold text-slate-800 tabular-nums" data-row-preview-sub-coop>—</span>
                </div>
                <div class="text-right">
                    <span class="text-[11px] text-slate-400 block">Subtotal Fee KOP</span>
                    <span class="font-bold text-teal-700 tabular-nums" data-row-preview-sub-fee>—</span>
                </div>
            </div>
        `;

        card.querySelector('[data-snapshot-title]').textContent = item.item_name_snapshot || `Item #${item.id}`;
        const selectEl = card.querySelector('[data-field="product_id"]');
        for (const p of products) {
            const opt = document.createElement('option');
            opt.value = String(p.id);
            const codePrefix = p.code ? `[${p.code}] ` : '';
            const typeLabel = p.type === 'service' ? 'Jasa' : 'Barang';
            opt.textContent = `${codePrefix}${p.name} (${typeLabel} · ${p.unit_name})`;
            if (String(p.id) === String(item.product_id)) {
                opt.selected = true;
            }
            selectEl.appendChild(opt);
        }

        card.querySelector('[data-field="quantity"]').value = String(item.quantity);
        card.querySelector('[data-field="selling_price"]').value = String(item.selling_price);
        card.querySelector('[data-field="cooperative_price"]').value = String(item.cooperative_price);
        card.querySelector('[data-field="notes"]').value = item.notes ? String(item.notes) : '';

        attachExistingCardListeners(card);
        return card;
    }

    // Attach listeners to server-rendered existing item cards
    getExistingCards().forEach((card) => attachExistingCardListeners(card));
    refreshEmptyAndProductLocks();
    recalculateEditPreviews();

    // Header update via PATCH JSON
    if (headerForm && headerUpdateUrl) {
        headerForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (headerBtn.disabled) return;

            headerBtn.disabled = true;
            const prevText = headerBtn.textContent;
            headerBtn.textContent = 'Menyimpan Header...';
            showFeedbackBanner(headerFeedback, 'warning', '');

            const formData = new FormData(headerForm);
            const rawBranch = String(formData.get('branch_id') ?? '').trim();
            const rawUnit = String(formData.get('work_unit_id') ?? '').trim();
            const rawTxAt = String(formData.get('transaction_at') ?? '').trim();
            const rawPic = String(formData.get('pic_name') ?? '').trim();
            const rawPhys = String(formData.get('physical_bon_number') ?? '').trim();
            const rawNotes = String(formData.get('notes') ?? '').trim();

            const payload = {
                transaction_date: String(formData.get('transaction_date') ?? '').trim(),
                transaction_at: rawTxAt === '' ? null : rawTxAt,
                branch_id: rawBranch === '' ? null : Number.parseInt(rawBranch, 10),
                work_unit_id: rawUnit === '' ? null : Number.parseInt(rawUnit, 10),
                pic_name: rawPic === '' ? null : rawPic,
                physical_bon_number: rawPhys === '' ? null : rawPhys,
                notes: rawNotes === '' ? null : rawNotes,
            };

            try {
                const response = await fetch(headerUpdateUrl, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(payload),
                });

                const resPayload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    showFeedbackBanner(
                        headerFeedback,
                        'error',
                        extractErrorMessage(resPayload, 'Gagal memperbarui header draft Bon.')
                    );
                    return;
                }

                showFeedbackBanner(
                    headerFeedback,
                    'success',
                    resPayload.message || 'Header draft Bon berhasil disimpan di server.'
                );
            } catch {
                showFeedbackBanner(headerFeedback, 'error', 'Koneksi terputus saat menyimpan perubahan header.');
            } finally {
                headerBtn.disabled = false;
                headerBtn.textContent = prevText;
            }
        });
    }

    // New item preview & submit via POST /sales/{sale}/items
    [newItemQty, newItemSell, newItemCoop].forEach((input) => {
        input?.addEventListener('input', recalculateNewItemPreview);
    });

    if (newItemForm && itemStoreUrl) {
        newItemForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (newItemBtn.disabled) return;

            newItemBtn.disabled = true;
            const prevText = newItemBtn.textContent;
            newItemBtn.textContent = 'Menambahkan Item...';
            showFeedbackBanner(newItemFeedback, 'warning', '');

            try {
                const response = await fetch(itemStoreUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        product_id: Number.parseInt(newItemProduct.value, 10) || newItemProduct.value,
                        quantity: newItemQty.value.trim(),
                        selling_price: newItemSell.value.trim(),
                        cooperative_price: newItemCoop.value.trim(),
                        notes: newItemNotes.value.trim() === '' ? null : newItemNotes.value.trim(),
                    }),
                });

                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    showFeedbackBanner(
                        newItemFeedback,
                        'error',
                        extractErrorMessage(payload, 'Gagal menambahkan item baru. Data draft sebelumnya tetap terjaga.')
                    );
                    return;
                }

                if (payload?.data) {
                    const card = createServerBackedItemCard(payload.data);
                    itemList.appendChild(card);
                }

                newItemForm.reset();
                recalculateNewItemPreview();
                await syncServerSaleSummary();
                refreshEmptyAndProductLocks();
                recalculateEditPreviews();
                showFeedbackBanner(newItemFeedback, 'success', payload.message || 'Item berhasil ditambahkan dan disimpan.');
            } catch {
                showFeedbackBanner(newItemFeedback, 'error', 'Koneksi terputus saat menambahkan item baru.');
            } finally {
                newItemBtn.disabled = false;
                newItemBtn.textContent = prevText;
            }
        });
    }
}
