const {
    allRoles,
    rolePermMap,
    treeRoles
} = window.AppData;


    const targetPhpFile = '/roles-management/ajax-handler';

    const ROLE_OPERATIONS = {
        CREATE: 'roles_store',
        UPDATE: 'roles_update',
        DELETE: 'roles_delete',
        DETAILS: 'get_role_details',
    };
    /*
    ============================================
    Role Details
    ============================================
    */

    (function() {

        const roleDetailsModal =
            new bootstrap.Modal(
                document.getElementById('roleDetailsModal')
            );

        const roleNameEl =
            document.getElementById('detailRoleName');

        const roleSlugEl =
            document.getElementById('detailRoleSlug');

        const parentRoleEl =
            document.getElementById('detailParentRole');

        const usersCountEl =
            document.getElementById('detailUsersCount');

        const usersContainer =
            document.getElementById('roleUsersContainer');

        const childrenContainer =
            document.getElementById('roleChildrenContainer');

        const permissionsContainer =
            document.getElementById('rolePermissionsContainer');

        const loader =
            document.getElementById('roleDetailsLoader');

        const body =
            document.getElementById('roleDetailsBody');

        /*
        ============================================
        Functions
        ============================================
        */

        function resetRoleDetails() {

            roleNameEl.textContent = '';
            roleSlugEl.textContent = '';
            parentRoleEl.textContent = '';
            usersCountEl.textContent = '';

            usersContainer.innerHTML = '';
            childrenContainer.innerHTML = '';
            permissionsContainer.innerHTML = '';

            loader.classList.remove('d-none');
            body.classList.add('d-none');

        }

        function showRoleDetails() {

            loader.classList.add('d-none');
            body.classList.remove('d-none');

        }

        function renderRoleDetails(role) {

            roleNameEl.textContent =
                role.role_name || '-';

            roleSlugEl.textContent =
                role.role_slug || '-';

            parentRoleEl.textContent =
                role.parent_role_name || 'ندارد';

            usersCountEl.textContent =
                role.users.length;

            renderUsers(role.users);
            renderChildren(role.children);
            renderPermissions(role.permissions);

        }

        async function loadRoleDetails(roleId) {

            resetRoleDetails();

            roleDetailsModal.show();

            const formData =
                createFormData({
                    roleId
                });

            const result =
                await Ajax.send(
                    targetPhpFile,
                    ROLE_OPERATIONS.DETAILS,
                    formData
                );

            if (!result.success) {

                handleAjaxResult(
                    result,
                    roleDetailsModal
                );

                return;
            }

            renderRoleDetails(result.role);

            showRoleDetails();

        }

function renderUsers(users) {

    if (!users.length) {

        usersContainer.innerHTML =
            '<div class="text-muted">کاربری ثبت نشده است</div>';

        return;
    }

    usersContainer.innerHTML = `
        <div class="role-users-grid">

            ${users.map(user => `
                <div class="role-user-card">

                    <div class="fw-bold">
                        ${escapeHtml(user.full_name)}
                    </div>

                    <small class="text-muted">
                        ${escapeHtml(user.username)}
                    </small>

                </div>
            `).join('')}

        </div>
    `;
}
        function renderChildren(children) {

            if (!children.length) {

                childrenContainer.innerHTML =
                    '<span class="text-muted">زیرمجموعه ندارد</span>';

                return;

            }

            childrenContainer.innerHTML =
                children.map(child => `
                <span class="badge bg-primary m-1">
                    ${escapeHtml(child.role_name)}
                </span>
            `).join('');

        }

        function renderPermissions(permissions) {

            if (!permissions.length) {

                permissionsContainer.innerHTML =
                    '<span class="text-muted">دسترسی ثبت نشده</span>';

                return;

            }

            permissionsContainer.innerHTML =
                permissions.map(permission => `
                <span class="badge bg-success m-1">
                    ${escapeHtml(permission.permissions_name)}
                </span>
            `).join('');

        }

        function escapeHtml(value) {

            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

        }

        /*
        ============================================
        Events
        ============================================
        */

        document.addEventListener(
            'click',
            async function(e) {

                const button =
                    e.target.closest('.btn-role-details');

                if (!button) {
                    return;
                }

                await loadRoleDetails(
                    button.dataset.roleId
                );

            }
        );

    })();



    /*
    ============================================
    Roles
    ============================================
    */

    (function() {

        const roleModal =
            new bootstrap.Modal(document.getElementById('roleModal'));

        const roleForm =
            document.getElementById('roleForm');

        const roleModalTitle =
            document.getElementById('roleModalTitle');

        const roleSubmitBtn =
            document.getElementById('roleSubmitBtn');

        const roleId =
            document.getElementById('roleId');

        const roleName =
            document.getElementById('roleName');

        const roleSlug =
            document.getElementById('roleSlug');

        const unitId =
            document.getElementById('unitId');

        const parentId =
            document.getElementById('parentId');

        const rolesTable =
            document.getElementById('rolesTable');

        function resetRoleForm() {

            roleForm.reset();

            roleId.value = '';
            roleSlug.readOnly = false;
            roleName.readOnly = false;
            unitId.disabled = false;
            parentId.disabled = false;

            loadParentRoles('');

        }

        function fillRoleForm(role) {

            roleId.value =
                role.id ?? '';

            roleName.value =
                role.role_name ?? '';

            roleSlug.value =
                role.role_slug ?? '';
            const isRootRole = role.role_slug === 'super-admin';
            roleSlug.readOnly = isRootRole;
            roleName.readOnly = isRootRole;
            unitId.disabled = isRootRole;
            parentId.disabled = isRootRole;

            unitId.value =
                role.unit_id ?? '';

            loadParentRoles(
                role.unit_id,
                role.parent_role_id,
                role.id
            );

        }

        function loadParentRoles(unitId, selectedParent = '', currentRoleId = '') {

            const defaultParentId = Number(window.AppData?.defaultParentRoleId || 0);
            const defaultParentName = window.AppData?.defaultParentRoleName || 'نقش والد';
            parentId.innerHTML = `<option value="${defaultParentId}">والد پیش‌فرض: ${defaultParentName}</option>`;

            const descendants = new Set();
            if (currentRoleId) {
                const queue = [Number(currentRoleId)];
                while (queue.length) {
                    const parent = queue.shift();
                    allRoles.filter(role => Number(role.parent_role_id) === parent).forEach(child => {
                        const childId = Number(child.id);
                        if (!descendants.has(childId)) {
                            descendants.add(childId);
                            queue.push(childId);
                        }
                    });
                }
            }

            allRoles
                .filter(role => {
                    const isRoot = role.role_slug === 'super-admin';
                    const sameUnit = role.unit_id !== null && String(role.unit_id) === String(unitId);
                    return (isRoot || sameUnit) &&
                        Number(role.id) !== Number(currentRoleId) &&
                        Number(role.id) !== defaultParentId &&
                        !descendants.has(Number(role.id));
                })
                .forEach(role => {
                    const option = document.createElement('option');
                    option.value = role.id;
                    option.textContent = role.role_name;
                    if (String(role.id) === String(selectedParent)) option.selected = true;
                    parentId.appendChild(option);
                });

            if (selectedParent === null || selectedParent === '' || typeof selectedParent === 'undefined') {
                parentId.value = String(defaultParentId || '');
            }
        }

        async function submitRole(operation) {

            const formData =
                createFormData(roleForm);

            const result = await Ajax.send(
                targetPhpFile,
                operation,
                formData
            );

            handleAjaxResult(
                result,
                roleModal
            );

        }

        async function deleteRole(id, name) {

            if (!(await confirmAction(
                    `آیا از حذف نقش "${name}" مطمئن هستید؟`
                )).isConfirmed) {
                return;
            }

            const formData = createFormData({
                id
            });

            const result = await Ajax.send(
                targetPhpFile,
                ROLE_OPERATIONS.DELETE,
                formData
            );

            handleAjaxResult(result);

        }

        /*
        ============================================
        Events
        ============================================
        */

        unitId.addEventListener('change', () => {

            loadParentRoles(
                unitId.value,
                '',
                roleId.value
            );

        });

        roleModal._element.addEventListener(
            'show.bs.modal',
            (event) => {

                const button = event.relatedTarget;

                const mode =
                    button?.dataset.mode ?? 'create';

                if (mode === 'edit') {

                    const role =
                        JSON.parse(button.dataset.role);

                    fillRoleForm(role);

                    roleModalTitle.textContent =
                        'ویرایش نقش';

                    roleSubmitBtn.textContent =
                        'ذخیره تغییرات';

                    roleForm.dataset.operation =
                        ROLE_OPERATIONS.UPDATE;

                } else {

                    resetRoleForm();

                    roleModalTitle.textContent =
                        'ایجاد نقش';

                    roleSubmitBtn.textContent =
                        'ایجاد';

                    roleForm.dataset.operation =
                        ROLE_OPERATIONS.CREATE;

                }

            }
        );

        roleForm.addEventListener(
            'submit',
            async (e) => {

                e.preventDefault();

                await submitRole(
                    roleForm.dataset.operation
                );

            }
        );

        rolesTable.addEventListener(
            'click',
            async (e) => {

                const btn =
                    e.target.closest('[data-action="delete"]');

                if (!btn) {
                    return;
                }

                await deleteRole(
                    btn.dataset.id,
                    btn.dataset.name
                );

            }
        );

    })();



    /*
    ============================================
    Role Permissions
    ============================================
    */
    const ROLE_PERMISSION_OPERATIONS = {
        UPDATE: 'update_permissions_access',
    };

    (function() {
        const rolePermissionsForm = document.getElementById('rolePermissionsForm');
        if (!rolePermissionsForm) return;

        const roleSelect = document.getElementById('roleSelect');
        const permissionCheckboxes = [...rolePermissionsForm.querySelectorAll('.perm-checkbox')];
        const moduleSelectAll = [...rolePermissionsForm.querySelectorAll('.select-all-module')];
        const searchInput = document.getElementById('permSearch');
        const selectedCount = document.getElementById('rolePermissionSelectedCount');
        const saveButton = document.getElementById('saveRolePermissions');
        const numberFormat = new Intl.NumberFormat('fa-IR');

        function updateModuleState() {
            rolePermissionsForm.querySelectorAll('[data-role-module]').forEach(module => {
                const boxes = [...module.querySelectorAll('.perm-checkbox')];
                const selected = boxes.filter(box => box.checked).length;
                const selectAll = module.querySelector('.select-all-module');
                if (!selectAll) return;
                selectAll.checked = boxes.length > 0 && selected === boxes.length;
                selectAll.indeterminate = selected > 0 && selected < boxes.length;
            });

            const totalSelected = permissionCheckboxes.filter(box => box.checked).length;
            const hasRole = Boolean(roleSelect.value);
            permissionCheckboxes.forEach(box => { box.disabled = !hasRole; });
            moduleSelectAll.forEach(box => { box.disabled = !hasRole; });
            selectedCount.textContent = numberFormat.format(totalSelected) + ' دسترسی انتخاب‌شده';
            saveButton.disabled = !hasRole;
        }

        function resetPermissions() {
            permissionCheckboxes.forEach(box => { box.checked = false; });
            updateModuleState();
        }

        function applyRolePermissions(roleId) {
            resetPermissions();
            if (roleId && rolePermMap[roleId]) {
                const permissions = rolePermMap[roleId].map(Number);
                permissionCheckboxes.forEach(box => {
                    box.checked = permissions.includes(Number(box.value));
                });
            }
            updateModuleState();
        }

        function toggleModulePermissions(moduleElement, checked) {
            moduleElement.querySelectorAll('.perm-checkbox').forEach(box => {
                box.checked = checked;
            });
            updateModuleState();
        }

        function filterPermissions(query) {
            const term = query.trim().toLocaleLowerCase();
            rolePermissionsForm.querySelectorAll('[data-role-module]').forEach(module => {
                let visibleCount = 0;
                module.querySelectorAll('.role-permission-item').forEach(item => {
                    const text = [item.dataset.name, item.dataset.slug, item.dataset.module]
                        .join(' ').toLocaleLowerCase();
                    const visible = text.includes(term);
                    item.hidden = !visible;
                    if (visible) visibleCount++;
                });
                module.hidden = visibleCount === 0;
            });
        }

        async function submitRolePermissions() {
            if (!roleSelect.value) return;
            saveButton.disabled = true;
            const formData = createFormData(rolePermissionsForm);
            const result = await Ajax.send(
                targetPhpFile,
                ROLE_PERMISSION_OPERATIONS.UPDATE,
                formData
            );
            handleAjaxResult(result, null, false);
            updateModuleState();
        }

        roleSelect.addEventListener('change', function() {
            applyRolePermissions(this.value);
        });

        moduleSelectAll.forEach(box => {
            box.addEventListener('change', function() {
                const module = this.closest('[data-role-module]');
                if (module) toggleModulePermissions(module, this.checked);
            });
        });

        permissionCheckboxes.forEach(box => {
            box.addEventListener('change', updateModuleState);
        });

        searchInput.addEventListener('input', function() {
            filterPermissions(this.value);
        });

        rolePermissionsForm.addEventListener('submit', async function(event) {
            event.preventDefault();
            await submitRolePermissions();
        });

        applyRolePermissions(roleSelect.value);
    })();

    /*
    ============================================
    Permissions
    ============================================
    */
    const PERMISSION_OPERATIONS = {
        CREATE: 'permissions_store',
        UPDATE: 'permissions_update',
        DELETE: 'permissions_delete',
    };

    (function() {

        const permissionModal =
            document.getElementById('permissionModal');

        const permissionForm =
            document.getElementById('permissionForm');

        const permissionModalTitle =
            document.getElementById('permissionModalTitle');

        const permissionSubmitBtn =
            document.getElementById('permissionSubmitBtn');

        const permissionId =
            document.getElementById('permissionId');

        const permissionName =
            document.getElementById('permissionName');

        const permissionSlug =
            document.getElementById('permissionSlug');

        const permissionModule =
            document.getElementById('permissionModule');

        const permissionsTable =
            document.getElementById('permissionsTable');

        /*
        ============================================
        Functions
        ============================================
        */

        function resetPermissionForm() {

            permissionForm.reset();

            permissionId.value = '';

        }

        function fillPermissionForm(permission) {

            permissionId.value =
                permission.id ?? '';

            permissionName.value =
                permission.permissions_name ?? '';

            permissionSlug.value =
                permission.permissions_slug ?? '';

            permissionModule.value =
                permission.permissions_module ?? '';

        }

        async function submitPermission(operation) {

            const formData =
                createFormData(permissionForm);

            const result = await Ajax.send(
                targetPhpFile,
                operation,
                formData
            );

            handleAjaxResult(
                result,
                permissionModal
            );

        }

        async function deletePermission(id, name) {

            if (!(await confirmAction(
                    `آیا از حذف دسترسی "${name}" مطمئن هستید؟`
                )).isConfirmed) {
                return;
            }

            const formData =
                createFormData({
                    id
                });

            const result = await Ajax.send(
                targetPhpFile,
                PERMISSION_OPERATIONS.DELETE,
                formData
            );

            handleAjaxResult(result);

        }

        /*
        ============================================
        Events
        ============================================
        */

        permissionModal.addEventListener(
            'show.bs.modal',
            function(event) {

                const button =
                    event.relatedTarget;

                const mode =
                    button?.dataset.mode ?? 'create';

                if (mode === 'edit') {

                    fillPermissionForm(
                        JSON.parse(button.dataset.permission)
                    );

                    permissionModalTitle.textContent =
                        'ویرایش دسترسی';

                    permissionSubmitBtn.textContent =
                        'ذخیره تغییرات';

                    permissionForm.dataset.operation =
                        PERMISSION_OPERATIONS.UPDATE;

                } else {

                    resetPermissionForm();

                    permissionModalTitle.textContent =
                        'ایجاد دسترسی';

                    permissionSubmitBtn.textContent =
                        'ایجاد';

                    permissionForm.dataset.operation =
                        PERMISSION_OPERATIONS.CREATE;

                }

            }
        );

        permissionForm.addEventListener(
            'submit',
            async function(e) {

                e.preventDefault();

                await submitPermission(
                    permissionForm.dataset.operation
                );

            }
        );

        permissionsTable.addEventListener(
            'click',
            async function(e) {

                const button =
                    e.target.closest('[data-action="delete"]');

                if (!button) {
                    return;
                }

                await deletePermission(
                    button.dataset.id,
                    button.dataset.name
                );

            }
        );

    })();


    //=====================================
    // Tree Roles
    //=====================================



    (function() {

        const treeRoleModal =
            new bootstrap.Modal(document.getElementById('treeRoleModal'));

        const treeRoleForm =
            document.getElementById('treeRoleForm');

        const treeRoleId =
            document.getElementById('treeRoleId');

        const treeParentRoleId =
            document.getElementById('treeParentRoleId');

        const treeRoleName =
            document.getElementById('treeRoleName');

        const treeRoleSlug =
            document.getElementById('treeRoleSlug');

        const treeUnitId =
            document.getElementById('treeUnitId');

        const treeParentRoleName =
            document.getElementById('treeParentRoleName');

        const treeRoleModalTitle =
            document.getElementById('treeRoleModalTitle');

        const treeRoleSubmitBtn =
            document.getElementById('treeRoleSubmitBtn');

        const unitWrapper =
            document.getElementById('unitWrapper');

        function resetTreeRoleForm() {

            treeRoleForm.reset();

            treeRoleId.value = '';
            treeParentRoleId.value = '';
            treeRoleName.value = '';
            treeRoleSlug.value = '';
            treeRoleName.readOnly = false;
            treeRoleSlug.readOnly = false;
            treeUnitId.disabled = false;
            treeUnitId.value = '';

            treeParentRoleName.textContent = 'ندارد';

            unitWrapper.classList.remove('d-none');
            treeUnitId.required = true;
        }

        function fillTreeRoleForm(role, parent = null) {

            treeRoleId.value =
                role.id ?? '';

            if (role.parent_role_id !== undefined) {
                treeParentRoleId.value = role.parent_role_id;
            }

            treeRoleName.value =
                role.role_name ?? '';

            treeRoleSlug.value =
                role.role_slug ?? '';

            const isRootRole = role.role_slug === 'super-admin';
            treeRoleName.readOnly = isRootRole;
            treeRoleSlug.readOnly = isRootRole;
            treeUnitId.disabled = isRootRole;

            treeParentRoleName.textContent =
                parent?.role_name ?? 'ندارد';

            if (isRootRole) {
                unitWrapper.classList.add('d-none');
                treeUnitId.required = false;
                treeUnitId.value = role.unit_id ?? '1';
            } else if (
                !parent ||
                parent.role_slug === 'super-admin' ||
                !parent.unit_id ||
                Number(parent.unit_id) === 0
            ) {

                // نقش‌های زیرمجموعه ریشه می‌توانند واحد سازمانی خود را
                // انتخاب کنند؛ از جمله واحد مدیریت سیستم برای کارشناس سیستم.
                unitWrapper.classList.remove('d-none');
                treeUnitId.required = true;
                treeUnitId.value = role.unit_id ?? '';

            } else {

                unitWrapper.classList.add('d-none');
                treeUnitId.required = false;
                treeUnitId.value = parent.unit_id;
            }
        }

        async function submitTreeRole(operation) {

            const formData =
                createFormData(treeRoleForm);

            const result = await Ajax.send(
                targetPhpFile,
                operation,
                formData
            );

            handleAjaxResult(
                result,
                treeRoleModal
            );
        }

        async function deleteTreeRole(id, name) {

            const hasChildren = treeRoles.some(
                role => Number(role.parent_role_id) === Number(id)
            );

            if (hasChildren) {

                showToast(
                    'error',
                    'این نقش دارای زیرمجموعه است.'
                );

                return;
            }

            if (!(await confirmAction(
                    `آیا از حذف نقش "${name}" مطمئن هستید؟`
                )).isConfirmed) {
                return;
            }

            const formData = createFormData({
                id
            });

            const result = await Ajax.send(
                targetPhpFile,
                ROLE_OPERATIONS.DELETE,
                formData
            );

            handleAjaxResult(result);
        }

        /*
        ============================================
        Events
        ============================================
        */

        document.addEventListener('click', async (e) => {

            /*
            ----------------------------
            Add Child Role
            ----------------------------
            */

            let btn = e.target.closest('.btn-role-add');

            if (btn) {

                resetTreeRoleForm();

                const parentId =
                    Number(btn.dataset.roleId);

                const parent =
                    treeRoles.find(
                        role => Number(role.id) === parentId
                    );

                treeParentRoleId.value = parentId;

                treeParentRoleName.textContent =
                    btn.dataset.roleName;

                fillTreeRoleForm({}, parent);

                treeRoleModalTitle.textContent =
                    'ایجاد زیر نقش';

                treeRoleSubmitBtn.textContent =
                    'ایجاد';

                treeRoleForm.dataset.operation =
                    ROLE_OPERATIONS.CREATE;

                treeRoleModal.show();

                return;
            }

            /*
            ----------------------------
            Edit
            ----------------------------
            */

            btn = e.target.closest('.btn-role-edit');

            if (btn) {

                const role =
                    JSON.parse(btn.dataset.role);

                const parent =
                    treeRoles.find(
                        item => Number(item.id) === Number(role.parent_role_id)
                    );

                fillTreeRoleForm(role, parent);

                treeRoleModalTitle.textContent =
                    'ویرایش نقش';

                treeRoleSubmitBtn.textContent =
                    'ذخیره تغییرات';

                treeRoleForm.dataset.operation =
                    ROLE_OPERATIONS.UPDATE;

                treeRoleModal.show();

                return;
            }

            /*
            ----------------------------
            Delete
            ----------------------------
            */

            btn = e.target.closest('.btn-role-delete');

            if (btn) {

                await deleteTreeRole(
                    btn.dataset.roleId,
                    btn.dataset.roleName
                );

            }

        });

        treeRoleForm.addEventListener('submit', async (e) => {

            e.preventDefault();

            await submitTreeRole(
                treeRoleForm.dataset.operation
            );

        });

    })();


    // مربوط به سرچ جدول ها
    const rolesTable = new ClientTable({

        table: '#rolesTable',

        pageSize: 10,

        paginationContainer: '#rolesPagination'

    });

    rolesTable.init();
    
        const rolesSearch = document.getElementById('rolesSearch');

