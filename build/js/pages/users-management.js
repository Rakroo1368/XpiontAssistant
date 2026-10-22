    const targetPhpFile = '/users-management/ajax-handler';

    document.addEventListener('DOMContentLoaded', () => {

        const UNIT_OPERATIONS = {
            CREATE: 'unit_store',
            UPDATE: 'unit_update',
            DELETE: 'unit_delete'
        };

        function resetUnitForm() {

            unitForm.reset();

            unitId.value = '';

            unitStatus.checked = true;
        }

        function fillUnitForm(unit) {

            unitId.value = unit.id ?? '';
            unitName.value = unit.name ?? '';
            unitStatus.checked = Number(unit.is_active) === 1;
        }

        async function submitUnit(operation) {

            const fd = createFormData(unitForm);
            const result = await Ajax.send(
                targetPhpFile,
                operation,
                fd
            );

            handleAjaxResult(result, unitModal);

        }

        async function deleteUnit(id, name) {

            if (!(await confirmAction(`آیا از حذف واحد "${name}" مطمئن هستید؟`))
                .isConfirmed) {
                return;
            }

            const formData = createFormData({
                id: id,
            });


            const result = await Ajax.send(
                targetPhpFile,
                UNIT_OPERATIONS.DELETE,
                formData
            );

            handleAjaxResult(result);

        }

        (function() {

            const modal = document.getElementById('unitModal');
            const table = document.getElementById('unitsTable');

            if (!modal || !table) {
                return;
            }

            modal.addEventListener('show.bs.modal', function(e) {

                const btn = e.relatedTarget;

                if (!btn) {
                    return;
                }

                const mode = btn.dataset.mode ?? 'create';

                if (mode === 'edit') {

                    let unit = {};

                    try {
                        unit = JSON.parse(btn.dataset.unit ?? '{}');
                    } catch (_) {}

                    unitModalTitle.textContent = 'ویرایش واحد';
                    unitSubmitBtn.textContent = 'ذخیره تغییرات';

                    fillUnitForm(unit);

                    unitForm.dataset.operation = UNIT_OPERATIONS.UPDATE;

                    return;
                }

                resetUnitForm();

                unitModalTitle.textContent = 'ایجاد واحد';
                unitSubmitBtn.textContent = 'ایجاد';

                unitForm.dataset.operation = UNIT_OPERATIONS.CREATE;

            });

            unitForm.addEventListener('submit', async function(e) {

                e.preventDefault();

                await submitUnit(
                    unitForm.dataset.operation
                );

            });

            table.addEventListener('click', async function(e) {

                const btn = e.target.closest('[data-action="delete"]');

                if (!btn) {
                    return;
                }

                await deleteUnit(
                    btn.dataset.id,
                    btn.dataset.name
                );

            });

        })();


(function () {

    const modal = document.getElementById('userModal');
    const table = document.getElementById('usersTable');

    if (!modal || !table) {
        return;
    }

    // =========================
    // Tom Select
    // =========================

    const branchSelectElement = document.getElementById('branchId');
    const roleSelectElement = document.getElementById('roleId');

    const branchSelect = branchSelectElement
        ? new TomSelect(branchSelectElement, {
            create: false,
            searchField: ['text'],
            placeholder: 'جستجوی شعبه...',
            allowEmptyOption: false
        })
        : null;

    const roleSelect = roleSelectElement
        ? new TomSelect(roleSelectElement, {
            create: false,
            searchField: ['text'],
            placeholder: 'جستجوی نقش...',
            allowEmptyOption: false
        })
        : null;


    // =========================
    // Modal
    // =========================

    modal.addEventListener('show.bs.modal', function (e) {

        const btn = e.relatedTarget;

        if (!btn) {
            return;
        }

        const mode = btn.dataset.mode ?? 'create';


        // =========================
        // Edit
        // =========================

        if (mode === 'edit') {

            let user = {};

            try {
                user = JSON.parse(btn.dataset.user ?? '{}');
            } catch (_) {
                user = {};
            }

            userModalTitle.textContent = 'ویرایش کاربر';
            userSubmitBtn.textContent = 'ذخیره تغییرات';

            userId.value = user.id ?? '';
            fullName.value = user.full_name ?? '';
            username.value = user.username ?? '';

            // نقش
            if (roleSelect) {
                roleSelect.setValue(
                    String(user.role_id ?? ''),
                    true
                );
            }

            // شعبه
            if (branchSelect) {
                branchSelect.setValue(
                    String(user.branch_id ?? ''),
                    true
                );
            }

            userStatus.checked = Number(user.status) === 1;

            password.value = '';
            password.required = false;

            userForm.dataset.operation = 'user_update';

            return;
        }


        // =========================
        // Create
        // =========================

        userForm.reset();

        userModalTitle.textContent = 'ایجاد کاربر';
        userSubmitBtn.textContent = 'ایجاد';

        userId.value = '';

        password.value = '';
        password.required = true;

        userStatus.checked = true;

        userForm.dataset.operation = 'user_store';


        // پاک کردن Tom Select
        if (roleSelect) {
            roleSelect.clear(true);
        }

        if (branchSelect) {
            branchSelect.clear(true);
        }

    });


    // =========================
    // Submit
    // =========================

    userForm.addEventListener('submit', async function (e) {

        e.preventDefault();

        console.log(userStatus.checked);
        console.log(userStatus.value);

        const formData = createFormData(userForm);

        const result = await Ajax.send(
            targetPhpFile,
            userForm.dataset.operation,
            formData
        );

        handleAjaxResult(result, modal);

    });


    // =========================
    // Delete
    // =========================

    table.addEventListener('click', async function (e) {

        const btn = e.target.closest('[data-action="delete"]');

        if (!btn) {
            return;
        }

        if (!(await confirmAction('حذف کاربر انجام شود؟')).isConfirmed) {
            return;
        }

        const formData = createFormData({
            id: btn.dataset.id,
        });

        const result = await Ajax.send(
            targetPhpFile,
            'user_delete',
            formData
        );

        handleAjaxResult(result, null);

    });

})();


        (function() {

            const form = document.getElementById('userBranchesForm');
            const userSelect = document.getElementById('user_id');
            const branchElement = document.getElementById('branch_ids');

            if (!form || !userSelect || !branchElement) {
                return;
            }

            const branchSelect = branchElement.tomselect ??
                new TomSelect(branchElement, {
                    plugins: ['remove_button'],
                    hidePlaceholder: true,
                    closeAfterSelect: false,
                    persist: false,
                    placeholder: 'انتخاب شعب...'
                });

            //==========================
            // انتخاب همه شعب
            //==========================

            document.getElementById('selectAllBranches')
                ?.addEventListener('click', function() {

                    const values = Array
                        .from(branchElement.options)
                        .map(option => option.value);

                    branchSelect.setValue(values);

                });

            //==========================
            // حذف همه شعب
            //==========================

            document.getElementById('clearBranches')
                ?.addEventListener('click', function() {

                    branchSelect.clear();

                });

            //==========================
            // دریافت شعب کاربر
            //==========================

            userSelect.addEventListener('change', async function() {

                branchSelect.clear();

                if (!this.value) {
                    return;
                }

                branchSelect.disable();
                const formData = createFormData({
                    user_id: this.value,
                });


                const result = await Ajax.send(
                    targetPhpFile,
                    'get_user_branches',
                    formData
                );

                branchSelect.enable();

                if (result.success) {

                    branchSelect.setValue(
                        (result.branch_ids ?? []).map(String)
                    );

                }
                handleAjaxResult(result, null, false);

            });

            //==========================
            // ثبت شعب کاربر
            //==========================

            form.addEventListener('submit', async function(e) {

                e.preventDefault();

                const fd = createFormData(form);

                const result = await Ajax.send(
                    targetPhpFile,
                    'add_users_branches',
                    fd
                );

                handleAjaxResult(result, null, false);


            });

            //==========================
            // Reset
            //==========================

            form.addEventListener('reset', function() {

                setTimeout(() => {

                    branchSelect.clear();

                }, 0);

            });

        })();

        // Delete Unit
        // Delete User

    });

    // مربوط به جدول ها
    
 const unitsTable = new ClientTable({
    table: '#unitsTable',
    pageSize: 10,
    paginationContainer: '#unitsPagination'
});

unitsTable.init();

const unitsSearch = document.getElementById('unitsSearch');

if (unitsSearch) {
    unitsSearch.addEventListener('input', function() {
        unitsTable.filter(this.value);
    });
}





const usersTable = new ClientTable({

    table: '#usersTable',

    pageSize: 10,

    paginationContainer: '#usersPagination'

});

usersTable.init();

const usersSearch =
    document.getElementById('usersSearch');

if (usersSearch) {

    usersSearch.addEventListener(
        'input',
        function() {

            usersTable.filter(this.value);

        }
    );

}
// سرچ پذیری در تخصیص
const userSelect = new TomSelect('#user_id', {
    valueField: 'value',
    labelField: 'text',
    searchField: 'text',
    create: false,
    placeholder: 'انتخاب کاربر...'
});

const branchSelect = new TomSelect('#branch_ids', {
    plugins: ['remove_button'],
    create: false,
    persist: false,
    hidePlaceholder: true,
    closeAfterSelect: false,
    placeholder: 'انتخاب شعب...'
});


