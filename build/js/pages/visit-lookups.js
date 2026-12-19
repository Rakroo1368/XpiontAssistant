/* مدیریت دلایل مراجعه و نتایج مراجعه (صفحه‌ی مدیریت اطلاعات پایه) */
(function () {
    'use strict';

    const modalEl = document.getElementById('visitLookupModal');
    const form = document.getElementById('visitLookupForm');
    if (!modalEl || !form) return;

    const endpoint = '/data-management/ajax-handler';
    let mode = 'create';

    modalEl.addEventListener('show.bs.modal', event => {
        const trigger = event.relatedTarget;
        if (!trigger) return;
        mode = trigger.dataset.mode || 'create';
        const item = trigger.dataset.item ? JSON.parse(trigger.dataset.item) : null;

        form.reset();
        document.getElementById('visitLookupKind').value = trigger.dataset.lookup || '';
        document.getElementById('visitLookupId').value = item ? item.id : '';
        document.getElementById('visitLookupName').value = item ? item.name : '';
        document.getElementById('visitLookupSort').value = item ? item.sort_order : 100;
        document.getElementById('visitLookupActive').checked = item ? item.is_active === 1 : true;
        document.getElementById('visitLookupTitle').textContent = trigger.dataset.title || '';
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = document.getElementById('visitLookupSubmit');
        button.disabled = true;
        const result = await Ajax.send(endpoint, mode === 'edit' ? 'visit_lookup_update' : 'visit_lookup_store', createFormData(form));
        button.disabled = false;
        if (!result.success) return showError(result.message || 'خطا در ذخیره');
        bootstrap.Modal.getInstance(modalEl)?.hide();
        await showSuccess(result.message);
        window.location.reload();
    });

    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-action="delete-visit-lookup"]');
        if (!button) return;
        const confirmed = await confirmAction('«' + button.dataset.name + '» حذف شود؟', 'حذف');
        if (!confirmed.isConfirmed) return;
        const data = createFormData({lookup: button.dataset.lookup, id: button.dataset.id});
        const result = await Ajax.send(endpoint, 'visit_lookup_delete', data);
        if (!result.success) return showError(result.message || 'خطا در حذف');
        await showSuccess(result.message);
        window.location.reload();
    });
})();

// تنظیم فعال/ضروری بودن فیلدهای فرم مشتری
(() => {
    const form = document.getElementById('customerFormFieldsForm');
    if (!form) return;

    form.addEventListener('change', event => {
        if (!event.target.classList.contains('js-field-enabled')) return;
        const required = event.target.closest('tr').querySelector('.js-field-required');
        required.disabled = !event.target.checked;
        if (!event.target.checked) required.checked = false;
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = document.getElementById('customerFormFieldsSubmit');
        button.disabled = true;
        const result = await Ajax.send('/data-management/ajax-handler', 'customer_form_fields_save', createFormData(form));
        button.disabled = false;
        if (!result.success) return showError(result.message || 'خطا در ذخیره');
        await showSuccess(result.message);
    });
})();
