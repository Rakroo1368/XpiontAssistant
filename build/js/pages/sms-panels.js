    (function() {
                // مسیرها (بعداً به route واقعی وصل می‌شوند)
const actions = {

    panelStore: 'sms_panels_store',
    panelUpdate: 'sms_panels_update',
    panelDelete: 'sms_panels_delete',

    accountStore: 'sms_accounts_store',
    accountUpdate: 'sms_accounts_update',
    accountDelete: 'sms_accounts_delete',

    numberStore: 'sms_numbers_store',
    numberUpdate: 'sms_numbers_update',
    numberDelete: 'sms_numbers_delete',

    setDefault: 'sms_numbers_set_default'

};
 const TARGET = '/sms/ajax_handler';
// ================= ACCOUNT MODAL =================

const accountModal = document.getElementById('accountModal');
const accountForm = document.getElementById('accountForm');

const accountTitle = document.getElementById('accountModalTitle');
const accountSubmit = document.getElementById('accountSubmitBtn');

let accountOperation = actions.accountStore;

accountModal.addEventListener('show.bs.modal', e => {

    const btn = e.relatedTarget;

    accountForm.reset();

    if (btn?.classList.contains('edit-account')) {

        const data = JSON.parse(btn.dataset.account || '{}');

        accountOperation = actions.accountUpdate;

        accountTitle.textContent = 'ویرایش اکانت';
        accountSubmit.textContent = 'ذخیره تغییرات';

        accountForm.id.value = data.id || '';
        accountForm.panel_id.value = data.panel_id || '';
        accountForm.account_name.value = data.account_name || '';
        accountForm.username.value = data.username || '';
        accountForm.password.value = data.password || '';
        accountForm.api_key.value = data.api_key || '';

        accountForm.is_active.checked = Number(data.is_active) === 1;

    } else {

        accountOperation = actions.accountStore;

        accountTitle.textContent = 'ایجاد اکانت';
        accountSubmit.textContent = 'ایجاد';

        accountForm.id.value = '';

    }

});

accountForm.addEventListener('submit', async function (e) {

    e.preventDefault();

    const fd = createFormData(this);

    const result = await Ajax.send(
        TARGET,
        accountOperation,
        fd
    );

    handleAjaxResult(result, accountModal);

});

document.querySelectorAll('.delete-account').forEach(btn => {

    btn.addEventListener('click', async () => {

        if (!(await confirmAction(
            'آیا از حذف این اکانت مطمئن هستید؟',
            'حذف اکانت'
        )).isConfirmed) {

            return;

        }

        const fd = createFormData({

            id: btn.dataset.id

        });

        const result = await Ajax.send(
            TARGET,
            actions.accountDelete,
            fd
        );

        handleAjaxResult(result);

    });

});

                // ================= PANEL MODAL =================

                const panelModal = document.getElementById('panelModal');
                const panelForm = document.getElementById('panelForm');

                const panelTitle = document.getElementById('panelModalTitle');
                const panelSubmit = document.getElementById('panelSubmitBtn');

                let panelOperation = actions.panelStore;

                panelModal.addEventListener('show.bs.modal', e => {

                    const btn = e.relatedTarget;

                    panelForm.reset();

                    if (btn?.classList.contains('edit-panel')) {

                        const data = JSON.parse(btn.dataset.panel || '{}');
                        panelOperation = actions.panelUpdate;

                        panelTitle.textContent = 'ویرایش پنل';
                        panelSubmit.textContent = 'ذخیره تغییرات';

                        panelForm.id.value = data.id || '';
                        panelForm.panel_name.value = data.panel_name || '';
                        panelForm.class_name.value = data.class_name || '';
                        panelForm.setting.value = data.setting || '';

                        panelForm.is_active.checked = Number(data.is_active) === 1;

                    } else {

                        panelOperation = actions.panelStore;

                        panelTitle.textContent = 'ایجاد پنل';
                        panelSubmit.textContent = 'ایجاد';

                        panelForm.id.value = '';
                    }

                });


                panelForm.addEventListener('submit', async function(e) {

                    e.preventDefault();

                    const fd = createFormData(this);
                    const result = await Ajax.send(
                        TARGET,
                        panelOperation,
                        fd);
                    handleAjaxResult(result, panelModal);

                });

                // ================= NUMBER MODAL =================
                const selectNumberModal = document.getElementById('selectNumberModal');
                const numberModal = document.getElementById('numberModal');
                const numberForm = document.getElementById('numberForm');

                const numberTitle = document.getElementById('numberModalTitle');
                const numberSubmit = document.getElementById('numberSubmitBtn');

                let numberOperation = actions.numberStore;

                numberModal.addEventListener('show.bs.modal', e => {

                    const btn = e.relatedTarget;

                    numberForm.reset();

                    if (btn?.classList.contains('edit-number')) {

                        const data = JSON.parse(btn.dataset.number || '{}');

                        numberOperation = actions.numberUpdate;

                        numberTitle.textContent = 'ویرایش شماره';
                        numberSubmit.textContent = 'ذخیره تغییرات';

                        numberForm.id.value = data.id || '';
                        numberForm.panel_id.value = data.panel_id || '';
                        numberForm.number.value = data.number || '';
                        numberForm.description.value = data.description || '';

                        numberForm.is_active.checked = Number(data.is_active) === 1;

                    } else {

                        numberOperation = actions.numberStore;

                        numberTitle.textContent = 'افزودن شماره';
                        numberSubmit.textContent = 'ایجاد';

                        numberForm.id.value = '';
                    }

                });


                numberForm.addEventListener('submit', async function(e) {

                    e.preventDefault();
                    const fd = createFormData(this);
                    const result = await Ajax.send(
                        TARGET,
                        numberOperation,
                        fd);
                    handleAjaxResult(result, numberModal);

                });
                // ================= DELETE BUTTONS =================

                document.querySelectorAll('.delete-panel').forEach(btn => {

                    btn.addEventListener('click', async () => {

                        if (!(await confirmAction('آیا از حذف این پنل مطمئن هستید؟', 'حذف پنل'))
                            .isConfirmed) {
                            return;
                        }

                        const fd = createFormData({
                            id: btn.dataset.id
                        });
                        const result = await Ajax.send(TARGET, actions.panelDelete, fd);
                        handleAjaxResult(result);

                    });

                });
                document.querySelectorAll('.delete-number').forEach(btn => {

                    btn.addEventListener('click', async () => {
                        if (!(await confirmAction('آیا از حذف این شماره مطمئن هستید؟', 'حذف شماره'))
                            .isConfirmed) {
                            return;
                        }

                        const fd = createFormData({
                            id: btn.dataset.id
                        });


                        const result = await Ajax.send(TARGET, actions.numberDelete, fd);
                        handleAjaxResult(result);
                    });

                });

                // ================= SELECT DEFAULT NUMBER =================

                document.querySelectorAll('.select-number').forEach(btn => {

                    btn.addEventListener('click', () => {

                        document.getElementById('selectPanelId').value = btn.dataset.panel;

                        const numbers = JSON.parse(btn.dataset.numbers || '[]');

                        let html = '';

                        if (!numbers.length) {

                            html = `<div class="alert alert-warning">
                    برای این پنل شماره‌ای ثبت نشده است.
                  </div>`;

                        } else {

                            numbers.forEach(n => {

                                html += `
                <div class="form-check mb-2">

                    <input
                        class="form-check-input"
                        type="radio"
                        name="number_id"
                        value="${n.id}"
                        ${Number(n.is_active)===1 ? 'checked' : ''}
                    >

                    <label class="form-check-label">

                        <strong>${n.number}</strong>

                        ${
                            n.description
                            ? `<small class="text-muted d-block">${n.description}</small>`
                            : ''
                        }

                    </label>

                </div>`;
                            });

                        }

                        document.getElementById('numbersList').innerHTML = html;

                    });

                });

                document.querySelector('#selectNumberModal form')
                    .addEventListener('submit', async function(e) {

                        e.preventDefault();

                        const fd = createFormData({
                            panel_id: document.getElementById('selectPanelId').value,
                            number_id: this.number_id.value
                        });

                        const result = await Ajax.send(TARGET, actions.setDefault, fd);
                        handleAjaxResult(result, selectNumberModal);
                    });



            })();

