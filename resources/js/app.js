import './bootstrap';
import { initConfirmModal } from './ui/confirm-modal';
import { initSaleDraftCreatePage } from './sales/draft-create';
import { initSaleDraftEditPage } from './sales/draft-edit';
import { initSaleLifecyclePage } from './sales/lifecycle-actions';
import {
    initBillingCandidatesPage,
    initBillingCreatePage,
    initBillingEditPage,
    initBillingShowPage,
} from './billing/billing-ui';

document.addEventListener('DOMContentLoaded', () => {
    initConfirmModal();

    const createRoot = document.getElementById('sale-create-page');
    if (createRoot) {
        initSaleDraftCreatePage(createRoot);
    }

    const editRoot = document.getElementById('sale-edit-page');
    if (editRoot) {
        initSaleDraftEditPage(editRoot);
    }

    const showRoot = document.getElementById('sale-show-page');
    if (showRoot) {
        initSaleLifecyclePage(showRoot);
    }

    const billingCandidatesRoot = document.getElementById('billing-candidates-page');
    if (billingCandidatesRoot) {
        initBillingCandidatesPage(billingCandidatesRoot);
    }

    const billingCreateRoot = document.getElementById('billing-create-page');
    if (billingCreateRoot) {
        initBillingCreatePage(billingCreateRoot);
    }

    const billingEditRoot = document.getElementById('billing-edit-page');
    if (billingEditRoot) {
        initBillingEditPage(billingEditRoot);
    }

    const billingShowRoot = document.getElementById('billing-show-page');
    if (billingShowRoot) {
        initBillingShowPage(billingShowRoot);
    }
});
