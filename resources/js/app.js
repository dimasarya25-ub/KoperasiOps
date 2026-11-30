import './bootstrap';
import { initSaleDraftCreatePage } from './sales/draft-create';
import { initSaleDraftEditPage } from './sales/draft-edit';
import { initSaleLifecyclePage } from './sales/lifecycle-actions';

document.addEventListener('DOMContentLoaded', () => {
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
});