(function () {
 const TARGET = '/sms/ajax_handler';
    const form = document.getElementById('accountBranchesForm');

    const accountSelect =
        document.getElementById('account_id');

    const branchElement =
        document.getElementById('account_branch_ids');

    if (!form || !accountSelect || !branchElement) {
        return;
    }

    const branchSelect =
        branchElement.tomselect ??
        new TomSelect(branchElement, {

            plugins: ['remove_button'],

            hidePlaceholder: true,

            closeAfterSelect: false,

            persist: false,

            placeholder: 'انتخاب شعب...'

        });

    //==================================
    // انتخاب همه
    //==================================

    document
        .getElementById('selectAllAccountBranches')
        ?.addEventListener('click', function () {

            const values = Array
                .from(branchElement.options)
                .map(option => option.value);

            branchSelect.setValue(values);

        });

    //==================================
    // حذف همه
    //==================================

    document
        .getElementById('clearAccountBranches')
        ?.addEventListener('click', function () {

            branchSelect.clear();

        });

    //==================================
    // دریافت شعب اکانت
    //==================================

    accountSelect.addEventListener(
        'change',
        async function () {

            branchSelect.clear();

            if (!this.value) {
                return;
            }

            branchSelect.disable();

            const fd = createFormData({

                account_id: this.value

            });

            const result = await Ajax.send(

                TARGET,

                'get_branch_sms_accounts',

                fd

            );

            branchSelect.enable();

            if (result.success) {

                branchSelect.setValue(

                    (result.branch_ids ?? []).map(String)

                );

            }

            handleAjaxResult(
                result,
                null,
                false
            );

        });

    //==================================
    // ذخیره
    //==================================

    form.addEventListener(
        'submit',
        async function (e) {

            e.preventDefault();

            const fd =
                createFormData(form);

            const result =
                await Ajax.send(

                    TARGET,

                    'add_branch_sms_accounts',

                    fd

                );

            handleAjaxResult(
                result,
                null,
                false
            );

        });

    //==================================
    // reset
    //==================================

    form.addEventListener(
        'reset',
        function () {

            setTimeout(function () {

                branchSelect.clear();

            }, 0);

        });

})();




      // مربوط به جداول
          const panelsTable = new ClientTable({

        table: '#panelsTable',

        pageSize: 10,

        paginationContainer: '#panelsPagination'

    });

    panelsTable.init();
    
        const panelsSearch = document.getElementById('panelsSearch');

