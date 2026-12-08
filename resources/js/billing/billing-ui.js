function parseDecimalToMinorUnits(value) {
    if (value === null || value === undefined || value === '') {
        return null;
    }
    const str = String(value).trim();
    if (!/^-?\d+(?:\.\d{1,2})?$/.test(str)) {
        return null;
    }
    const neg = str.startsWith('-');
    const unsigned = neg ? str.slice(1) : str;
    const [intPart, decPart = ''] = unsigned.split('.');
    const minor = BigInt(intPart) * 100n + BigInt(decPart.padEnd(2, '0'));
    return neg ? -minor : minor;
}

function formatMinorUnitsToRupiah(minor) {
    const neg = minor < 0n;
    const abs = neg ? -minor : minor;
    const intPart = (abs / 100n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    const decPart = (abs % 100n).toString().padStart(2, '0');
    return `${neg ? '-' : ''}Rp ${intPart},${decPart}`;
}

function bindLoadingSubmitForms(root = document) {
    root.querySelectorAll('form[data-billing-submit-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented || !form.checkValidity()) {
                return;
            }
            const btn = form.querySelector('button[type="submit"]');
            if (!btn || btn.dataset.submitted === 'true') {
                return;
            }
            btn.dataset.submitted = 'true';
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-wait');
            const label = btn.dataset.loadingText || 'Memproses...';
            btn.textContent = label;
        });
    });
}

export function initBillingCandidatesPage(root) {
    const form = root.querySelector('#candidate-selection-form');
    const errorBox = root.querySelector('#candidate-selection-error');
    const countEl = root.querySelector('#candidate-selected-count');
    const totalEl = root.querySelector('#candidate-selected-total');
    const branchInput = root.querySelector('#candidate-selected-branch-id');
    const checkboxes = Array.from(root.querySelectorAll('input[name="sale_ids[]"]'));

    const updateSummary = () => {
        const checked = checkboxes.filter((cb) => cb.checked);
        let totalMinor = 0n;
        const branches = new Set();

        checked.forEach((cb) => {
            if (cb.dataset.branchId) {
                branches.add(cb.dataset.branchId);
            }
            const minor = parseDecimalToMinorUnits(cb.dataset.sellingAmount);
            if (minor !== null) {
                totalMinor += minor;
            }
        });

        if (countEl) {
            countEl.textContent = String(checked.length);
        }
        if (totalEl) {
            totalEl.textContent = formatMinorUnitsToRupiah(totalMinor);
        }

        if (branches.size > 1) {
            if (errorBox) {
                errorBox.textContent = 'Bon dari cabang berbeda tidak dapat digabungkan ke satu draft invoice.';
                errorBox.classList.remove('hidden');
            }
            if (branchInput) {
                branchInput.value = '';
            }
            return false;
        }

        if (errorBox) {
            errorBox.textContent = '';
            errorBox.classList.add('hidden');
        }
        if (branchInput) {
            branchInput.value = checked.length === 1 || branches.size === 1 ? Array.from(branches)[0] : '';
        }
        return true;
    };

    checkboxes.forEach((cb) => cb.addEventListener('change', updateSummary));
    updateSummary();

    if (form) {
        form.addEventListener('submit', (e) => {
            const checked = checkboxes.filter((cb) => cb.checked);
            if (checked.length === 0) {
                e.preventDefault();
                if (errorBox) {
                    errorBox.textContent = 'Pilih minimal satu Bon utuh untuk membuat draft invoice.';
                    errorBox.classList.remove('hidden');
                }
                return;
            }
            if (!updateSummary()) {
                e.preventDefault();
            }
        });
    }

    bindLoadingSubmitForms(root);
}

