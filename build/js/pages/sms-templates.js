 
    (function() {

        const TARGET = '/sms/ajax_handler';

        const OPERATION = {
            STORE: 'template_categories_store',
            UPDATE: 'template_categories_update',
            DELETE: 'template_categories_delete',
            TOGGLE: 'template_categories_toggle_status'
        };

        const modalEl = document.getElementById('categoryModal');
        const formEl = document.getElementById('categoryForm');

        const titleEl = document.getElementById('categoryModalTitle');
        const submitBtn = document.getElementById('categorySubmitBtn');

        const idInput = document.getElementById('categoryId');
        const nameInput = document.getElementById('categoryName');
        const keyInput = document.getElementById('categoryKey');
        const activeInput = document.getElementById('categoryIsActive');

        /*
        |--------------------------------------------------------------------------
        | Modal
        |--------------------------------------------------------------------------
        */

        if (modalEl) {

            modalEl.addEventListener('show.bs.modal', function(event) {

                const btn = event.relatedTarget;

                if (!btn) return;

                const mode = btn.dataset.mode || 'create';

                if (mode === 'edit') {

                    let data = {};

                    try {
                        data = JSON.parse(btn.dataset.category || '{}');
                    } catch (e) {}

                    formEl.dataset.operation = OPERATION.UPDATE;

                    titleEl.textContent = 'ویرایش دسته';
                    submitBtn.textContent = 'ذخیره تغییرات';

                    idInput.value = data.id || '';
                    nameInput.value = data.name || '';
                    keyInput.value = data.category_key || '';
                    activeInput.checked = String(data.is_active) === '1';

                } else {

                    formEl.dataset.operation = OPERATION.STORE;

                    titleEl.textContent = 'ایجاد دسته';
                    submitBtn.textContent = 'ایجاد';

                    formEl.reset();

                    idInput.value = '';
                    activeInput.checked = true;

                }

            });

        }

        /*
        |--------------------------------------------------------------------------
        | Submit Form
        |--------------------------------------------------------------------------
        */

        if (formEl) {

            formEl.addEventListener('submit', async function(e) {

                e.preventDefault();

                submitBtn.disabled = true;

                const fd = createFormData(this);

                const result = await Ajax.send(
                    TARGET,
                    this.dataset.operation,
                    fd
                );

                submitBtn.disabled = false;

                handleAjaxResult(result, modalEl);
            });

        }

        /*
        |--------------------------------------------------------------------------
        | Delete & Toggle
        |--------------------------------------------------------------------------
        */

        document.addEventListener('click', async function(e) {

            const btn = e.target.closest('[data-action]');

            if (!btn) return;

            const action = btn.dataset.action;
            const id = btn.dataset.id;

            if (!id) return;

            let operation = '';

            if (action === 'delete') {

                const name = btn.dataset.name || '';
                if (!(await confirmAction(`آیا از حذف دسته "${name}" مطمئن هستید؟`))
                    .isConfirmed) {
                    return;
                }


                operation = OPERATION.DELETE;

            } else if (action === 'toggle') {

                const active = String(btn.dataset.isActive) === '1';
                if (!(await confirmAction(
                        `آیا از ${active ? 'غیرفعال' : 'فعال'} کردن این دسته مطمئن هستید؟`))
                    .isConfirmed) {
                    return;
                }


                operation = OPERATION.TOGGLE;

            } else {

                return;

            }

            const fd = createFormData({
                id: id,
            });
            const result = await Ajax.send(

                TARGET,
                operation,
                fd

            );

            handleAjaxResult(result);

        });

        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        const search = document.getElementById('categorySearch');
        const table = document.getElementById('categoriesTable');

        if (search && table) {

            search.addEventListener('input', function() {

                const q = this.value.trim().toLowerCase();

                table.querySelectorAll('tbody tr[data-row]').forEach(function(tr) {

                    const name = (
                        tr.querySelector('[data-name]')?.textContent || ''
                    ).toLowerCase();

                    tr.style.display = (!q || name.includes(q)) ?
                        '' :
                        'none';

                });

            });

        }

    })();
 
 
    (() => {

        const TARGET = '/sms/ajax_handler';

        const OPERATION = {
            STORE: 'templates_store',
            UPDATE: 'templates_update',
            DELETE: 'templates_delete',
            TOGGLE: 'templates_toggle_status'
        };

        /*
        |--------------------------------------------------------------------------
        | Variables
        |--------------------------------------------------------------------------
        */

        const modalEl = document.getElementById('addTemplateModal');
        const formEl = document.getElementById('addTemplateForm');

        const modalTitle = document.getElementById('addTemplateModalLabel');
        const submitBtn = document.getElementById('templateSubmitBtn');

        const inputId = document.getElementById('templateId');
        const inputTitle = document.getElementById('templateTitle');
        const inputCategory = document.getElementById('templateCategory');
        const inputContent = document.getElementById('templateContent');
        const inputCallVariant = document.getElementById('templateCallVariant');
        const callVariantWrap = document.getElementById('callVariantWrap');

        // The caller variant only applies to templates of the "inbound-call" category.
        function syncCallVariant() {
            if (!inputCategory || !callVariantWrap) return;
            const selected = inputCategory.options[inputCategory.selectedIndex];
            const isInbound = !!selected && selected.dataset.key === 'inbound-call';
            callVariantWrap.classList.toggle('d-none', !isInbound);
            if (!isInbound && inputCallVariant) inputCallVariant.value = 'any';
        }
        if (inputCategory) inputCategory.addEventListener('change', syncCallVariant);

        const statusActive = document.getElementById('statusActive');
        const statusInactive = document.getElementById('statusInactive');

        /*
        |--------------------------------------------------------------------------
        | Variable Insert
        |--------------------------------------------------------------------------
        */

        window.insertVar = function(value) {

            if (!inputContent) return;

            inputContent.focus();

            const start = typeof inputContent.selectionStart === 'number' ?
                inputContent.selectionStart :
                inputContent.value.length;

            const end = typeof inputContent.selectionEnd === 'number' ?
                inputContent.selectionEnd :
                inputContent.value.length;

            inputContent.value =
                inputContent.value.substring(0, start) +
                value +
                inputContent.value.substring(end);

            const cursor = start + value.length;

            inputContent.setSelectionRange(cursor, cursor);

            inputContent.dispatchEvent(new Event('input', {
                bubbles: true
            }));
        };

        window.insertSelectedVariable = function() {

            const select = document.getElementById('templateVariableSelect');

            if (!select || !select.value)
                return;

            insertVar(select.value);

            select.selectedIndex = 0;
        };

        /*
        |--------------------------------------------------------------------------
        | Modal
        |--------------------------------------------------------------------------
        */

        function createMode() {

            formEl.reset();

            formEl.dataset.operation = OPERATION.STORE;

            inputId.value = '';

            statusActive.checked = true;

            if (inputCallVariant) inputCallVariant.value = 'any';
            syncCallVariant();

            modalTitle.innerHTML =
                '<i class="fas fa-plus-circle me-2"></i> تعریف الگوی پیامک جدید';

            if (submitBtn)
                submitBtn.textContent = 'ذخیره';

        }

        function editMode(data) {

            formEl.dataset.operation = OPERATION.UPDATE;

            inputId.value = data.id || '';

            inputTitle.value = data.title || '';

            inputCategory.value = data.category_id || '';
            if (inputCallVariant) inputCallVariant.value = data.call_variant || 'any';
            syncCallVariant();
            if (inputCallVariant) inputCallVariant.value = data.call_variant || 'any';

            inputContent.value = data.content || '';

            if ((data.status || '').toLowerCase() === 'inactive')
                statusInactive.checked = true;
            else
                statusActive.checked = true;

            modalTitle.innerHTML =
                '<i class="fas fa-edit me-2"></i> ویرایش الگوی پیامک';

            if (submitBtn)
                submitBtn.textContent = 'بروزرسانی';

        }

        if (modalEl) {

            modalEl.addEventListener('show.bs.modal', function(event) {

                const button = event.relatedTarget;

                if (
                    button &&
                    button.classList.contains('edit-template-btn')
                ) {

                    let data = {};

                    try {

                        data = JSON.parse(
                            button.dataset.template || '{}'
                        );

                    } catch (e) {}

                    if (!Object.keys(data).length) {

                        data = {

                            id: button.dataset.id || '',

                            title: button.dataset.title || '',

                            category_id: button.dataset.categoryId || '',

                            content: button.dataset.content || '',

                            status: button.dataset.status || 'active'

                        };

                    }

                    editMode(data);

                } else {

                    createMode();

                }

            });

        }

        /*
        |--------------------------------------------------------------------------
        | Submit
        |--------------------------------------------------------------------------
        */

        if (formEl) {

            formEl.addEventListener('submit', async function(e) {

                e.preventDefault();

                if (submitBtn)
                    submitBtn.disabled = true;
                const fd = createFormData(this);
                const result = await Ajax.send(

                    TARGET,

                    this.dataset.operation,

                    fd

                );

                if (submitBtn)
                    submitBtn.disabled = false;

                handleAjaxResult(result, modalEl);
            });

        }

        /*
        |--------------------------------------------------------------------------
        | Delete & Toggle
        |--------------------------------------------------------------------------
        */

        document.addEventListener('click', async function(e) {
            const csrfToken = document.querySelector(
                'input[name="_csrf_token"]'
            )?.value || '';
            /*
            |--------------------------------------------------------------------------
            | Delete
            |--------------------------------------------------------------------------
            */

            const delBtn = e.target.closest('.js-delete-template');

            if (delBtn) {

                const id = delBtn.dataset.id;

                const title = delBtn.dataset.title || '';

                if (!(await confirmAction(`آیا از حذف این الگو مطمئن هستید؟\n\n${title}`))
                    .isConfirmed) {
                    return;
                }


                const fd = createFormData({
                    id: id,
                });

                const result = await Ajax.send(

                    TARGET,

                    OPERATION.DELETE,

                    fd

                );

                handleAjaxResult(result);

                return;

            }

            /*
            |--------------------------------------------------------------------------
            | Toggle Status
            |--------------------------------------------------------------------------
            */

            const toggleBtn = e.target.closest('.js-toggle-template');

            if (toggleBtn) {

                const id = toggleBtn.dataset.id;

                const title = toggleBtn.dataset.title || '';

                const active = toggleBtn.dataset.active === '1';
                if (!(await confirmAction(
                        `آیا می‌خواهید الگو "${title}" را ${active ? 'غیرفعال' : 'فعال'} کنید؟`))
                    .isConfirmed) {
                    return;
                }
                const fd = createFormData({
                    id: id,
                });

                const result = await Ajax.send(

                    TARGET,

                    OPERATION.TOGGLE,

                    fd

                );

                handleAjaxResult(result);

            }

        });

    })();
 
 
    // توابع JS شما بدون تغییر
    function insertVar(val) {
        const el = document.getElementById('templateContent');
        const start = el.selectionStart;
        const end = el.selectionEnd;
        const text = el.value;
        el.value = text.substring(0, start) + val + text.substring(end);
        el.focus();
        el.selectionStart = el.selectionEnd = start + val.length;
    }

    function insertSelectedVariable() {
        const select = document.getElementById('templateVariableSelect');
        if (select.value) {
            insertVar(select.value);
        }
    }
  (() => {

        const TARGET = '/sms/ajax_handler';

        const OPERATION = {
            GET_BRANCHES: 'get_category_branches',
            SAVE_BRANCHES: 'save_category_branches'
        };

        const form = document.getElementById('categoryBranchForm');
        const categorySelect = document.getElementById('category_id');
        const branchElement = document.getElementById('branch_ids');
        const saveBtn = document.getElementById('saveCategoryBranchesBtn');
        const selectAllBtn = document.getElementById('selectAllBranches');
        const clearBtn = document.getElementById('clearBranches');

        if (!form || !categorySelect || !branchElement) {
            return;
        }


        /*
        |--------------------------------------------------------------------------
        | انتخاب همه
        |--------------------------------------------------------------------------
        */

        if (selectAllBtn) {

            selectAllBtn.addEventListener('click', function() {

                const values = Array.from(
                    branchElement.options,
                    option => option.value
                );

                branchSelect.setValue(values);

            });

        }

        /*
        |--------------------------------------------------------------------------
        | حذف انتخاب‌ها
        |--------------------------------------------------------------------------
        */

        if (clearBtn) {

            clearBtn.addEventListener('click', function() {
                branchSelect.clear();
            });

        }

        /*
        |--------------------------------------------------------------------------
        | تغییر دسته
        |--------------------------------------------------------------------------
        */

        categorySelect.addEventListener('change', async function() {

            const categoryId = this.value;

            branchSelect.clear();

            if (!categoryId) {
                return;
            }

            branchSelect.disable();


            const formData = createFormData({
                category_id: categoryId,
            });

            try {

                const result = await Ajax.send(
                    TARGET,
                    OPERATION.GET_BRANCHES,
                    formData
                );

                if (!result.success) {

                    showError(result.message || 'خطا در دریافت اطلاعات');

                    return;
                }

                branchSelect.setValue(
                    (result.branch_ids || []).map(String)
                );

            } finally {

                branchSelect.enable();

            }

        });

        /*
        |--------------------------------------------------------------------------
        | ذخیره دسترسی شعب
        |--------------------------------------------------------------------------
        */

        form.addEventListener('submit', async function(e) {

            e.preventDefault();

            if (!categorySelect.value) {

                showError('ابتدا یک دسته انتخاب کنید.');

                return;
            }

            const fd = createFormData(form);
            saveBtn.disabled = true;
            saveBtn.innerHTML = 'در حال ثبت...';

            try {

                const result = await Ajax.send(
                    TARGET,
                    OPERATION.SAVE_BRANCHES,
                    fd
                );

                handleAjaxResult(result);

            } finally {

                saveBtn.disabled = false;
                saveBtn.innerHTML = 'ثبت دسترسی';

            }

        });

        /*
        |--------------------------------------------------------------------------
        | ریست فرم
        |--------------------------------------------------------------------------
        */

        form.addEventListener('reset', function() {

            setTimeout(function() {

                branchSelect.clear();

            }, 0);

        });

    })();

    // سرچ پذیر کردن تخصیص


    const categorySelect = new TomSelect('#category_id', {
    valueField: 'value',
    labelField: 'text',
    searchField: 'text',
    create: false,
    placeholder: 'انتخاب دسته...'
});

const branchSelect = new TomSelect('#branch_ids', {
    plugins: ['remove_button'],
    create: false,
    persist: false,
    hidePlaceholder: true,
    closeAfterSelect: false,
    placeholder: 'انتخاب شعب...'
});

(function() {
    const form = document.getElementById('inboundCallSmsSettingsForm');
    if (!form) return;
    const message = document.getElementById('inboundDefaultAccountMsg');
    const button = document.getElementById('inboundDefaultAccountSave');
    form.addEventListener('submit', async function(event) {
        event.preventDefault();
        button.disabled = true;
        message.textContent = 'در حال ذخیره...';
        try {
            const body = new FormData(form);
            body.append('operation', 'save_inbound_call_sms_settings');
            const response = await fetch('/sms/ajax_handler', {method: 'POST', body, credentials: 'same-origin'});
            const result = await response.json();
            message.textContent = result.message || (result.success ? 'ذخیره شد.' : 'ذخیره انجام نشد.');
        } catch (error) {
            message.textContent = 'خطا در ارتباط با سرور.';
        } finally {
            button.disabled = false;
        }
    });
})();