if (panelsSearch) {
    panelsSearch.addEventListener('input', function() {
        panelsTable.filter(this.value);
    });
}

    const numbersTable = new ClientTable({

        table: '#numbersTable',

        pageSize: 10,

        paginationContainer: '#numbersPagination'

    });

    numbersTable.init();
    
    const numbersSearch = document.getElementById('numbersSearch');

if (numbersSearch) {
    numbersSearch.addEventListener('input', function() {
        numbersTable.filter(this.value);
    });
}


        const accountsTable = new ClientTable({

    table: '#accountsTable',

    pageSize: 10,

    paginationContainer: '#accountsPagination'

});

accountsTable.init();
    const accountsSearch = document.getElementById('accountsSearch');

if (accountsSearch) {
    accountsSearch.addEventListener('input', function() {
        accountsTable.filter(this.value);
    });
}



    // سرچ پذیری در تخصیص 
        const accountSelect = new TomSelect('#account_id', {
        create: false,
        allowEmptyOption: true,
        placeholder: 'انتخاب اکانت...',
        searchField: ['text'],
        maxOptions: 100
    });
    // const accountBranchSelect = new TomSelect('#account_branch_ids', {
    //     plugins: ['remove_button'],
    //     create: false,
    //     hidePlaceholder: true,
    //     closeAfterSelect: false,
    //     persist: false,
    //     placeholder: 'انتخاب شعب...',
    //     searchField: ['text'],
    //     maxOptions: 100
    // });