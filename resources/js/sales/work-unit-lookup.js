/**
 * Helper Fetch API untuk memilih Unit Kerja BNI secara dinamis berdasarkan Cabang BNI.
 * Mengelola loading state, empty state, error state, AbortController anti-race condition,
 * dan mengosongkan pilihan Unit Kerja sebelumnya ketika Cabang berubah.
 */

export function initBranchWorkUnitLookup({
    branchSelect,
    workUnitSelect,
    statusBox,
    lookupUrl,
    initialSelectedWorkUnitId = '',
}) {
    if (!branchSelect || !workUnitSelect || !lookupUrl) {
        return;
    }

    let activeController = null;

    function setStatus(type, message) {
        if (!statusBox) return;
        statusBox.textContent = message || '';
        statusBox.className = 'mt-1.5 text-xs';

        if (!message) {
            statusBox.classList.add('hidden');
            return;
        }

        statusBox.classList.remove('hidden');
        if (type === 'loading') {
            statusBox.classList.add('text-teal-700', 'font-medium');
        } else if (type === 'error') {
            statusBox.classList.add('text-rose-600', 'font-medium');
        } else {
            statusBox.classList.add('text-slate-500');
        }
    }

    function resetWorkUnitOptions(placeholderText) {
        workUnitSelect.replaceChildren();
        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = placeholderText;
        workUnitSelect.appendChild(defaultOpt);
        workUnitSelect.value = '';
    }

    async function loadWorkUnitsForBranch(branchId, preferredWorkUnitId = '') {
        if (activeController) {
            activeController.abort();
        }

        if (!branchId) {
            resetWorkUnitOptions('-- Pilih Cabang BNI terlebih dahulu --');
            workUnitSelect.disabled = true;
            setStatus('info', '');
            return;
        }

        activeController = new AbortController();
        workUnitSelect.disabled = true;
        resetWorkUnitOptions('Memuat daftar Unit Kerja...');
        setStatus('loading', 'Memuat daftar Unit Kerja aktif dari server...');

        try {
            const url = new URL(lookupUrl, window.location.origin);
            url.searchParams.set('branch_id', branchId);

            const response = await fetch(url.toString(), {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: activeController.signal,
            });

            if (response.status === 401) {
                resetWorkUnitOptions('-- Sesi berakhir, silakan login ulang --');
                setStatus('error', 'Sesi login Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.');
                return;
            }

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                resetWorkUnitOptions('-- Gagal memuat Unit Kerja --');
                setStatus('error', payload.message || 'Cabang BNI tidak valid atau sedang nonaktif.');
                return;
            }

            const units = Array.isArray(payload.data) ? payload.data : [];
            if (units.length === 0) {
                resetWorkUnitOptions('-- Cabang ini belum memiliki Unit Kerja aktif --');
                workUnitSelect.disabled = true;
                setStatus('info', 'Cabang terpilih tidak memiliki Unit Kerja aktif. Pilihan unit dikosongkan.');
                return;
            }

            resetWorkUnitOptions('-- Pilih Unit Kerja (Opsional saat Draft) --');
            for (const unit of units) {
                const option = document.createElement('option');
                option.value = String(unit.id);
                option.textContent = unit.name;
                workUnitSelect.appendChild(option);
            }

            if (preferredWorkUnitId) {
                const matched = units.some((unit) => String(unit.id) === String(preferredWorkUnitId));
                workUnitSelect.value = matched ? String(preferredWorkUnitId) : '';
            }

            workUnitSelect.disabled = false;
            setStatus('info', `${units.length} Unit Kerja aktif tersedia untuk cabang terpilih.`);
        } catch (err) {
            if (err && err.name === 'AbortError') {
                return;
            }
            resetWorkUnitOptions('-- Koneksi lookup gagal --');
            workUnitSelect.disabled = false;
            setStatus('error', 'Gagal menghubungi endpoint lookup Unit Kerja. Periksa koneksi dan coba kembali.');
        }
    }

    branchSelect.addEventListener('change', () => {
        // Selalu kosongkan pilihan unit kerja lama setiap cabang diganti
        workUnitSelect.value = '';
        loadWorkUnitsForBranch(branchSelect.value, '');
    });

    // Jika halaman sudah memiliki pilihan cabang awal tapi belum punya option unit (mis. old input)
    if (branchSelect.value && workUnitSelect.options.length <= 1) {
        loadWorkUnitsForBranch(branchSelect.value, initialSelectedWorkUnitId);
    } else if (!branchSelect.value) {
        workUnitSelect.disabled = true;
    }
}