if (rolesSearch) {
    rolesSearch.addEventListener('input', function() {
        rolesTable.filter(this.value);
    });
}


    const permissionsTable = new ClientTable({

        table: '#permissionsTable',

        pageSize: 10,

        paginationContainer: '#permissionsPagination'

    });

    permissionsTable.init();
        const permissionsSearch = document.getElementById('permissionsSearch');

if (permissionsSearch) {
    permissionsSearch.addEventListener('input', function() {
        rolesTable.filter(this.value);
    });
}

   

/*
============================================
Direct User Permissions
============================================
*/
(function () {
    const userSelect = document.getElementById('directPermissionUser');
    const list = document.getElementById('directPermissionList');
    const info = document.getElementById('directPermissionUserInfo');
    const search = document.getElementById('directPermissionSearch');
    const saveButton = document.getElementById('saveDirectPermissions');

    if (!userSelect || !list || !saveButton) return;

    const operations = {
        LOAD: 'get_user_access_details',
        SAVE: 'update_user_permissions'
    };

    let selectedUserId = '';
    let directPermissionIds = [];
    let rolePermissionIds = [];

    const escapeHtml = value => String(value ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    function renderPermissions(query = '') {
        const term = query.trim().toLocaleLowerCase();
        const permissions = window.AppData.permissions || [];
        const filtered = permissions.filter(permission =>
            (permission.name + ' ' + permission.slug + ' ' + permission.module)
                .toLocaleLowerCase().includes(term)
        );

        if (!filtered.length) {
            list.innerHTML = '<div class="text-muted text-center py-4">دسترسی‌ای یافت نشد.</div>';
            return;
        }

        const modules = {};
        filtered.forEach(permission => {
            (modules[permission.module] ||= []).push(permission);
        });

        list.innerHTML = Object.entries(modules).map(([module, items]) => `
            <section class="direct-permission-module mb-3">
                <div class="fw-semibold border-bottom pb-2 mb-2">${escapeHtml(module)}</div>
                <div class="row g-2">
                    ${items.map(permission => {
                        const inherited = rolePermissionIds.includes(Number(permission.id));
                        const direct = directPermissionIds.includes(Number(permission.id));
                        return `
                            <div class="col-12 col-md-6 col-xl-4 direct-permission-item">
                                <label class="d-flex align-items-center gap-2 border rounded p-2 h-100">
                                    <input class="form-check-input direct-permission-checkbox mt-0"
                                        type="checkbox" value="${Number(permission.id)}" ${direct ? 'checked' : ''}>
                                    <span class="flex-grow-1">
                                        <span class="d-block">${escapeHtml(permission.name)}</span>
                                        <small class="text-muted">${escapeHtml(permission.slug)}</small>
                                    </span>
                                    ${inherited ? '<span class="badge bg-info text-dark">از نقش</span>' : ''}
                                </label>
                            </div>`;
                    }).join('')}
                </div>
            </section>`
        ).join('');
    }

    async function loadUser(userId) {
        selectedUserId = userId;
        directPermissionIds = [];
        rolePermissionIds = [];
        saveButton.disabled = !userId;
        if (!userId) {
            info.classList.add('d-none');
            list.innerHTML = '<div class="text-muted text-center py-4">ابتدا یک کاربر انتخاب کنید.</div>';
            return;
        }

        list.innerHTML = '<div class="text-muted text-center py-4">در حال دریافت اطلاعات...</div>';
        const result = await Ajax.send(targetPhpFile, operations.LOAD, createFormData({user_id: userId}));
        if (!result.success) {
            handleAjaxResult(result, null, false);
            list.innerHTML = '<div class="text-danger text-center py-4">دریافت اطلاعات کاربر انجام نشد.</div>';
            return;
        }

        directPermissionIds = result.direct_permissions.map(item => Number(item.id));
        rolePermissionIds = result.role_permissions.map(item => Number(item.id));
        info.textContent = `${result.user.full_name} — نقش: ${result.user.role_name || 'بدون نقش'} | مجوزهای نقش: ${rolePermissionIds.length} | مجوزهای مستقیم: ${directPermissionIds.length}`;
        info.classList.remove('d-none');
        renderPermissions(search.value);
    }

    userSelect.addEventListener('change', () => loadUser(userSelect.value));
    search.addEventListener('input', () => renderPermissions(search.value));

    list.addEventListener('change', event => {
        const checkbox = event.target.closest('.direct-permission-checkbox');
        if (!checkbox) return;
        const id = Number(checkbox.value);
        directPermissionIds = checkbox.checked
            ? [...new Set([...directPermissionIds, id])]
            : directPermissionIds.filter(value => value !== id);
    });

    saveButton.addEventListener('click', async () => {
        if (!selectedUserId) return;
        const formData = new FormData();
        const csrf = document.querySelector('input[name="_csrf_token"]')?.value || '';
        formData.append('_csrf_token', csrf);
        formData.append('user_id', selectedUserId);
        directPermissionIds.forEach(id => formData.append('permissions[]', String(id)));
        saveButton.disabled = true;
        const result = await Ajax.send(targetPhpFile, operations.SAVE, formData);
        handleAjaxResult(result, null, false);
        saveButton.disabled = false;
        if (result.success) await loadUser(selectedUserId);
    });
})();
