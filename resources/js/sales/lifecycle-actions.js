/**
 * Pengelola interaksi UI lifecycle Bon pada halaman detail (Posting, Pembatalan, Hapus Draft).
 * Menggunakan Progressive Enhancement di atas form HTML standar dengan proteksi double-submit
 * dan tanpa manipulasi nominal maupun mutasi client-side langsung.
 */

export function initSaleLifecyclePage(root) {
    if (!root) return;

    const modalIds = ['postSaleModal', 'cancelSaleModal', 'deleteDraftModal'];

    function closeAllModals() {
        for (const id of modalIds) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.add('hidden');
            }
        }
        document.body.classList.remove('overflow-hidden');
    }

    function openModal(modalId) {
        closeAllModals();
        const modal = document.getElementById(modalId);
        if (!modal) return;

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        const autoFocusTarget = modal.querySelector('[data-modal-autofocus]');
        if (autoFocusTarget instanceof HTMLElement) {
            window.setTimeout(() => autoFocusTarget.focus(), 20);
        }
    }

    root.querySelectorAll('[data-open-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const targetId = trigger.getAttribute('data-open-modal');
            if (targetId) {
                openModal(targetId);
            }
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((closer) => {
        closer.addEventListener('click', () => {
            closeAllModals();
        });
    });

    for (const id of modalIds) {
        const modal = document.getElementById(id);
        if (!modal) continue;

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeAllModals();
            }
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllModals();
        }
    });

    // Posting Form Guard & Double-Submit Prevention
    const postForm = document.getElementById('postSaleForm');
    if (postForm instanceof HTMLFormElement) {
        const txAtInput = document.getElementById('post_transaction_at');
        const postClientErr = document.getElementById('postClientError');
        const submitPostBtn = document.getElementById('btnConfirmPost');

        postForm.addEventListener('submit', (event) => {
            if (postClientErr) {
                postClientErr.textContent = '';
                postClientErr.classList.add('hidden');
            }

            if (txAtInput instanceof HTMLInputElement && txAtInput.value.trim() === '') {
                event.preventDefault();
                if (postClientErr) {
                    postClientErr.textContent = 'Waktu kejadian (transaction_at) dalam zona WIB wajib diisi secara eksplisit sebelum posting.';
                    postClientErr.classList.remove('hidden');
                }
                txAtInput.focus();
                return;
            }

            if (submitPostBtn instanceof HTMLButtonElement) {
                if (submitPostBtn.dataset.submitting === '1') {
                    event.preventDefault();
                    return;
                }
                submitPostBtn.dataset.submitting = '1';
                submitPostBtn.disabled = true;
                submitPostBtn.textContent = 'Memproses Posting...';
            }
        });
    }

    // Cancellation Form Confirmation, Validation & Double-Submit Prevention
    const cancelForm = document.getElementById('cancelSaleForm');
    if (cancelForm instanceof HTMLFormElement) {
        const reasonInput = document.getElementById('cancellation_reason');
        const cancelClientErr = document.getElementById('cancelClientError');
        const submitCancelBtn = document.getElementById('btnConfirmCancel');

        cancelForm.addEventListener('submit', (event) => {
            if (cancelClientErr) {
                cancelClientErr.textContent = '';
                cancelClientErr.classList.add('hidden');
            }

            const reason = reasonInput instanceof HTMLTextAreaElement ? reasonInput.value.trim() : '';
            if (reason === '') {
                event.preventDefault();
                if (cancelClientErr) {
                    cancelClientErr.textContent = 'Alasan pembatalan (cancellation_reason) wajib diisi.';
                    cancelClientErr.classList.remove('hidden');
                }
                if (reasonInput instanceof HTMLElement) {
                    reasonInput.focus();
                }
                return;
            }

            const saleNumber = cancelForm.getAttribute('data-sale-number') || 'Bon ini';
            const confirmed = window.confirm(
                `Konfirmasi pembatalan penuh untuk ${saleNumber}?\n\nSeluruh transaksi Bon akan dibatalkan (bukan sebagian item) dan mutasi stok fisik barang akan dibalik secara atomik.`
            );
            if (!confirmed) {
                event.preventDefault();
                return;
            }

            if (submitCancelBtn instanceof HTMLButtonElement) {
                if (submitCancelBtn.dataset.submitting === '1') {
                    event.preventDefault();
                    return;
                }
                submitCancelBtn.dataset.submitting = '1';
                submitCancelBtn.disabled = true;
                submitCancelBtn.textContent = 'Memproses Pembatalan...';
            }
        });
    }

    // Draft Deletion Form Double-Submit Prevention
    const deleteDraftForm = document.getElementById('deleteDraftForm');
    if (deleteDraftForm instanceof HTMLFormElement) {
        const submitDeleteBtn = document.getElementById('btnConfirmDeleteDraft');

        deleteDraftForm.addEventListener('submit', (event) => {
            if (submitDeleteBtn instanceof HTMLButtonElement) {
                if (submitDeleteBtn.dataset.submitting === '1') {
                    event.preventDefault();
                    return;
                }
                submitDeleteBtn.dataset.submitting = '1';
                submitDeleteBtn.disabled = true;
                submitDeleteBtn.textContent = 'Menghapus Draft...';
            }
        });
    }
}
