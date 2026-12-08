const VARIANT_CLASSES = {
    danger: {
        iconWrapper: 'bg-rose-100 text-rose-600 border-rose-200',
        confirmBtn: 'bg-rose-600 hover:bg-rose-700 focus-visible:ring-rose-500 text-white',
    },
    warning: {
        iconWrapper: 'bg-amber-100 text-amber-600 border-amber-200',
        confirmBtn: 'bg-amber-600 hover:bg-amber-700 focus-visible:ring-amber-500 text-white',
    },
    primary: {
        iconWrapper: 'bg-teal-100 text-teal-600 border-teal-200',
        confirmBtn: 'bg-teal-600 hover:bg-teal-700 focus-visible:ring-teal-500 text-white',
    },
};

export function initConfirmModal() {
    const modal = document.getElementById('globalConfirmModal');
    if (!modal || modal.dataset.initialized === 'true') {
        return;
    }

    modal.dataset.initialized = 'true';

    const panel = modal.querySelector('[data-confirm-panel]');
    const iconWrapper = document.getElementById('globalConfirmModalIconWrapper');
    const titleEl = document.getElementById('globalConfirmModalTitle');
    const messageEl = document.getElementById('globalConfirmModalMessage');
    const consequenceBox = document.getElementById('globalConfirmModalConsequenceBox');
    const consequenceEl = document.getElementById('globalConfirmModalConsequence');
    const errorBox = document.getElementById('globalConfirmModalError');
    const errorMessageEl = document.getElementById('globalConfirmModalErrorMessage');
    const cancelBtn = document.getElementById('globalConfirmModalCancel');
    const confirmBtn = document.getElementById('globalConfirmModalConfirm');
    const confirmLabelEl = document.getElementById('globalConfirmModalConfirmLabel');
    const spinnerEl = document.getElementById('globalConfirmModalSpinner');
    const backdropEl = modal.querySelector('[data-confirm-backdrop]');

    let activeState = null;
    let isSubmitting = false;
    let lastFocusedElement = null;

    function applyVariant(variant) {
        const config = VARIANT_CLASSES[variant] || VARIANT_CLASSES.danger;
        if (iconWrapper) {
            iconWrapper.className = `w-11 h-11 rounded-2xl border flex items-center justify-center shrink-0 ${config.iconWrapper}`;
        }
        if (confirmBtn) {
            confirmBtn.className = `inline-flex items-center justify-center gap-2 min-h-[40px] px-4 py-2 rounded-xl text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed ${config.confirmBtn}`;
        }
    }

    function setError(message) {
        if (!errorBox || !errorMessageEl) return;
        if (message) {
            errorMessageEl.textContent = message;
            errorBox.classList.remove('hidden');
        } else {
            errorMessageEl.textContent = '';
            errorBox.classList.add('hidden');
        }
    }

    function setLoading(loading, loadingLabel = 'Memproses...') {
        isSubmitting = loading;
        if (cancelBtn) cancelBtn.disabled = loading;
        if (confirmBtn) confirmBtn.disabled = loading;
        if (spinnerEl) {
            spinnerEl.classList.toggle('hidden', !loading);
        }
        if (confirmLabelEl) {
            confirmLabelEl.textContent = loading
                ? loadingLabel
                : (activeState?.confirmLabel || 'Ya, Lanjutkan');
        }
    }

    function open(options = {}) {
        lastFocusedElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;

        activeState = {
            title: options.title || 'Konfirmasi Tindakan',
            message: options.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
            consequence: options.consequence || '',
            confirmLabel: options.confirmLabel || 'Ya, Lanjutkan',
            cancelLabel: options.cancelLabel || 'Batal',
            loadingLabel: options.loadingLabel || 'Memproses...',
            variant: options.variant || 'danger',
            onConfirm: options.onConfirm || null,
            form: options.form || null,
        };

        if (titleEl) titleEl.textContent = activeState.title;
        if (messageEl) messageEl.textContent = activeState.message;

        if (consequenceBox && consequenceEl) {
            if (activeState.consequence) {
                consequenceEl.textContent = activeState.consequence;
                consequenceBox.classList.remove('hidden');
            } else {
                consequenceEl.textContent = '';
                consequenceBox.classList.add('hidden');
            }
        }

        if (cancelBtn) cancelBtn.textContent = activeState.cancelLabel;
        applyVariant(activeState.variant);
        setError('');
        setLoading(false);

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');

        if (cancelBtn) {
            cancelBtn.focus();
        } else if (panel) {
            panel.focus();
        }
    }

    function close(force = false) {
        if (isSubmitting && !force) return;

        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        setError('');
        setLoading(false);
        activeState = null;

        if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
            lastFocusedElement.focus();
        }
        lastFocusedElement = null;
    }

    async function handleConfirm() {
        if (isSubmitting || !activeState) return;

        setError('');
        setLoading(true, activeState.loadingLabel);

        if (activeState.form) {
            const form = activeState.form;
            form.dataset.confirmedBypass = 'true';
            HTMLFormElement.prototype.submit.call(form);
            return;
        }

        if (typeof activeState.onConfirm === 'function') {
            try {
                await activeState.onConfirm();
                close(true);
            } catch (error) {
                const msg = error?.message || 'Terjadi kesalahan saat memproses permintaan. Silakan coba lagi.';
                setLoading(false);
                setError(msg);
            }
            return;
        }

        close(true);
    }

    cancelBtn?.addEventListener('click', () => close());
    backdropEl?.addEventListener('click', () => close());
    confirmBtn?.addEventListener('click', () => handleConfirm());

    document.addEventListener('keydown', (event) => {
        if (modal.classList.contains('hidden')) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }

        if (event.key === 'Tab') {
            const focusables = [cancelBtn, confirmBtn].filter(
                (el) => el && !el.disabled && el.offsetParent !== null
            );
            if (focusables.length === 0) return;

            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            } else if (!focusables.includes(document.activeElement)) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (!form.hasAttribute('data-confirm-modal')) return;

        if (form.dataset.confirmedBypass === 'true') {
            delete form.dataset.confirmedBypass;
            return;
        }

        event.preventDefault();

        open({
            title: form.dataset.confirmTitle || 'Konfirmasi Tindakan',
            message: form.dataset.confirmMessage || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
            consequence: form.dataset.confirmConsequence || '',
            confirmLabel: form.dataset.confirmOk || form.dataset.confirmLabel || 'Ya, Lanjutkan',
            cancelLabel: form.dataset.confirmCancel || form.dataset.cancelLabel || 'Batal',
            loadingLabel: form.dataset.confirmLoadingText || 'Memproses...',
            variant: form.dataset.confirmVariant || 'danger',
            form,
        });
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-confirm-form]');
        if (!trigger) return;

        const targetFormId = trigger.getAttribute('data-confirm-form');
        const form = targetFormId ? document.getElementById(targetFormId) : trigger.closest('form');
        if (!(form instanceof HTMLFormElement)) return;

        event.preventDefault();

        open({
            title: trigger.dataset.confirmTitle || form.dataset.confirmTitle || 'Konfirmasi Tindakan',
            message: trigger.dataset.confirmMessage || form.dataset.confirmMessage || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
            consequence: trigger.dataset.confirmConsequence || form.dataset.confirmConsequence || '',
            confirmLabel: trigger.dataset.confirmOk || trigger.dataset.confirmLabel || form.dataset.confirmOk || 'Ya, Lanjutkan',
            cancelLabel: trigger.dataset.confirmCancel || trigger.dataset.cancelLabel || form.dataset.confirmCancel || 'Batal',
            loadingLabel: trigger.dataset.confirmLoadingText || form.dataset.confirmLoadingText || 'Memproses...',
            variant: trigger.dataset.confirmVariant || form.dataset.confirmVariant || 'danger',
            form,
        });
    });

    window.KoperasiConfirm = {
        open,
        close,
        setError,
    };
}

