(function () {

    'use strict';

    /* =========================================================
     * CONFIG
     * ========================================================= */

    const TARGET = '/phone-management/ajax-handler';

    const data = window.PhoneManagementData || {};

    const servers = Array.isArray(data.servers)
        ? data.servers
        : [];

    const extensions = Array.isArray(data.extensions)
        ? data.extensions
        : [];

    const queues = Array.isArray(data.queues)
        ? data.queues
        : [];

    const queueExtensions = Array.isArray(data.queueExtensions)
        ? data.queueExtensions
        : [];


    /* =========================================================
     * STATE
     * ========================================================= */

    let serverModal = null;
    let extensionModal = null;
    let queueModal = null;

    let queueModalInitialAssignments = [];
    let currentQueueAssignmentIds = {};

    let isSubmitting = false;

    /*
     * شعب و کاربران دیگر از PHP نمی‌آیند.
     * بر اساس انتخاب مرکز تماس و شعبه از Ajax دریافت می‌شوند.
     */
    let loadedBranches = [];
    let loadedUsers = [];


    /* =========================================================
     * HELPERS
     * ========================================================= */

    function $(selector, parent) {
        return (parent || document).querySelector(selector);
    }

    function $all(selector, parent) {
        return Array.from(
            (parent || document).querySelectorAll(selector)
        );
    }

    function byId(id) {
        return document.getElementById(id);
    }

    function toInt(value, defaultValue) {
        const parsed = parseInt(value, 10);

        return Number.isNaN(parsed)
            ? (defaultValue || 0)
            : parsed;
    }

    function escapeHtml(value) {
        const div = document.createElement('div');

        div.textContent =
            value === null || value === undefined
                ? ''
                : String(value);

        return div.innerHTML;
    }

    function normalizeSelectValue(value) {
        if (
            value === null ||
            value === undefined
        ) {
            return '';
        }

        return String(value);
    }

    function getCsrfToken() {

        const input =
            byId('phoneManagementCsrfToken');

        if (input && input.value) {
            return input.value;
        }

        return window.PhoneManagementCsrf || '';
    }

    function normalizeResponse(response) {

        if (!response) {
            return {
                success: false,
                message: 'پاسخی از سرور دریافت نشد.'
            };
        }

        if (typeof response === 'string') {

            try {
                return JSON.parse(response);
            } catch (error) {

                return {
                    success: false,
                    message: response
                };
            }
        }

        return response;
    }

    function getResponseMessage(response, fallback) {

        response = normalizeResponse(response);

        if (response.message) {
            return response.message;
        }

        if (
            response.error &&
            typeof response.error === 'string'
        ) {
            return response.error;
        }

        return fallback || 'عملیات با خطا مواجه شد.';
    }


    /* =========================================================
     * NOTIFICATIONS
     * ========================================================= */

    function showToast(message, type) {

        type = type || 'success';

        if (
            window.Swal &&
            typeof window.Swal.fire === 'function'
        ) {

            window.Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type,
                title: message,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });

            return;
        }

        if (
            window.Toastify &&
            typeof window.Toastify === 'function'
        ) {

            window.Toastify({
                text: message,
                duration: 3000,
                gravity: 'top',
                position: 'right'
            }).showToast();

            return;
        }

        alert(message);
    }

    function showAjaxSuccess(response, fallbackMessage) {

        const message = getResponseMessage(
            response,
            fallbackMessage ||
                'عملیات با موفقیت انجام شد.'
        );

        showToast(message, 'success');
    }

    function showAjaxError(response, fallbackMessage) {

        const message = getResponseMessage(
            response,
            fallbackMessage ||
                'عملیات با خطا مواجه شد.'
        );

        console.error(
            'Phone Management AJAX Error:',
            response
        );

        showToast(message, 'error');
    }


    /* =========================================================
     * CONFIRM
     * ========================================================= */

    async function confirmAction(message, title) {

        title = title || 'تأیید عملیات';

        if (
            window.Swal &&
            typeof window.Swal.fire === 'function'
        ) {

            const result = await window.Swal.fire({

                title: title,
                text: message,
                icon: 'warning',

                showCancelButton: true,

                confirmButtonText:
                    'بله، ادامه بده',

                cancelButtonText:
                    'انصراف',

                reverseButtons: true
            });

            return !!result.isConfirmed;
        }

        return window.confirm(message);
    }


    /* =========================================================
     * AJAX
     * ========================================================= */

    async function send(operation, formData) {

        const fd =
            formData || new FormData();

        fd.set(
            'operation',
            operation
        );

        const csrf =
            getCsrfToken();

        if (csrf) {

            fd.set(
                '_csrf_token',
                csrf
            );
        }

        try {

            if (
                window.Ajax &&
                typeof window.Ajax.send === 'function'
            ) {

                const result =
                    await window.Ajax.send(
                        TARGET,
                        operation,
                        fd
                    );

                return normalizeResponse(result);
            }

            const response =
                await fetch(TARGET, {

                    method: 'POST',

                    body: fd,

                    credentials:
                        'same-origin',

                    headers: {
                        'X-Requested-With':
                            'XMLHttpRequest'
                    }
                });

            const text =
                await response.text();

            let result;

            try {

                result =
                    JSON.parse(text);

            } catch (error) {

                console.error(
                    'Invalid JSON response:',
                    text
                );

                return {
                    success: false,
                    message:
                        'پاسخ نامعتبر از سرور دریافت شد.'
                };
            }

            if (
                !response.ok &&
                result.success !== false
            ) {
                result.success = false;
            }

            return normalizeResponse(result);

        } catch (error) {

            console.error(
                'Phone Management request failed:',
                error
            );

            return {
                success: false,
                message:
                    'خطا در ارتباط با سرور.'
            };
        }
    }


    /* =========================================================
     * FORM DATA
     * ========================================================= */

    function formToFormData(form) {
        return new FormData(form);
    }

    function setCheckboxValue(
        formData,
        name,
        checked
    ) {

        formData.delete(name);

        formData.set(
            name,
            checked ? '1' : '0'
        );
    }


    /* =========================================================
     * SUBMIT BUTTON
     * ========================================================= */

    function setSubmitState(
        button,
        loading,
        loadingText
    ) {

        if (!button) {
            return;
        }

        if (loading) {

            if (!button.dataset.originalHtml) {

                button.dataset.originalHtml =
                    button.innerHTML;
            }

            button.disabled = true;

            button.innerHTML =
                '<span class="spinner-border spinner-border-sm me-1" ' +
                'role="status" aria-hidden="true"></span>' +
                escapeHtml(
                    loadingText ||
                    'در حال ذخیره...'
                );

            return;
        }

        button.disabled = false;

        if (button.dataset.originalHtml) {

            button.innerHTML =
                button.dataset.originalHtml;

            delete button.dataset.originalHtml;
        }
    }


    /* =========================================================
     * BOOTSTRAP MODALS
     * ========================================================= */

    function initModals() {

        if (
            typeof bootstrap === 'undefined' ||
            !bootstrap.Modal
        ) {

            console.warn(
                'Bootstrap Modal is not available.'
            );

            return;
        }

        const serverModalElement =
            byId('serverModal');

        const extensionModalElement =
            byId('extensionModal');

        const queueModalElement =
            byId('queueModal');

        if (serverModalElement) {

            serverModal =
                bootstrap.Modal
                    .getOrCreateInstance(
                        serverModalElement
                    );
        }

        if (extensionModalElement) {

            extensionModal =
                bootstrap.Modal
                    .getOrCreateInstance(
                        extensionModalElement
                    );
        }

        if (queueModalElement) {

            queueModal =
                bootstrap.Modal
                    .getOrCreateInstance(
                        queueModalElement
                    );
        }
    }


    /* =========================================================
     * SERVER
     * ========================================================= */

    function resetServerForm() {

        const form =
            byId('serverForm');

        if (!form) {
            return;
        }

        form.reset();

        const id =
            byId('server_id');

        if (id) {
            id.value = '';
        }

        const active =
            byId('server_is_active');

        if (active) {
            active.checked = true;
        }

        const inboundSmsReset =
            byId('server_inbound_sms_enabled');

        if (inboundSmsReset) {
            inboundSmsReset.checked = false;
        }

        const title =
            byId('serverModalTitle');

        if (title) {

            title.textContent =
                'افزودن مرکز تماس';
        }

        const button =
            byId('serverSubmitBtn');

        if (button) {

            button.innerHTML =
                '<i class="fa-solid fa-check me-1"></i> ذخیره';
        }
    }

    function openCreateServer() {

        resetServerForm();

        if (serverModal) {
            serverModal.show();
        }
    }

    function findServer(serverId) {

        serverId =
            toInt(serverId);

        return servers.find(
            function (server) {

                return (
                    toInt(server.id) ===
                    serverId
                );
            }
        ) || null;
    }

    function openEditServer(serverId) {

        const server =
            findServer(serverId);

        if (!server) {

            showAjaxError({
                success: false,
                message:
                    'اطلاعات مرکز تماس پیدا نشد.'
            });

            return;
        }

        const id =
            byId('server_id');

        const name =
            byId('server_name');

        const code =
            byId('server_code');

        const host =
            byId('server_host');

        const description =
            byId('server_description');

        const active =
            byId('server_is_active');

        if (id) {
            id.value =
                server.id || '';
        }

        if (name) {
            name.value =
                server.name || '';
        }

        if (code) {
            code.value =
                server.code || '';
        }

        if (host) {
            host.value =
                server.host || '';
        }

        if (description) {

            description.value =
                server.description || '';
        }

        if (active) {

            active.checked =
                toInt(server.is_active) === 1;
        }

        const inboundSms =
            byId('server_inbound_sms_enabled');

        if (inboundSms) {
            inboundSms.checked =
                toInt(server.inbound_sms_enabled) === 1;
        }

        const title =
            byId('serverModalTitle');

        if (title) {

            title.textContent =
                'ویرایش مرکز تماس';
        }

        if (serverModal) {
            serverModal.show();
        }
    }

    async function submitServer(event) {

        event.preventDefault();

        if (isSubmitting) {
            return;
        }

        const form =
            byId('serverForm');

        if (!form) {
            return;
        }

        if (!form.checkValidity()) {

            form.reportValidity();
            return;
        }

        const id =
            toInt(
                byId('server_id')?.value
            );

        const operation =
            id > 0
                ? 'update_server'
                : 'create_server';

        const formData =
            formToFormData(form);

        setCheckboxValue(
            formData,
            'is_active',
            !!byId(
                'server_is_active'
            )?.checked
        );

        setCheckboxValue(
            formData,
            'inbound_sms_enabled',
            !!byId(
                'server_inbound_sms_enabled'
            )?.checked
        );

        const button =
            byId('serverSubmitBtn');

        isSubmitting = true;

        setSubmitState(
            button,
            true,
            'در حال ذخیره...'
        );

        try {

            const result =
                await send(
                    operation,
                    formData
                );

            if (
                !result ||
                !result.success
            ) {

                showAjaxError(result);
                return;
            }

            showAjaxSuccess(
                result,
                id > 0
                    ? 'مرکز تماس با موفقیت ویرایش شد.'
                    : 'مرکز تماس با موفقیت ایجاد شد.'
            );

            if (serverModal) {
                serverModal.hide();
            }

            setTimeout(
                function () {
                    window.location.reload();
                },
                500
            );

        } finally {

            isSubmitting = false;

            setSubmitState(
                button,
                false
            );
        }
    }

    async function deleteServer(serverId) {

        serverId =
            toInt(serverId);

        if (!serverId) {
            return;
        }

        const confirmed =
            await confirmAction(
                'آیا از حذف این مرکز تماس اطمینان دارید؟',
                'حذف مرکز تماس'
            );

        if (!confirmed) {
            return;
        }

        const formData =
            new FormData();

        formData.set(
            'id',
            String(serverId)
        );

        const result =
            await send(
                'delete_server',
                formData
            );

        if (
            !result ||
            !result.success
        ) {

            showAjaxError(result);
            return;
        }

        showAjaxSuccess(
            result,
            'مرکز تماس با موفقیت حذف شد.'
        );

        setTimeout(
            function () {
                window.location.reload();
            },
            500
        );
    }


    /* =========================================================
     * BRANCHES
     * ========================================================= */

    function resetBranchSelect(
        select,
        placeholder
    ) {

        if (!select) {
            return;
        }

        select.innerHTML = '';

        const option =
            document.createElement('option');

        option.value = '';
        option.textContent =
            placeholder ||
            'ابتدا مرکز تماس را انتخاب کنید';

        select.appendChild(option);

        select.value = '';
        select.disabled = true;
    }

    function resetUserSelect(
        select,
        placeholder
    ) {

        if (!select) {
            return;
        }

        select.innerHTML = '';

        const option =
            document.createElement('option');

        option.value = '';
        option.textContent =
            placeholder ||
            'ابتدا شعبه را انتخاب کنید';

        select.appendChild(option);

        select.value = '';
        select.disabled = true;
    }

    function populateBranchSelect(
        branches,
        selectedId
    ) {

        const select =
            byId('extension_branch_id');

        if (!select) {
            return;
        }

        select.innerHTML = '';

        const placeholder =
            document.createElement('option');

        placeholder.value = '';

        placeholder.textContent =
            branches.length
                ? 'انتخاب شعبه'
                : 'برای این مرکز تماس شعبه‌ای یافت نشد';

        select.appendChild(
            placeholder
        );

        branches.forEach(
            function (branch) {

                const option =
                    document.createElement('option');

                option.value =
                    String(branch.id);

                option.textContent =
                    branch.branch_number
                        ? branch.branch_name +
                          ' (' +
                          branch.branch_number +
                          ')'
                        : branch.branch_name;

                select.appendChild(
                    option
                );
            }
        );

        select.disabled =
            branches.length === 0;

        if (selectedId) {

            const exists =
                branches.some(
                    function (branch) {

                        return (
                            toInt(branch.id) ===
                            toInt(selectedId)
                        );
                    }
                );

            if (exists) {

                select.value =
                    String(selectedId);
            }
        }
    }

    async function loadBranchesForServer(
        serverId,
        selectedBranchId
    ) {

        serverId =
            toInt(serverId);

        loadedBranches = [];
        loadedUsers = [];

        const branchSelect =
            byId('extension_branch_id');

        const userSelect =
            byId('extension_user_id');

        resetBranchSelect(
            branchSelect,
            'در حال دریافت شعب...'
        );

        resetUserSelect(
            userSelect,
            'ابتدا شعبه را انتخاب کنید'
        );

        if (!serverId) {

            resetBranchSelect(
                branchSelect,
                'ابتدا مرکز تماس را انتخاب کنید'
            );

            return false;
        }

        const formData =
            new FormData();

        formData.set(
            'source_server_id',
            String(serverId)
        );

        const result =
            await send(
                'get_branches_for_server',
                formData
            );

        if (
            !result ||
            !result.success
        ) {

            resetBranchSelect(
                branchSelect,
                getResponseMessage(
                    result,
                    'دریافت شعب با خطا مواجه شد.'
                )
            );

            showAjaxError(
                result,
                'دریافت شعب با خطا مواجه شد.'
            );

            return false;
        }

        if (Array.isArray(result.data)) {

            loadedBranches =
                result.data;

        } else if (
            result.data &&
            Array.isArray(
                result.data.branches
            )
        ) {

            loadedBranches =
                result.data.branches;
        }

        populateBranchSelect(
            loadedBranches,
            selectedBranchId
        );

        return true;
    }


    /* =========================================================
     * USERS
     * ========================================================= */

    function populateUserSelect(
        users,
        selectedUserId
    ) {

        const select =
            byId('extension_user_id');

        if (!select) {
            return;
        }

        select.innerHTML = '';

        const emptyOption =
            document.createElement('option');

        emptyOption.value = '0';

        emptyOption.textContent =
            users.length
                ? 'بدون کاربر'
                : 'برای این شعبه کاربری یافت نشد';

        select.appendChild(
            emptyOption
        );

        users.forEach(
            function (user) {

                const option =
                    document.createElement('option');

                option.value =
                    String(user.id);

                option.textContent =
                    user.full_name
                        ? user.full_name +
                          (
                              user.username
                                  ? ' (' +
                                    user.username +
                                    ')'
                                  : ''
                          )
                        : (
                            user.username ||
                            'کاربر #' +
                            user.id
                        );

                select.appendChild(
                    option
                );
            }
        );

        select.disabled =
            users.length === 0;

        if (
            selectedUserId &&
            toInt(selectedUserId) > 0
        ) {

            const exists =
                users.some(
                    function (user) {

                        return (
                            toInt(user.id) ===
                            toInt(selectedUserId)
                        );
                    }
                );

            if (exists) {

                select.value =
                    String(selectedUserId);

            } else {

                select.value = '0';
            }

        } else {

            select.value = '0';
        }
    }

    async function loadUsersForBranch(
        branchId,
        selectedUserId
    ) {

        branchId =
            toInt(branchId);

        loadedUsers = [];

        const userSelect =
            byId('extension_user_id');

        resetUserSelect(
            userSelect,
            'در حال دریافت کاربران...'
        );

        if (!branchId) {

            resetUserSelect(
                userSelect,
                'ابتدا شعبه را انتخاب کنید'
            );

            return false;
        }

        const formData =
            new FormData();

        formData.set(
            'branch_id',
            String(branchId)
        );

        const result =
            await send(
                'get_users_for_branch',
                formData
            );

        if (
            !result ||
            !result.success
        ) {

            resetUserSelect(
                userSelect,
                getResponseMessage(
                    result,
                    'دریافت کاربران با خطا مواجه شد.'
                )
            );

            showAjaxError(
                result,
                'دریافت کاربران با خطا مواجه شد.'
            );

            return false;
        }

        if (Array.isArray(result.data)) {

            loadedUsers =
                result.data;

        } else if (
            result.data &&
            Array.isArray(
                result.data.users
            )
        ) {

            loadedUsers =
                result.data.users;
        }

        populateUserSelect(
            loadedUsers,
            selectedUserId
        );

        return true;
    }


    /* =========================================================
     * EXTENSIONS
     * ========================================================= */

    function resetExtensionForm() {

        const form =
            byId('extensionForm');

        if (!form) {
            return;
        }

        form.reset();

        const id =
            byId('extension_id');

        if (id) {
            id.value = '';
        }

        const server =
            byId('extension_server_id');

        if (server) {
            server.value = '';
        }

        resetBranchSelect(
            byId('extension_branch_id'),
            'ابتدا مرکز تماس را انتخاب کنید'
        );

        resetUserSelect(
            byId('extension_user_id'),
            'ابتدا شعبه را انتخاب کنید'
        );

        const type =
            byId('extension_type');

        if (type) {
            type.value = 'SALES';
        }

        const active =
            byId('extension_is_active');

        if (active) {
            active.checked = true;
        }

        const title =
            byId('extensionModalTitle');

        if (title) {
            title.textContent =
                'افزودن داخلی';
        }
    }

    async function openCreateExtension() {

        resetExtensionForm();

        if (extensionModal) {
            extensionModal.show();
        }
    }

    function findExtension(extensionId) {

        extensionId =
            toInt(extensionId);

        return extensions.find(
            function (extension) {

                return (
                    toInt(extension.id) ===
                    extensionId
                );
            }
        ) || null;
    }

    async function openEditExtension(
        extensionId
    ) {

        const extension =
            findExtension(extensionId);

        if (!extension) {

            showAjaxError({
                success: false,
                message:
                    'اطلاعات داخلی پیدا نشد.'
            });

            return;
        }

        const id =
            byId('extension_id');

        const server =
            byId('extension_server_id');

        const branch =
            byId('extension_branch_id');

        const number =
            byId('extension_number');

        const user =
            byId('extension_user_id');

        const type =
            byId('extension_type');

        const active =
            byId('extension_is_active');

        if (id) {
            id.value =
                extension.id || '';
        }

        if (number) {

            number.value =
                extension.extension || '';
        }

        if (type) {

            let extensionType =
                extension.extension_type ||
                'OTHER';

            if (
                extensionType ===
                'CallCenter'
            ) {

                extensionType =
                    'CALLCENTER';
            }

            type.value =
                extensionType;
        }

        if (active) {

            active.checked =
                toInt(
                    extension.is_active
                ) === 1;
        }

        const title =
            byId('extensionModalTitle');

        if (title) {

            title.textContent =
                'ویرایش داخلی';
        }

        /*
         * ابتدا مرکز تماس را انتخاب می‌کنیم.
         */
        if (server) {

            server.value =
                normalizeSelectValue(
                    extension.source_server_id
                );
        }

        /*
         * شعب همان Server دریافت می‌شوند.
         */
        await loadBranchesForServer(
            extension.source_server_id,
            extension.branch_id
        );

        /*
         * سپس کاربران شعبه دریافت می‌شوند.
         */
        await loadUsersForBranch(
            extension.branch_id,
            extension.user_id
        );

        if (extensionModal) {
            extensionModal.show();
        }
    }

    async function submitExtension(event) {

        event.preventDefault();

        if (isSubmitting) {
            return;
        }

        const form =
            byId('extensionForm');

        if (!form) {
            return;
        }

        if (!form.checkValidity()) {

            form.reportValidity();
            return;
        }

        const serverId =
            toInt(
                byId(
                    'extension_server_id'
                )?.value
            );

        const branchId =
            toInt(
                byId(
                    'extension_branch_id'
                )?.value
            );

        if (!serverId) {

            showToast(
                'لطفاً مرکز تماس را انتخاب کنید.',
                'warning'
            );

            return;
        }

        if (!branchId) {

            showToast(
                'لطفاً شعبه را انتخاب کنید.',
                'warning'
            );

            return;
        }

        const id =
            toInt(
                byId('extension_id')?.value
            );

        const operation =
            id > 0
                ? 'update_extension'
                : 'create_extension';

        const formData =
            formToFormData(form);

        setCheckboxValue(
            formData,
            'is_active',
            !!byId(
                'extension_is_active'
            )?.checked
        );

        const user =
            byId('extension_user_id');

        if (
            !user ||
            !user.value
        ) {

            formData.set(
                'user_id',
                '0'
            );
        }

        const button =
            byId('extensionSubmitBtn');

        isSubmitting = true;

        setSubmitState(
            button,
            true,
            'در حال ذخیره...'
        );

        try {

            const result =
                await send(
                    operation,
                    formData
                );

            if (
                !result ||
                !result.success
            ) {

                showAjaxError(result);
                return;
            }

            showAjaxSuccess(
                result,
                id > 0
                    ? 'داخلی با موفقیت ویرایش شد.'
                    : 'داخلی با موفقیت ایجاد شد.'
            );

            if (extensionModal) {
                extensionModal.hide();
            }

            setTimeout(
                function () {
                    window.location.reload();
                },
                500
            );

        } finally {

            isSubmitting = false;

            setSubmitState(
                button,
                false
            );
        }
    }

    async function deleteExtension(
        extensionId
    ) {

        extensionId =
            toInt(extensionId);

        if (!extensionId) {
            return;
        }

        const confirmed =
            await confirmAction(
                'آیا از حذف این داخلی اطمینان دارید؟',
                'حذف داخلی'
            );

        if (!confirmed) {
            return;
        }

        const formData =
            new FormData();

        formData.set(
            'id',
            String(extensionId)
        );

        const result =
            await send(
                'delete_extension',
                formData
            );

        if (
            !result ||
            !result.success
        ) {

            showAjaxError(result);
            return;
        }

        showAjaxSuccess(
            result,
            'داخلی با موفقیت حذف شد.'
        );

        setTimeout(
            function () {
                window.location.reload();
            },
            500
        );
    }


    /* =========================================================
     * QUEUE
     * ========================================================= */

    function resetQueueForm() {

        const form =
            byId('queueForm');

        if (!form) {
            return;
        }

        form.reset();

        const id =
            byId('queue_id');

        if (id) {
            id.value = '';
        }

        const server =
            byId('queue_server_id');

        if (server) {
            server.value = '';
        }

        resetBranchSelect(
            byId('queue_branch_id'),
            'ابتدا مرکز تماس را انتخاب کنید'
        );

        const type =
            byId('queue_type');

        if (type) {
            type.value = 'SALES';
        }

        const active =
            byId('queue_is_active');

        if (active) {
            active.checked = true;
        }

        queueModalInitialAssignments = [];
        currentQueueAssignmentIds = {};

        renderEmptyQueueExtensions(
            'ابتدا مرکز تماس و شعبه را انتخاب کنید.'
        );

        updateSelectedExtensionsCount();

        const title =
            byId('queueModalTitle');

        if (title) {

            title.textContent =
                'افزودن صف';
        }
    }

    async function openCreateQueue() {

        resetQueueForm();

        if (queueModal) {
            queueModal.show();
        }
    }

    function findQueue(queueId) {

        queueId =
            toInt(queueId);

        return queues.find(
            function (queue) {

                return (
                    toInt(queue.id) ===
                    queueId
                );
            }
        ) || null;
    }

    function getQueueAssignments(queueId) {

        queueId =
            toInt(queueId);

        return queueExtensions.filter(
            function (assignment) {

                return (
                    toInt(
                        assignment.queue_id
                    ) === queueId
                );
            }
        );
    }

    function getAssignmentExtensionIds(
        queueId
    ) {

        return getQueueAssignments(
            queueId
        ).map(
            function (assignment) {

                return String(
                    assignment.extension_id
                );
            }
        );
    }

    async function openEditQueue(
        queueId
    ) {

        const queue =
            findQueue(queueId);

        if (!queue) {

            showAjaxError({
                success: false,
                message:
                    'اطلاعات صف پیدا نشد.'
            });

            return;
        }

        const id =
            byId('queue_id');

        const server =
            byId('queue_server_id');

        const branch =
            byId('queue_branch_id');

        const number =
            byId('queue_number');

        const name =
            byId('queue_name');

        const type =
            byId('queue_type');

        const active =
            byId('queue_is_active');

        if (id) {
            id.value =
                queue.id || '';
        }

        if (number) {

            number.value =
                queue.queue_number || '';
        }

        if (name) {

            name.value =
                queue.queue_name || '';
        }

        if (type) {

            let queueType =
                queue.queue_type ||
                'SALES';

            if (
                queueType === 'CallCenter'
            ) {

                queueType =
                    'CALLCENTER';
            }

            type.value =
                queueType;
        }

        if (active) {

            active.checked =
                toInt(
                    queue.is_active
                ) === 1;
        }

        queueModalInitialAssignments =
            getAssignmentExtensionIds(
                queue.id
            );

        currentQueueAssignmentIds = {};

        const title =
            byId('queueModalTitle');

        if (title) {

            title.textContent =
                'ویرایش صف';
        }

        /*
         * مرکز تماس
         */
        if (server) {

            server.value =
                normalizeSelectValue(
                    queue.source_server_id
                );
        }

        /*
         * شعب همان مرکز تماس
         */
        await loadQueueBranches(
            queue.source_server_id,
            queue.branch_id
        );

        /*
         * مودال را نمایش بده
         */
        if (queueModal) {
            queueModal.show();
        }

        /*
         * داخلی‌های همان Server + Branch
         */
        await loadQueueExtensions(
            queue.source_server_id,
            queue.branch_id,
            queueModalInitialAssignments
        );
    }


    /* =========================================================
     * QUEUE BRANCHES
     * ========================================================= */

    async function loadQueueBranches(
        serverId,
        selectedBranchId
    ) {

        serverId =
            toInt(serverId);

        const select =
            byId('queue_branch_id');

        resetBranchSelect(
            select,
            'در حال دریافت شعب...'
        );

        if (!serverId) {

            resetBranchSelect(
                select,
                'ابتدا مرکز تماس را انتخاب کنید'
            );

            return false;
        }

        const formData =
            new FormData();

        formData.set(
            'source_server_id',
            String(serverId)
        );

        const result =
            await send(
                'get_branches_for_server',
                formData
            );

        if (
            !result ||
            !result.success
        ) {

            resetBranchSelect(
                select,
                getResponseMessage(
                    result,
                    'دریافت شعب با خطا مواجه شد.'
                )
            );

            showAjaxError(
                result,
                'دریافت شعب با خطا مواجه شد.'
            );

            return false;
        }

        let branches = [];

        if (Array.isArray(result.data)) {

            branches =
                result.data;

        } else if (
            result.data &&
            Array.isArray(
                result.data.branches
            )
        ) {

            branches =
                result.data.branches;
        }

        select.innerHTML = '';

        const placeholder =
            document.createElement('option');

        placeholder.value = '';

        placeholder.textContent =
            branches.length
                ? 'انتخاب شعبه'
                : 'برای این مرکز تماس شعبه‌ای یافت نشد';

        select.appendChild(
            placeholder
        );

        branches.forEach(
            function (branch) {

                const option =
                    document.createElement('option');

                option.value =
                    String(branch.id);

                option.textContent =
                    branch.branch_number
                        ? branch.branch_name +
                          ' (' +
                          branch.branch_number +
                          ')'
                        : branch.branch_name;

                select.appendChild(
                    option
                );
            }
        );

        select.disabled =
            branches.length === 0;

        if (selectedBranchId) {

            const exists =
                branches.some(
                    function (branch) {

                        return (
                            toInt(branch.id) ===
                            toInt(selectedBranchId)
                        );
                    }
                );

            if (exists) {

                select.value =
                    String(selectedBranchId);
            }
        }

        return true;
    }


    /* =========================================================
     * QUEUE EXTENSION UI
     * ========================================================= */

    function getSelectedQueueExtensionIds() {

        return $all(
            'input[name="queue_extension_ids[]"]:checked'
        ).map(
            function (input) {

                return String(
                    input.value
                );
            }
        );
    }

    function updateSelectedExtensionsCount() {

        const count =
            getSelectedQueueExtensionIds()
                .length;

        const element =
            byId('selectedExtensionsCount');

        if (!element) {
            return;
        }

        element.textContent =
            count + ' انتخاب';
    }

    function renderEmptyQueueExtensions(
        message
    ) {

        const container =
            byId(
                'queueExtensionsContainer'
            );

        const empty =
            byId(
                'queueExtensionsEmpty'
            );

        const loading =
            byId(
                'queueExtensionsLoading'
            );

        if (container) {
            container.innerHTML = '';
        }

        if (loading) {
            loading.classList.add('d-none');
        }

        if (empty) {

            empty.textContent =
                message ||
                'داخلی‌ای یافت نشد.';

            empty.classList.remove(
                'd-none'
            );
        }

        updateSelectedExtensionsCount();
    }

    function renderQueueExtensions(
        items,
        selectedIds
    ) {

        const container =
            byId(
                'queueExtensionsContainer'
            );

        const empty =
            byId(
                'queueExtensionsEmpty'
            );

        const loading =
            byId(
                'queueExtensionsLoading'
            );

        if (!container) {
            return;
        }

        container.innerHTML = '';

        if (loading) {
            loading.classList.add(
                'd-none'
            );
        }

        if (
            !Array.isArray(items) ||
            !items.length
        ) {

            if (empty) {

                empty.textContent =
                    'برای این مرکز تماس و شعبه داخلی فعالی یافت نشد.';

                empty.classList.remove(
                    'd-none'
                );
            }

            updateSelectedExtensionsCount();

            return;
        }

        if (empty) {
            empty.classList.add(
                'd-none'
            );
        }

        const selectedSet =
            new Set(
                (selectedIds || [])
                    .map(
                        function (id) {
                            return String(id);
                        }
                    )
            );

        items.forEach(
            function (extension) {

                const extensionId =
                    String(extension.id);

                const checked =
                    selectedSet.has(
                        extensionId
                    );

                const wrapper =
                    document.createElement(
                        'div'
                    );

                wrapper.className =
                    'col-12 col-md-6 col-lg-4';

                const label =
                    document.createElement(
                        'label'
                    );

                label.className =
                    'border rounded p-2 d-flex align-items-center gap-2 h-100 cursor-pointer';

                const checkbox =
                    document.createElement(
                        'input'
                    );

                checkbox.type =
                    'checkbox';

                checkbox.name =
                    'queue_extension_ids[]';

                checkbox.value =
                    extensionId;

                checkbox.checked =
                    checked;

                checkbox.className =
                    'form-check-input mt-0 flex-shrink-0';

                const content =
                    document.createElement(
                        'div'
                    );

                content.className =
                    'flex-grow-1';

                const title =
                    document.createElement(
                        'div'
                    );

                title.className =
                    'fw-semibold';

                title.textContent =
                    extension.extension || '';

                const meta =
                    document.createElement(
                        'small'
                    );

                meta.className =
                    'text-muted d-block';

                const parts = [];

                if (extension.user_name) {

                    parts.push(
                        extension.user_name
                    );
                }

                if (extension.branch_name) {

                    parts.push(
                        extension.branch_name
                    );
                }

                if (extension.extension_type) {

                    let type =
                        extension.extension_type;

                    if (
                        type === 'SALES'
                    ) {

                        type = 'فروش';

                    } else if (
                        type === 'CallCenter' ||
                        type === 'CALLCENTER'
                    ) {

                        type =
                            'مرکز تماس';

                    } else {

                        type =
                            'سایر';
                    }

                    parts.push(type);
                }

                meta.textContent =
                    parts.join(' • ');

                content.appendChild(
                    title
                );

                content.appendChild(
                    meta
                );

                label.appendChild(
                    checkbox
                );

                label.appendChild(
                    content
                );

                wrapper.appendChild(
                    label
                );

                container.appendChild(
                    wrapper
                );
            }
        );

        $all(
            'input[name="queue_extension_ids[]"]',
            container
        ).forEach(
            function (checkbox) {

                checkbox.addEventListener(
                    'change',
                    updateSelectedExtensionsCount
                );
            }
        );

        updateSelectedExtensionsCount();
    }


    /* =========================================================
     * LOAD EXTENSIONS FOR QUEUE
     * ========================================================= */

    async function loadQueueExtensions(
        serverId,
        branchId,
        selectedIds
    ) {

        serverId =
            toInt(serverId);

        branchId =
            toInt(branchId);

        if (
            !serverId ||
            !branchId
        ) {

            renderEmptyQueueExtensions(
                'ابتدا مرکز تماس و شعبه را انتخاب کنید.'
            );

            return;
        }

        const container =
            byId(
                'queueExtensionsContainer'
            );

        const empty =
            byId(
                'queueExtensionsEmpty'
            );

        const loading =
            byId(
                'queueExtensionsLoading'
            );

        if (container) {
            container.innerHTML = '';
        }

        if (empty) {
            empty.classList.add(
                'd-none'
            );
        }

        if (loading) {
            loading.classList.remove(
                'd-none'
            );
        }

        const formData =
            new FormData();

        formData.set(
            'source_server_id',
            String(serverId)
        );

        formData.set(
            'branch_id',
            String(branchId)
        );

        const result =
            await send(
                'get_extensions_for_server',
                formData
            );

        if (
            !result ||
            !result.success
        ) {

            renderEmptyQueueExtensions(
                getResponseMessage(
                    result,
                    'دریافت داخلی‌ها با خطا مواجه شد.'
                )
            );

            return;
        }

        let items = [];

        if (Array.isArray(result.data)) {

            items =
                result.data;

        } else if (
            result.data &&
            Array.isArray(
                result.data.extensions
            )
        ) {

            items =
                result.data.extensions;

        } else if (
            Array.isArray(
                result.extensions
            )
        ) {

            items =
                result.extensions;
        }

        /*
         * کنترل نهایی سمت Front:
         * فقط داخلی همان Server + Branch
         */
        items =
            items.filter(
                function (extension) {

                    const sameServer =
                        extension.source_server_id ===
                            undefined ||
                        extension.source_server_id ===
                            null ||
                        toInt(
                            extension.source_server_id
                        ) === serverId;

                    const sameBranch =
                        extension.branch_id ===
                            undefined ||
                        extension.branch_id ===
                            null ||
                        toInt(
                            extension.branch_id
                        ) === branchId;

                    const active =
                        extension.is_active ===
                            undefined ||
                        toInt(
                            extension.is_active
                        ) === 1;

                    return (
                        sameServer &&
                        sameBranch &&
                        active
                    );
                }
            );

        renderQueueExtensions(
            items,
            selectedIds || []
        );
    }


    /* =========================================================
     * QUEUE ASSIGNMENTS
     * ========================================================= */

    async function createQueueAssignment(
        queueId,
        extensionId,
        priority
    ) {

        const formData =
            new FormData();

        formData.set(
            'queue_id',
            String(queueId)
        );

        formData.set(
            'extension_id',
            String(extensionId)
        );

        formData.set(
            'priority',
            String(
                priority === undefined
                    ? 0
                    : priority
            )
        );

        formData.set(
            'is_active',
            '1'
        );

        const result =
            await send(
                'create_queue_extension',
                formData
            );

        if (
            !result ||
            !result.success
        ) {

            throw new Error(
                getResponseMessage(
                    result,
                    'اختصاص داخلی به صف انجام نشد.'
                )
            );
        }

        return result;
    }

    async function deleteQueueAssignment(
        assignmentId
    ) {

        const formData =
            new FormData();

        formData.set(
            'id',
            String(assignmentId)
        );

        const result =
            await send(
                'delete_queue_extension',
                formData
            );

        if (
            !result ||
            !result.success
        ) {

            throw new Error(
                getResponseMessage(
                    result,
                    'حذف تخصیص داخلی از صف انجام نشد.'
                )
            );
        }

        return result;
    }

    async function syncQueueAssignments(
        queueId,
        selectedExtensionIds,
        isCreate
    ) {

        queueId =
            toInt(queueId);

        const selected =
            Array.from(
                new Set(
                    (selectedExtensionIds || [])
                        .map(
                            function (id) {
                                return String(id);
                            }
                        )
                        .filter(Boolean)
                )
            );

        if (isCreate) {

            for (
                let index = 0;
                index < selected.length;
                index++
            ) {

                await createQueueAssignment(
                    queueId,
                    selected[index],
                    index
                );
            }

            return;
        }

        const oldAssignments =
            getQueueAssignments(
                queueId
            );

        const oldByExtension = {};

        oldAssignments.forEach(
            function (assignment) {

                oldByExtension[
                    String(
                        assignment.extension_id
                    )
                ] = assignment;
            }
        );

        const selectedSet =
            new Set(selected);

        for (
            let index = 0;
            index < oldAssignments.length;
            index++
        ) {

            const assignment =
                oldAssignments[index];

            const extensionId =
                String(
                    assignment.extension_id
                );

            if (
                !selectedSet.has(
                    extensionId
                )
            ) {

                await deleteQueueAssignment(
                    assignment.id
                );
            }
        }

        for (
            let index = 0;
            index < selected.length;
            index++
        ) {

            const extensionId =
                selected[index];

            if (
                !oldByExtension[
                    extensionId
                ]
            ) {

                await createQueueAssignment(
                    queueId,
                    extensionId,
                    index
                );
            }
        }
    }


    /* =========================================================
     * QUEUE FORM
     * ========================================================= */

    async function submitQueue(event) {

        event.preventDefault();

        if (isSubmitting) {
            return;
        }

        const form =
            byId('queueForm');

        if (!form) {
            return;
        }

        if (!form.checkValidity()) {

            form.reportValidity();
            return;
        }

        const serverId =
            toInt(
                byId(
                    'queue_server_id'
                )?.value
            );

        const branchId =
            toInt(
                byId(
                    'queue_branch_id'
                )?.value
            );

        if (!serverId) {

            showToast(
                'لطفاً مرکز تماس را انتخاب کنید.',
                'warning'
            );

            return;
        }

        if (!branchId) {

            showToast(
                'لطفاً شعبه را انتخاب کنید.',
                'warning'
            );

            return;
        }

        const queueId =
            toInt(
                byId(
                    'queue_id'
                )?.value
            );

        const isCreate =
            queueId <= 0;

        const operation =
            isCreate
                ? 'create_queue'
                : 'update_queue';

        const formData =
            formToFormData(form);

        setCheckboxValue(
            formData,
            'is_active',
            !!byId(
                'queue_is_active'
            )?.checked
        );

        const selectedExtensionIds =
            getSelectedQueueExtensionIds();

        const button =
            byId(
                'queueSubmitBtn'
            );

        isSubmitting = true;

        setSubmitState(
            button,
            true,
            'در حال ذخیره...'
        );

        try {

            const queueResult =
                await send(
                    operation,
                    formData
                );

            if (
                !queueResult ||
                !queueResult.success
            ) {

                showAjaxError(
                    queueResult
                );

                return;
            }

            let actualQueueId =
                queueId;

            if (isCreate) {

                actualQueueId =
                    toInt(
                        queueResult.id
                    );

                if (!actualQueueId) {

                    if (
                        queueResult.data &&
                        queueResult.data.id
                    ) {

                        actualQueueId =
                            toInt(
                                queueResult.data.id
                            );
                    }
                }

                if (!actualQueueId) {

                    showAjaxError({
                        success: false,
                        message:
                            'شناسه صف ایجادشده از سرور دریافت نشد.'
                    });

                    return;
                }
            }

            try {

                await syncQueueAssignments(
                    actualQueueId,
                    selectedExtensionIds,
                    isCreate
                );

            } catch (assignmentError) {

                console.error(
                    'Queue assignment error:',
                    assignmentError
                );

                showAjaxError({
                    success: false,
                    message:
                        isCreate
                            ? 'صف ایجاد شد، اما اختصاص داخلی‌ها کامل انجام نشد: ' +
                              assignmentError.message
                            : 'صف ویرایش شد، اما اختصاص داخلی‌ها کامل انجام نشد: ' +
                              assignmentError.message
                });

                return;
            }

            showAjaxSuccess(
                {
                    success: true,
                    message:
                        isCreate
                            ? 'صف و داخلی‌های آن با موفقیت ثبت شدند.'
                            : 'صف و داخلی‌های آن با موفقیت ویرایش شدند.'
                }
            );

            if (queueModal) {
                queueModal.hide();
            }

            setTimeout(
                function () {
                    window.location.reload();
                },
                600
            );

        } finally {

            isSubmitting = false;

            setSubmitState(
                button,
                false
            );
        }
    }

    async function deleteQueue(
        queueId
    ) {

        queueId =
            toInt(queueId);

        if (!queueId) {
            return;
        }

        const confirmed =
            await confirmAction(
                'با حذف صف، تخصیص داخلی‌های آن نیز حذف خواهد شد. آیا ادامه می‌دهید؟',
                'حذف صف'
            );

        if (!confirmed) {
            return;
        }

        const formData =
            new FormData();

        formData.set(
            'id',
            String(queueId)
        );

        const result =
            await send(
                'delete_queue',
                formData
            );

        if (
            !result ||
            !result.success
        ) {

            showAjaxError(result);
            return;
        }

        showAjaxSuccess(
            result,
            'صف با موفقیت حذف شد.'
        );

        setTimeout(
            function () {
                window.location.reload();
            },
            500
        );
    }


    /* =========================================================
     * EXTENSION FILTER EVENTS
     *
     * Server → Branch → User
     * ========================================================= */

    async function handleExtensionServerChange() {

        const server =
            byId(
                'extension_server_id'
            );

        if (!server) {
            return;
        }

        const serverId =
            toInt(server.value);

        await loadBranchesForServer(
            serverId,
            null
        );
    }

    async function handleExtensionBranchChange() {

        const branch =
            byId(
                'extension_branch_id'
            );

        if (!branch) {
            return;
        }

        const branchId =
            toInt(branch.value);

        await loadUsersForBranch(
            branchId,
            null
        );
    }


    /* =========================================================
     * QUEUE FILTER EVENTS
     *
     * Server → Branch → Extensions
     * ========================================================= */

    async function handleQueueServerChange() {

        const server =
            byId(
                'queue_server_id'
            );

        const branch =
            byId(
                'queue_branch_id'
            );

        if (!server || !branch) {
            return;
        }

        const serverId =
            toInt(server.value);

        resetBranchSelect(
            branch,
            serverId
                ? 'در حال دریافت شعب...'
                : 'ابتدا مرکز تماس را انتخاب کنید'
        );

        queueModalInitialAssignments = [];
        currentQueueAssignmentIds = {};

        renderEmptyQueueExtensions(
            'ابتدا مرکز تماس و شعبه را انتخاب کنید.'
        );

        if (!serverId) {

            resetBranchSelect(
                branch,
                'ابتدا مرکز تماس را انتخاب کنید'
            );

            return;
        }

        await loadQueueBranches(
            serverId,
            null
        );
    }

    async function handleQueueBranchChange() {

        const server =
            byId(
                'queue_server_id'
            );

        const branch =
            byId(
                'queue_branch_id'
            );

        if (!server || !branch) {
            return;
        }

        const serverId =
            toInt(server.value);

        const branchId =
            toInt(branch.value);

        queueModalInitialAssignments = [];
        currentQueueAssignmentIds = {};

        if (
            !serverId ||
            !branchId
        ) {

            renderEmptyQueueExtensions(
                'ابتدا مرکز تماس و شعبه را انتخاب کنید.'
            );

            return;
        }

        await loadQueueExtensions(
            serverId,
            branchId,
            []
        );
    }


    /* =========================================================
     * EVENT DELEGATION
     * ========================================================= */

    function initEvents() {

        const addServer =
            byId('btnAddServer');

        if (addServer) {

            addServer.addEventListener(
                'click',
                openCreateServer
            );
        }

        const addExtension =
            byId('btnAddExtension');

        if (addExtension) {

            addExtension.addEventListener(
                'click',
                openCreateExtension
            );
        }

        const addQueue =
            byId('btnAddQueue');

        if (addQueue) {

            addQueue.addEventListener(
                'click',
                openCreateQueue
            );
        }


        /* =====================================================
         * FORMS
         * ===================================================== */

        const serverForm =
            byId('serverForm');

        if (serverForm) {

            serverForm.addEventListener(
                'submit',
                submitServer
            );
        }

        const extensionForm =
            byId('extensionForm');

        if (extensionForm) {

            extensionForm.addEventListener(
                'submit',
                submitExtension
            );
        }

        const queueForm =
            byId('queueForm');

        if (queueForm) {

            queueForm.addEventListener(
                'submit',
                submitQueue
            );
        }


        /* =====================================================
         * EXTENSION FILTER
         * ===================================================== */

        const extensionServer =
            byId(
                'extension_server_id'
            );

        if (extensionServer) {

            extensionServer.addEventListener(
                'change',
                handleExtensionServerChange
            );
        }

        const extensionBranch =
            byId(
                'extension_branch_id'
            );

        if (extensionBranch) {

            extensionBranch.addEventListener(
                'change',
                handleExtensionBranchChange
            );
        }


        /* =====================================================
         * QUEUE FILTER
         * ===================================================== */

        const queueServer =
            byId(
                'queue_server_id'
            );

        if (queueServer) {

            queueServer.addEventListener(
                'change',
                handleQueueServerChange
            );
        }

        const queueBranch =
            byId(
                'queue_branch_id'
            );

        if (queueBranch) {

            queueBranch.addEventListener(
                'change',
                handleQueueBranchChange
            );
        }


        /* =====================================================
         * BUTTON EVENT DELEGATION
         * ===================================================== */

        document.addEventListener(
            'click',
            function (event) {

                const editServerButton =
                    event.target.closest(
                        '.btn-edit-server'
                    );

                if (editServerButton) {

                    event.preventDefault();

                    openEditServer(
                        editServerButton.dataset.id
                    );

                    return;
                }

                const deleteServerButton =
                    event.target.closest(
                        '.btn-delete-server'
                    );

                if (deleteServerButton) {

                    event.preventDefault();

                    deleteServer(
                        deleteServerButton.dataset.id
                    );

                    return;
                }

                const editExtensionButton =
                    event.target.closest(
                        '.btn-edit-extension'
                    );

                if (editExtensionButton) {

                    event.preventDefault();

                    openEditExtension(
                        editExtensionButton.dataset.id
                    );

                    return;
                }

                const deleteExtensionButton =
                    event.target.closest(
                        '.btn-delete-extension'
                    );

                if (deleteExtensionButton) {

                    event.preventDefault();

                    deleteExtension(
                        deleteExtensionButton.dataset.id
                    );

                    return;
                }

                const editQueueButton =
                    event.target.closest(
                        '.btn-edit-queue'
                    );

                if (editQueueButton) {

                    event.preventDefault();

                    openEditQueue(
                        editQueueButton.dataset.id
                    );

                    return;
                }

                const deleteQueueButton =
                    event.target.closest(
                        '.btn-delete-queue'
                    );

                if (deleteQueueButton) {

                    event.preventDefault();

                    deleteQueue(
                        deleteQueueButton.dataset.id
                    );

                    return;
                }
            }
        );
    }


    /* =========================================================
     * MODAL EVENTS
     * ========================================================= */

    function initModalEvents() {

        const queueModalElement =
            byId('queueModal');

        if (!queueModalElement) {
            return;
        }

        queueModalElement.addEventListener(
            'hidden.bs.modal',
            function () {

                queueModalInitialAssignments =
                    [];

                currentQueueAssignmentIds =
                    {};

                const container =
                    byId(
                        'queueExtensionsContainer'
                    );

                if (container) {
                    container.innerHTML = '';
                }

                updateSelectedExtensionsCount();
            }
        );
    }


    /* =========================================================
     * DEBUG
     * ========================================================= */

    function logInitialState() {

        if (
            window.PhoneManagementDebug === true
        ) {

            console.log(
                'Phone Management initialized:',
                {
                    servers:
                        servers.length,

                    extensions:
                        extensions.length,

                    queues:
                        queues.length,

                    queueExtensions:
                        queueExtensions.length
                }
            );
        }
    }


    /* =========================================================
     * INITIALIZE
     * ========================================================= */

    function init() {

        initModals();

        initEvents();

        initModalEvents();

        logInitialState();
    }

    if (
        document.readyState ===
        'loading'
    ) {

        document.addEventListener(
            'DOMContentLoaded',
            init,
            {
                once: true
            }
        );

    } else {

        init();
    }

})();