export function initBillingCreatePage(root) {
    const branchSelect = root.querySelector('#branch_id');
    const candidateContainer = root.querySelector('#create-candidate-list');
    const loadingEl = root.querySelector('#create-candidate-loading');
    const errorEl = root.querySelector('#create-candidate-error');
    const countEl = root.querySelector('#create-selected-count');
    const totalEl = root.querySelector('#create-selected-total');
    const candidatesEndpoint = root.dataset.candidatesUrl;

    const updateSelectionPreview = () => {
        const boxes = Array.from(root.querySelectorAll('input[name="sale_ids[]"]'));
        const checked = boxes.filter((cb) => cb.checked);
        let sumMinor = 0n;

        checked.forEach((cb) => {
            const minor = parseDecimalToMinorUnits(cb.dataset.sellingAmount);
            if (minor !== null) {
                sumMinor += minor;
            }
        });

        if (countEl) {
            countEl.textContent = String(checked.length);
        }
        if (totalEl) {
            totalEl.textContent = formatMinorUnitsToRupiah(sumMinor);
        }
    };

    const bindCheckboxes = () => {
        root.querySelectorAll('input[name="sale_ids[]"]').forEach((cb) => {
            cb.addEventListener('change', updateSelectionPreview);
        });
        updateSelectionPreview();
    };

    bindCheckboxes();

    let controller = null;
    if (branchSelect && candidateContainer && candidatesEndpoint) {
        branchSelect.addEventListener('change', async () => {
            const branchId = branchSelect.value;
            if (controller) {
                controller.abort();
            }
            if (!branchId) {
                candidateContainer.innerHTML = '<p class="text-sm text-slate-500">Pilih cabang terlebih dahulu untuk menampilkan kandidat Bon utuh.</p>';
                updateSelectionPreview();
                return;
            }

            controller = new AbortController();
            if (loadingEl) loadingEl.classList.remove('hidden');
            if (errorEl) errorEl.classList.add('hidden');

            try {
                const url = `${candidatesEndpoint}?branch_id=${encodeURIComponent(branchId)}&per_page=100`;
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controller.signal,
                });
                if (!response.ok) {
                    throw new Error('Gagal memuat daftar kandidat Bon cabang.');
                }
                const json = await response.json();
                const items = Array.isArray(json.data) ? json.data : [];

                if (items.length === 0) {
                    candidateContainer.innerHTML = '<p class="text-sm text-slate-500">Tidak ada kandidat Bon utuh yang belum ditagihkan pada cabang ini.</p>';
                    updateSelectionPreview();
                    return;
                }

                const tableRows = items.map((sale) => {
                    const minor = parseDecimalToMinorUnits(sale.total_selling_amount) ?? 0n;
                    const workUnitName = sale.work_unit?.name || '—';
                    const itemCount = Array.isArray(sale.items) ? sale.items.length : (sale.items_count ?? 0);
                    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

                    return `
                        <label class="flex items-start justify-between gap-4 p-3 rounded-xl border border-slate-200 hover:border-teal-300 cursor-pointer transition">
                            <div class="flex items-start gap-3">
                                <input type="checkbox" name="sale_ids[]" value="${esc(sale.id)}" data-selling-amount="${esc(sale.total_selling_amount)}" class="mt-1 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                                <div class="text-sm">
                                    <div class="font-semibold text-slate-900 font-mono">${esc(sale.sale_number)}</div>
                                    <div class="text-xs text-slate-500">${esc(sale.transaction_date?.slice(0, 10) || '')} &middot; Unit: ${esc(workUnitName)} &middot; ${itemCount} item</div>
                                </div>
                            </div>
                            <div class="text-sm font-semibold text-slate-900 tabular-nums shrink-0">${formatMinorUnitsToRupiah(minor)}</div>
                        </label>
                    `;
                }).join('');

                candidateContainer.innerHTML = `<div class="space-y-2">${tableRows}</div>`;
                bindCheckboxes();
            } catch (err) {
                if (err.name === 'AbortError') return;
                if (errorEl) {
                    errorEl.textContent = err.message || 'Terjadi kesalahan saat memuat kandidat Bon.';
                    errorEl.classList.remove('hidden');
                }
            } finally {
                if (loadingEl) loadingEl.classList.add('hidden');
            }
        });
    }

    bindLoadingSubmitForms(root);
}

export function initBillingShowPage(root) {
    const closeModal = (modal) => {
        if (modal) {
            modal.classList.add('hidden');
        }
    };

    root.querySelectorAll('[data-open-billing-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.openBillingModal;
            const modal = targetId ? document.getElementById(targetId) : null;
            if (modal) {
                modal.classList.remove('hidden');
                if (targetId === 'issueInvoiceModal') {
                    const input = modal.querySelector('#issue_sequence_number');
                    if (input) input.focus();
                }
            }
        });
    });

    root.querySelectorAll('[data-close-billing-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.closeBillingModal;
            const modal = targetId ? document.getElementById(targetId) : null;
            closeModal(modal);
        });
    });

    ['issueInvoiceModal', 'deleteDraftModal'].forEach((modalId) => {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        ['issueInvoiceModal', 'deleteDraftModal'].forEach((modalId) => {
            const modal = document.getElementById(modalId);
            if (modal && !modal.classList.contains('hidden')) {
                closeModal(modal);
            }
        });
    });

    const seqInput = root.querySelector('#issue_sequence_number');
    const previewEl = root.querySelector('#issue-number-preview');
    const clientErrorEl = root.querySelector('#issue-sequence-client-error');
    const issueForm = root.querySelector('#issue-invoice-form');

    if (seqInput) {
        const prefix = seqInput.dataset.prefix || 'TLA/KSC/';

        const syncPreview = () => {
            // Hapus karakter non-angka tanpa mengubah angka nol di depan (leading zero tetap utuh)
            const digitsOnly = String(seqInput.value || '').replace(/[^0-9]/g, '').slice(0, 3);
            if (seqInput.value !== digitsOnly) {
                seqInput.value = digitsOnly;
            }
            if (previewEl) {
                previewEl.textContent = `${prefix}${digitsOnly || '___'}`;
            }
            if (clientErrorEl) {
                clientErrorEl.textContent = '';
                clientErrorEl.classList.add('hidden');
            }
        };

        seqInput.addEventListener('input', syncPreview);
        syncPreview();

        if (issueForm) {
            issueForm.addEventListener('submit', (event) => {
                const raw = String(seqInput.value || '');
                if (!/^\d{3}$/.test(raw)) {
                    event.preventDefault();
                    if (clientErrorEl) {
                        clientErrorEl.textContent = 'Nomor dokumen harus tepat 3 digit angka (001–999), misalnya 005.';
                        clientErrorEl.classList.remove('hidden');
                    }
                    seqInput.focus();
                    return;
                }

                const num = Number.parseInt(raw, 10);
                if (num < 1 || num > 999) {
                    event.preventDefault();
                    if (clientErrorEl) {
                        clientErrorEl.textContent = 'Nomor dokumen harus berada pada rentang 001 sampai 999.';
                        clientErrorEl.classList.remove('hidden');
                    }
                    seqInput.focus();
                }
            });
        }
    }

    bindLoadingSubmitForms(root);
}

export function initBillingEditPage(root) {
    root.querySelectorAll('form[data-billing-detach-bon]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmAccepted === 'true') {
                return;
            }
            if (typeof window.KoperasiConfirm?.open !== 'function') {
                return;
            }

            event.preventDefault();
            const bonLabel = form.dataset.bonLabel || 'Bon ini';
            window.KoperasiConfirm.open({
                title: `Keluarkan ${bonLabel} dari Draft?`,
                message: 'Seluruh item milik Bon tersebut akan dikeluarkan secara utuh dari draft invoice ini.',
                consequence: 'Data Bon dan item transaksi sumber tidak akan dihapus dan tetap berstatus unbilled sehingga dapat ditagihkan kembali.',
                confirmLabel: 'Ya, Keluarkan Bon Utuh',
                cancelLabel: 'Batal',
                variant: 'danger',
                onConfirm: () => {
                    form.dataset.confirmAccepted = 'true';
                    form.requestSubmit();
                },
            });
        });
    });

    bindLoadingSubmitForms(root);
}

